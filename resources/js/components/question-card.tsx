import { QuestionMeta } from '@/components/question-meta';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { postJson } from '@/lib/http';
import { letter } from '@/lib/questions';
import { cn } from '@/lib/utils';
import { type AnswerResult, type Question } from '@/types';
import { CircleCheck, CircleX } from 'lucide-react';
import { type FormEvent, useState } from 'react';

export function QuestionCard({ question }: { question: Question }) {
    const [selected, setSelected] = useState<number | null>(null);
    const [result, setResult] = useState<AnswerResult | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);

    const alternatives = question.alternatives ?? [];
    const correctIndex = alternatives.findIndex(({ id }) => id === result?.correct_alternative_id);
    const lastResult = result?.is_correct ?? question.last_is_correct;

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        setProcessing(true);
        setError(null);

        try {
            setResult(await postJson<AnswerResult>(route('questions.answer', question.id), { alternative_id: selected }));
        } catch (cause) {
            setError((cause as Error).message);
        } finally {
            setProcessing(false);
        }
    };

    const retry = () => {
        setResult(null);
        setSelected(null);
    };

    return (
        <Card>
            <CardHeader className="gap-3">
                <QuestionMeta question={question}>
                    {lastResult != null && (
                        <Badge variant="outline" className={lastResult ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400'}>
                            {lastResult ? 'Você acertou' : 'Você errou'}
                        </Badge>
                    )}
                </QuestionMeta>
            </CardHeader>

            <CardContent>
                <form onSubmit={submit} className="space-y-4">
                    <fieldset disabled={processing || result !== null} className="min-w-0 space-y-2">
                        <legend className="mb-4 leading-relaxed break-words whitespace-pre-wrap">{question.statement}</legend>

                        {alternatives.map((alternative, index) => {
                            const isSelected = selected === alternative.id;
                            const isCorrect = result?.correct_alternative_id === alternative.id;
                            const isMistake = result !== null && isSelected && !isCorrect;

                            return (
                                <label
                                    key={alternative.id}
                                    className={cn(
                                        'has-focus-visible:ring-ring flex items-start gap-3 rounded-md border p-3 text-sm transition-colors has-focus-visible:ring-2',
                                        result === null && 'hover:bg-accent cursor-pointer',
                                        isSelected && 'border-primary bg-primary/5',
                                        isCorrect && 'border-green-600 bg-green-600/10',
                                        isMistake && 'border-red-600 bg-red-600/10',
                                    )}
                                >
                                    <input
                                        type="radio"
                                        name={`question-${question.id}`}
                                        className="sr-only"
                                        checked={isSelected}
                                        onChange={() => setSelected(alternative.id)}
                                    />
                                    <span
                                        className={cn(
                                            'flex size-6 shrink-0 items-center justify-center rounded-full border text-xs font-semibold',
                                            isSelected && 'border-primary bg-primary text-primary-foreground',
                                            isCorrect && 'border-green-600 bg-green-600 text-white',
                                            isMistake && 'border-red-600 bg-red-600 text-white',
                                        )}
                                    >
                                        {letter(index)}
                                    </span>
                                    <span className="min-w-0 pt-0.5 break-words whitespace-pre-wrap">{alternative.text}</span>
                                </label>
                            );
                        })}
                    </fieldset>

                    <div aria-live="polite" className="space-y-4">
                        {error && <p className="text-destructive text-sm">{error}</p>}

                        {result && (
                            <>
                                <p
                                    className={cn(
                                        'flex items-center gap-2 font-medium',
                                        result.is_correct ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400',
                                    )}
                                >
                                    {result.is_correct ? <CircleCheck className="size-5" /> : <CircleX className="size-5" />}
                                    {result.is_correct ? 'Resposta correta!' : `Resposta errada. O gabarito é a letra ${letter(correctIndex)}.`}
                                </p>
                                {result.explanation && (
                                    <div className="bg-muted rounded-md p-4 text-sm">
                                        <p className="mb-1 font-medium">Comentário</p>
                                        <p className="leading-relaxed break-words whitespace-pre-wrap">{result.explanation}</p>
                                    </div>
                                )}
                            </>
                        )}
                    </div>

                    {result ? (
                        <Button type="button" variant="outline" onClick={retry}>
                            Responder de novo
                        </Button>
                    ) : (
                        <Button type="submit" disabled={selected === null || processing}>
                            Responder
                        </Button>
                    )}
                </form>
            </CardContent>
        </Card>
    );
}
