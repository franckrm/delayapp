import { Badge } from '@/components/ui/badge';
import { difficultyLabels } from '@/lib/questions';
import { type Question } from '@/types';

export function QuestionMeta({ question, children }: { question: Question; children?: React.ReactNode }) {
    const origin = [question.exam_board, question.organization, question.year].filter(Boolean).join(' · ');

    return (
        <div className="text-muted-foreground flex flex-wrap items-center gap-2 text-sm">
            <span>#{question.id}</span>
            <Badge variant="secondary">{question.subject}</Badge>
            <Badge variant="outline">{difficultyLabels[question.difficulty]}</Badge>
            {children}
            {origin && <span>{origin}</span>}
        </div>
    );
}
