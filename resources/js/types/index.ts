import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: { success: string | null; error: string | null };
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    role: 'admin' | 'user';
}

export type Difficulty = 'easy' | 'medium' | 'hard';
export type QuestionStatus = 'private' | 'pending' | 'published' | 'rejected';

export interface Option {
    id: number;
    name: string;
}

export interface FilterOptions {
    subjects: Option[];
    examBoards: Option[];
}

export interface Question {
    id: number;
    statement: string;
    organization: string | null;
    year: number | null;
    difficulty: Difficulty;
    status: QuestionStatus;
    subject: string;
    exam_board: string | null;
    author?: string | null;
    last_is_correct?: boolean | null;
    alternatives?: { id: number; text: string }[];
}

export interface EditableQuestion {
    id: number;
    subject_id: number;
    exam_board_id: number | null;
    organization: string | null;
    year: number | null;
    difficulty: Difficulty;
    status: QuestionStatus;
    statement: string;
    explanation: string | null;
    alternatives: { id: number; text: string; is_correct: boolean }[];
}

export interface AnswerResult {
    is_correct: boolean;
    correct_alternative_id: number;
    explanation: string | null;
}

export interface Paginated<T> {
    data: T[];
    links: { prev: string | null; next: string | null };
    meta: { current_page: number; last_page: number; total: number };
}
