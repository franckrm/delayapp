import { QuestionMeta } from '@/components/question-meta';
import { Badge } from '@/components/ui/badge';
import { statusLabels } from '@/lib/questions';
import { type Question } from '@/types';

/** Linha das telas de gestão: resumo da questão à esquerda, ações à direita. */
export function QuestionRow({ question, children }: { question: Question; children: React.ReactNode }) {
    return (
        <li className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0 space-y-2">
                <p className="line-clamp-2 text-sm break-words">{question.statement}</p>
                <QuestionMeta question={question}>
                    <Badge variant={question.status === 'rejected' ? 'destructive' : question.status === 'published' ? 'default' : 'secondary'}>
                        {statusLabels[question.status]}
                    </Badge>
                    {question.author && <span>por {question.author}</span>}
                </QuestionMeta>
            </div>
            <div className="flex shrink-0 items-center gap-1">{children}</div>
        </li>
    );
}
