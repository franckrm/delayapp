import { type Difficulty, type QuestionStatus } from '@/types';

export const difficultyLabels: Record<Difficulty, string> = {
    easy: 'Fácil',
    medium: 'Média',
    hard: 'Difícil',
};

export const statusLabels: Record<QuestionStatus, string> = {
    private: 'Privada',
    pending: 'Em análise',
    published: 'Publicada',
    rejected: 'Recusada',
};

export const letter = (index: number) => String.fromCharCode(65 + index);
