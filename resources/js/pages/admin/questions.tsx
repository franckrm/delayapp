import { ConfirmDelete } from '@/components/confirm-delete';
import Heading from '@/components/heading';
import { labelsToOptions, OptionSelect, toOptions } from '@/components/option-select';
import { Pagination } from '@/components/pagination';
import { QuestionRow } from '@/components/question-row';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { statusLabels } from '@/lib/questions';
import { type FilterOptions, type Paginated, type Question } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Check, Pencil, Plus, Search, X } from 'lucide-react';
import { type FormEvent, useState } from 'react';

type Filters = Partial<Record<'search' | 'subject' | 'status', string>>;

interface Props {
    questions: Paginated<Question>;
    pendingCount: number;
    filters: Filters;
    options: FilterOptions;
}

const { pending, published, rejected } = statusLabels;
const statusOptions = labelsToOptions({ pending, published, rejected });

export default function AdminQuestions({ questions, pendingCount, filters, options }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const apply = (changes: Filters) => {
        const next = Object.fromEntries(Object.entries({ ...filters, search, ...changes }).filter(([, value]) => value));

        router.get(route('admin.questions.index'), next, {
            only: ['questions', 'filters'],
            preserveState: true,
            replace: true,
        });
    };

    const moderate = (question: Question, status: 'published' | 'rejected') =>
        router.patch(route('admin.questions.moderate', question.id), { status }, { preserveScroll: true });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        apply({});
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Banco de questões', href: '/admin/questoes' }]}>
            <Head title="Banco de questões" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title="Banco de questões" description="Publique questões e analise as enviadas pelos usuários." />
                    <Button asChild>
                        <Link href={route('admin.questions.create')} prefetch>
                            <Plus /> Nova questão
                        </Link>
                    </Button>
                </div>

                {pendingCount > 0 && filters.status !== 'pending' && (
                    <div className="bg-muted flex flex-wrap items-center justify-between gap-2 rounded-md p-4 text-sm">
                        <span>{pendingCount === 1 ? '1 questão aguarda análise.' : `${pendingCount} questões aguardam análise.`}</span>
                        <Button variant="outline" size="sm" onClick={() => apply({ status: 'pending' })}>
                            Analisar
                        </Button>
                    </div>
                )}

                <form onSubmit={submit} className="grid gap-3 sm:grid-cols-[1fr_12rem_12rem_auto]">
                    <Input
                        type="search"
                        aria-label="Buscar no enunciado"
                        placeholder="Buscar no enunciado"
                        maxLength={100}
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                    <OptionSelect
                        label="Disciplina"
                        value={filters.subject ?? ''}
                        onChange={(subject) => apply({ subject })}
                        options={toOptions(options.subjects)}
                        emptyLabel="Todas as disciplinas"
                    />
                    <OptionSelect
                        label="Situação"
                        value={filters.status ?? ''}
                        onChange={(status) => apply({ status })}
                        options={statusOptions}
                        emptyLabel="Qualquer situação"
                    />
                    <Button type="submit" variant="outline">
                        <Search /> Buscar
                    </Button>
                </form>

                {questions.data.length === 0 ? (
                    <p className="text-muted-foreground rounded-md border border-dashed p-10 text-center text-sm">Nenhuma questão encontrada.</p>
                ) : (
                    <ul className="divide-y rounded-md border">
                        {questions.data.map((question) => (
                            <QuestionRow key={question.id} question={question}>
                                {question.status === 'pending' && (
                                    <>
                                        <Button size="sm" onClick={() => moderate(question, 'published')}>
                                            <Check /> Publicar
                                        </Button>
                                        <Button size="sm" variant="outline" onClick={() => moderate(question, 'rejected')}>
                                            <X /> Recusar
                                        </Button>
                                    </>
                                )}
                                <Button variant="ghost" size="icon" asChild>
                                    <Link href={route('admin.questions.edit', question.id)} aria-label="Editar">
                                        <Pencil />
                                    </Link>
                                </Button>
                                <ConfirmDelete
                                    url={route('admin.questions.destroy', question.id)}
                                    title="Excluir esta questão?"
                                    description="As respostas de todos os usuários a ela também serão apagadas. Esta ação não pode ser desfeita."
                                />
                            </QuestionRow>
                        ))}
                    </ul>
                )}

                <Pagination page={questions} />
            </div>
        </AppLayout>
    );
}
