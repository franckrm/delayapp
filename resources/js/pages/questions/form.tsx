import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { labelsToOptions, OptionSelect, toOptions } from '@/components/option-select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { difficultyLabels, letter } from '@/lib/questions';
import { type EditableQuestion, type FilterOptions } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { type FormEvent } from 'react';

interface Props {
    mode: 'admin' | 'user';
    question: EditableQuestion | null;
    options: FilterOptions;
}

type AlternativeInput = {
    id: number | null;
    text: string;
    /** Identidade estável da linha no React; o servidor ignora. */
    key: string;
};

const MIN_ALTERNATIVES = 2;
const MAX_ALTERNATIVES = 5;

const newAlternative = (text = ''): AlternativeInput => ({ id: null, text, key: Math.random().toString(36).slice(2) });

export default function QuestionForm({ mode, question, options }: Props) {
    const { data, setData, post, put, processing, errors } = useForm({
        subject_id: question ? String(question.subject_id) : '',
        exam_board_id: question?.exam_board_id ? String(question.exam_board_id) : '',
        organization: question?.organization ?? '',
        year: question?.year ? String(question.year) : '',
        difficulty: question?.difficulty ?? 'medium',
        statement: question?.statement ?? '',
        explanation: question?.explanation ?? '',
        alternatives:
            question?.alternatives.map(({ id, text }): AlternativeInput => ({ id, text, key: String(id) })) ??
            Array.from({ length: MAX_ALTERNATIVES }, () => newAlternative()),
        correct: question?.alternatives.findIndex(({ is_correct }) => is_correct) ?? null,
        submit_for_review: question?.status === 'pending',
    });

    const isAdmin = mode === 'admin';
    const routes = isAdmin ? 'admin.questions' : 'my-questions';
    const title = question ? 'Editar questão' : 'Nova questão';
    const errorFor = (key: string) => (errors as Record<string, string | undefined>)[key];

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (question) {
            put(route(`${routes}.update`, question.id));
        } else {
            post(route(`${routes}.store`));
        }
    };

    const removeAlternative = (index: number) => {
        const { correct } = data;

        setData({
            ...data,
            alternatives: data.alternatives.filter((_, i) => i !== index),
            correct: correct === null || correct === index ? null : correct > index ? correct - 1 : correct,
        });
    };

    return (
        <AppLayout
            breadcrumbs={[
                isAdmin ? { title: 'Banco de questões', href: '/admin/questoes' } : { title: 'Minhas questões', href: '/minhas-questoes' },
                { title, href: '#' },
            ]}
        >
            <Head title={title} />

            <form onSubmit={submit} className="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-6">
                <Heading
                    title={title}
                    description={isAdmin ? 'Questões criadas aqui são publicadas para todos.' : 'Crie questões para o seu próprio estudo.'}
                />

                <div className="grid gap-4 sm:grid-cols-2">
                    <Field id="subject_id" label="Disciplina" error={errors.subject_id}>
                        <OptionSelect
                            id="subject_id"
                            value={data.subject_id}
                            onChange={(value) => setData('subject_id', value)}
                            options={toOptions(options.subjects)}
                        />
                    </Field>
                    <Field id="difficulty" label="Dificuldade" error={errors.difficulty}>
                        <OptionSelect
                            id="difficulty"
                            value={data.difficulty}
                            onChange={(value) => setData('difficulty', value as typeof data.difficulty)}
                            options={labelsToOptions(difficultyLabels)}
                        />
                    </Field>
                    <Field id="exam_board_id" label="Banca (opcional)" error={errors.exam_board_id}>
                        <OptionSelect
                            id="exam_board_id"
                            value={data.exam_board_id}
                            onChange={(value) => setData('exam_board_id', value)}
                            options={toOptions(options.examBoards)}
                            emptyLabel="Sem banca"
                        />
                    </Field>
                    <Field id="year" label="Ano (opcional)" error={errors.year}>
                        <Input id="year" type="number" value={data.year} onChange={(event) => setData('year', event.target.value)} />
                    </Field>
                </div>

                <Field id="organization" label="Órgão ou prova (opcional)" error={errors.organization}>
                    <Input
                        id="organization"
                        maxLength={160}
                        value={data.organization}
                        onChange={(event) => setData('organization', event.target.value)}
                    />
                </Field>

                <Field id="statement" label="Enunciado" error={errors.statement}>
                    <Textarea
                        id="statement"
                        required
                        rows={6}
                        maxLength={10000}
                        value={data.statement}
                        onChange={(event) => setData('statement', event.target.value)}
                    />
                </Field>

                <fieldset className="space-y-3">
                    <legend className="mb-1 text-sm font-medium">Alternativas</legend>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-muted-foreground text-sm">Marque a alternativa correta.</p>
                        {!question && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setData({ ...data, alternatives: [newAlternative('Certo'), newAlternative('Errado')], correct: null })}
                            >
                                Usar Certo/Errado
                            </Button>
                        )}
                    </div>

                    {data.alternatives.map((alternative, index) => (
                        <div key={alternative.key}>
                            <div className="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="correct"
                                    required
                                    className="accent-primary size-4 shrink-0"
                                    aria-label={`Letra ${letter(index)} é a correta`}
                                    checked={data.correct === index}
                                    onChange={() => setData('correct', index)}
                                />
                                <span className="w-4 text-sm font-semibold">{letter(index)}</span>
                                <Textarea
                                    required
                                    rows={1}
                                    maxLength={2000}
                                    className="min-h-10"
                                    aria-label={`Texto da alternativa ${letter(index)}`}
                                    value={alternative.text}
                                    onChange={(event) =>
                                        setData(
                                            'alternatives',
                                            data.alternatives.map((item, i) => (i === index ? { ...item, text: event.target.value } : item)),
                                        )
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Remover alternativa ${letter(index)}`}
                                    disabled={data.alternatives.length <= MIN_ALTERNATIVES}
                                    onClick={() => removeAlternative(index)}
                                >
                                    <X />
                                </Button>
                            </div>
                            <InputError className="mt-1 ml-10" message={errorFor(`alternatives.${index}.text`)} />
                        </div>
                    ))}

                    {data.alternatives.length < MAX_ALTERNATIVES && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setData('alternatives', [...data.alternatives, newAlternative()])}
                        >
                            <Plus /> Adicionar alternativa
                        </Button>
                    )}
                    <InputError message={errors.alternatives ?? errors.correct} />
                </fieldset>

                <Field id="explanation" label="Comentário (opcional)" error={errors.explanation}>
                    <Textarea
                        id="explanation"
                        rows={4}
                        maxLength={10000}
                        placeholder="Aparece depois da resposta, explicando o gabarito."
                        value={data.explanation}
                        onChange={(event) => setData('explanation', event.target.value)}
                    />
                </Field>

                {!isAdmin && (
                    <div className="flex items-start gap-3 rounded-md border p-4">
                        <Checkbox
                            id="submit_for_review"
                            checked={data.submit_for_review}
                            onCheckedChange={(checked) => setData('submit_for_review', checked === true)}
                        />
                        <div className="space-y-1">
                            <Label htmlFor="submit_for_review">Enviar para o banco público</Label>
                            <p className="text-muted-foreground text-sm">
                                Um administrador vai analisar. Depois de publicada, a questão não poderá mais ser editada por você.
                            </p>
                        </div>
                    </div>
                )}

                <div className="flex gap-2">
                    <Button type="submit" disabled={processing}>
                        {isAdmin && !question ? 'Publicar questão' : 'Salvar questão'}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={route(`${routes}.index`)}>Cancelar</Link>
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}

function Field({ id, label, error, children }: { id: string; label: string; error?: string; children: React.ReactNode }) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
