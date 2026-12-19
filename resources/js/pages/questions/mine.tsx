import { ConfirmDelete } from '@/components/confirm-delete';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import { QuestionRow } from '@/components/question-row';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type Paginated, type Question } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';

export default function MyQuestions({ questions }: { questions: Paginated<Question> }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Minhas questões', href: '/minhas-questoes' }]}>
            <Head title="Minhas questões" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title="Minhas questões" description="Só você vê suas questões, a menos que as envie para o banco público." />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={route('questions.index', { source: 'mine' })}>Resolver</Link>
                        </Button>
                        <Button asChild>
                            <Link href={route('my-questions.create')} prefetch>
                                <Plus /> Nova questão
                            </Link>
                        </Button>
                    </div>
                </div>

                {questions.data.length === 0 ? (
                    <p className="text-muted-foreground rounded-md border border-dashed p-10 text-center text-sm">
                        Você ainda não criou nenhuma questão.
                    </p>
                ) : (
                    <ul className="divide-y rounded-md border">
                        {questions.data.map((question) => (
                            <QuestionRow key={question.id} question={question}>
                                {question.status !== 'published' && (
                                    <>
                                        <Button variant="ghost" size="icon" asChild>
                                            <Link href={route('my-questions.edit', question.id)} aria-label="Editar">
                                                <Pencil />
                                            </Link>
                                        </Button>
                                        <ConfirmDelete
                                            url={route('my-questions.destroy', question.id)}
                                            title="Excluir esta questão?"
                                            description="Suas respostas a ela também serão apagadas. Esta ação não pode ser desfeita."
                                        />
                                    </>
                                )}
                            </QuestionRow>
                        ))}
                    </ul>
                )}

                <Pagination page={questions} />
            </div>
        </AppLayout>
    );
}
