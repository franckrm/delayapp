import Heading from '@/components/heading';
import { labelsToOptions, OptionSelect, toOptions } from '@/components/option-select';
import { Pagination } from '@/components/pagination';
import { QuestionCard } from '@/components/question-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { difficultyLabels } from '@/lib/questions';
import { type FilterOptions, type Paginated, type Question } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';

type Filters = Partial<Record<'search' | 'subject' | 'board' | 'year' | 'difficulty' | 'progress' | 'source', string>>;

interface Props {
    questions: Paginated<Question>;
    filters: Filters;
    options: FilterOptions;
}

const progressLabels = { unanswered: 'Não respondidas', correct: 'Que acertei', wrong: 'Que errei' };

export default function QuestionBank({ questions, filters, options }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [year, setYear] = useState(filters.year ?? '');

    const apply = (changes: Filters) => {
        const next = Object.fromEntries(Object.entries({ ...filters, search, year, ...changes }).filter(([, value]) => value));

        router.get(route('questions.index'), next, {
            only: ['questions', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const clear = () => {
        setSearch('');
        setYear('');
        router.get(route('questions.index'), {}, { only: ['questions', 'filters'], preserveState: true });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        apply({});
    };

    const total = questions.meta.total;

    return (
        <AppLayout breadcrumbs={[{ title: 'Resolver questões', href: '/questoes' }]}>
            <Head title="Resolver questões" />

            <div className="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
                <Heading title="Resolver questões" description="Filtre, responda e veja a correção na hora." />

                <form onSubmit={submit} className="space-y-3">
                    <div className="flex gap-2">
                        <Input
                            type="search"
                            aria-label="Buscar no enunciado"
                            placeholder="Buscar no enunciado"
                            maxLength={100}
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                        <Button type="submit">
                            <Search /> Buscar
                        </Button>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <OptionSelect
                            label="Disciplina"
                            value={filters.subject ?? ''}
                            onChange={(subject) => apply({ subject })}
                            options={toOptions(options.subjects)}
                            emptyLabel="Todas as disciplinas"
                        />
                        <OptionSelect
                            label="Banca"
                            value={filters.board ?? ''}
                            onChange={(board) => apply({ board })}
                            options={toOptions(options.examBoards)}
                            emptyLabel="Todas as bancas"
                        />
                        <OptionSelect
                            label="Dificuldade"
                            value={filters.difficulty ?? ''}
                            onChange={(difficulty) => apply({ difficulty })}
                            options={labelsToOptions(difficultyLabels)}
                            emptyLabel="Qualquer dificuldade"
                        />
                        <OptionSelect
                            label="Desempenho"
                            value={filters.progress ?? ''}
                            onChange={(progress) => apply({ progress })}
                            options={labelsToOptions(progressLabels)}
                            emptyLabel="Respondidas ou não"
                        />
                        <OptionSelect
                            label="Origem"
                            value={filters.source ?? ''}
                            onChange={(source) => apply({ source })}
                            options={[{ value: 'mine', label: 'Minhas questões' }]}
                            emptyLabel="Banco público"
                        />
                        <Input
                            type="number"
                            aria-label="Ano"
                            placeholder="Ano"
                            min={1950}
                            max={2100}
                            value={year}
                            onChange={(event) => setYear(event.target.value)}
                            onBlur={() => year !== (filters.year ?? '') && apply({})}
                        />
                    </div>
                </form>

                <div className="flex items-center justify-between text-sm">
                    <p className="text-muted-foreground">
                        {total.toLocaleString('pt-BR')} {total === 1 ? 'questão encontrada' : 'questões encontradas'}
                    </p>
                    {Object.keys(filters).length > 0 && (
                        <Button variant="link" size="sm" className="px-0" onClick={clear}>
                            Limpar filtros
                        </Button>
                    )}
                </div>

                {questions.data.map((question) => (
                    <QuestionCard key={question.id} question={question} />
                ))}

                {total === 0 && (
                    <p className="text-muted-foreground rounded-md border border-dashed p-10 text-center text-sm">
                        Nenhuma questão encontrada. Tente remover algum filtro.
                    </p>
                )}

                <Pagination page={questions} />
            </div>
        </AppLayout>
    );
}
