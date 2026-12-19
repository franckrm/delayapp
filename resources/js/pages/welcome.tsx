import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

const features = [
    { title: 'Correção na hora', text: 'Responda e veja o gabarito comentado sem sair da página.' },
    { title: 'Foco no que você erra', text: 'Filtre por disciplina, banca e pelas questões que você errou.' },
    { title: 'Suas próprias questões', text: 'Crie questões para revisar ou envie para o banco público.' },
];

export default function Welcome() {
    const { auth, name } = usePage<SharedData>().props;

    return (
        <div className="mx-auto flex min-h-svh max-w-5xl flex-col px-6">
            <Head title="Questões de concurso" />

            <header className="flex h-16 items-center justify-between">
                <span className="flex items-center gap-2 font-semibold">
                    <AppLogoIcon className="text-primary size-6" /> {name}
                </span>
                {auth.user ? (
                    <Button asChild>
                        <Link href={route('dashboard')}>Ir para o painel</Link>
                    </Button>
                ) : (
                    <Button variant="ghost" asChild>
                        <Link href={route('login')} prefetch>
                            Entrar
                        </Link>
                    </Button>
                )}
            </header>

            <main className="flex flex-1 flex-col justify-center gap-16 py-16">
                <section className="max-w-2xl space-y-6">
                    <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl">Passe no concurso praticando questões</h1>
                    <p className="text-muted-foreground text-lg">Resolva, entenda cada gabarito e acompanhe sua evolução por disciplina.</p>
                    {!auth.user && (
                        <Button size="lg" asChild>
                            <Link href={route('register')} prefetch>
                                Criar conta
                            </Link>
                        </Button>
                    )}
                </section>

                <section className="grid gap-8 border-t pt-10 sm:grid-cols-3">
                    {features.map(({ title, text }) => (
                        <div key={title}>
                            <h2 className="font-medium">{title}</h2>
                            <p className="text-muted-foreground mt-1 text-sm">{text}</p>
                        </div>
                    ))}
                </section>
            </main>
        </div>
    );
}
