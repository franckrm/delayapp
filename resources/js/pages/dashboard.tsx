import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import AppLayout from '@/layouts/app-layout';
import { type SharedData } from '@/types';
import { Deferred, Head, Link, usePage } from '@inertiajs/react';

interface Stats {
    totals: { attempts: number; correct: number; questions: number; last_week: number };
    subjects: { id: number; name: string; attempts: number; correct: number }[];
}

const percent = (part: number, total: number) => (total === 0 ? 0 : Math.round((part / total) * 100));

export default function Dashboard({ stats }: { stats?: Stats }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <AppLayout breadcrumbs={[{ title: 'Painel', href: '/dashboard' }]}>
            <Head title="Painel" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={`Olá, ${auth.user.name.split(' ')[0]}`} description="Seu desempenho até aqui." />
                    <Button asChild>
                        <Link href={route('questions.index')} prefetch>
                            Resolver questões
                        </Link>
                    </Button>
                </div>

                <Deferred data="stats" fallback={<StatsSkeleton />}>
                    <StatsPanel stats={stats} />
                </Deferred>
            </div>
        </AppLayout>
    );
}

function StatsPanel({ stats }: { stats?: Stats }) {
    if (!stats) return null;

    const { totals, subjects } = stats;

    if (totals.attempts === 0) {
        return (
            <p className="text-muted-foreground rounded-md border border-dashed p-10 text-center text-sm">
                Responda sua primeira questão para ver suas estatísticas.
            </p>
        );
    }

    const tiles = [
        { label: 'Aproveitamento', value: `${percent(totals.correct, totals.attempts)}%` },
        { label: 'Respostas', value: totals.attempts.toLocaleString('pt-BR') },
        { label: 'Questões diferentes', value: totals.questions.toLocaleString('pt-BR') },
        { label: 'Últimos 7 dias', value: totals.last_week.toLocaleString('pt-BR') },
    ];

    return (
        <div className="space-y-6">
            <dl className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {tiles.map(({ label, value }) => (
                    <div key={label} className="rounded-xl border p-5">
                        <dt className="text-muted-foreground text-sm">{label}</dt>
                        <dd className="mt-1 text-3xl font-semibold">{value}</dd>
                    </div>
                ))}
            </dl>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Aproveitamento por disciplina</CardTitle>
                </CardHeader>
                <CardContent>
                    <ul className="space-y-4">
                        {subjects.map(({ id, name, attempts, correct }) => (
                            <li key={id}>
                                <div className="mb-1.5 flex justify-between gap-4 text-sm">
                                    <Link href={route('questions.index', { subject: id })} className="hover:underline">
                                        {name}
                                    </Link>
                                    <span className="text-muted-foreground shrink-0 tabular-nums">
                                        {correct} de {attempts} ({percent(correct, attempts)}%)
                                    </span>
                                </div>
                                <div className="bg-muted h-2 overflow-hidden rounded-full" aria-hidden>
                                    <div className="bg-primary h-full rounded-full" style={{ width: `${percent(correct, attempts)}%` }} />
                                </div>
                            </li>
                        ))}
                    </ul>
                </CardContent>
            </Card>
        </div>
    );
}

function StatsSkeleton() {
    return (
        <div className="space-y-6">
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <Skeleton key={index} className="h-28 rounded-xl" />
                ))}
            </div>
            <Skeleton className="h-64 rounded-xl" />
        </div>
    );
}
