import { ConfirmDelete } from '@/components/confirm-delete';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type Option } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { Check, Pencil, Plus, X } from 'lucide-react';
import { type FormEvent, useState } from 'react';

type Catalog = 'disciplinas' | 'bancas';
type Item = Option & { questions_count: number };

const texts = {
    disciplinas: { title: 'Disciplinas', description: 'Matérias usadas para classificar as questões.', placeholder: 'Nova disciplina' },
    bancas: { title: 'Bancas', description: 'Organizadoras dos concursos.', placeholder: 'Nova banca' },
};

export default function CatalogPage({ catalog, items }: { catalog: Catalog; items: Item[] }) {
    const { title, description, placeholder } = texts[catalog];
    const form = useForm({ name: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.catalog.store', catalog), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <AppLayout breadcrumbs={[{ title, href: `/admin/${catalog}` }]}>
            <Head title={title} />

            <div className="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-6">
                <Heading title={title} description={description} />

                <form onSubmit={submit}>
                    <div className="flex gap-2">
                        <Input
                            required
                            maxLength={120}
                            aria-label={placeholder}
                            placeholder={placeholder}
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                        />
                        <Button type="submit" disabled={form.processing}>
                            <Plus /> Adicionar
                        </Button>
                    </div>
                    <InputError className="mt-2" message={form.errors.name} />
                </form>

                {items.length > 0 && (
                    <ul className="divide-y rounded-md border">
                        {items.map((item) => (
                            <CatalogRow key={item.id} catalog={catalog} item={item} />
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}

function CatalogRow({ catalog, item }: { catalog: Catalog; item: Item }) {
    const [editing, setEditing] = useState(false);
    const form = useForm({ name: item.name });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(route('admin.catalog.update', { catalog, id: item.id }), { preserveScroll: true, onSuccess: () => setEditing(false) });
    };

    const cancel = () => {
        form.setData('name', item.name);
        form.clearErrors();
        setEditing(false);
    };

    if (editing) {
        return (
            <li className="p-3">
                <form onSubmit={submit} className="flex gap-2">
                    <Input
                        autoFocus
                        required
                        maxLength={120}
                        aria-label="Nome"
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                    />
                    <Button type="submit" size="icon" aria-label="Salvar" disabled={form.processing}>
                        <Check />
                    </Button>
                    <Button type="button" size="icon" variant="ghost" aria-label="Cancelar" onClick={cancel}>
                        <X />
                    </Button>
                </form>
                <InputError className="mt-2" message={form.errors.name} />
            </li>
        );
    }

    return (
        <li className="flex items-center justify-between gap-2 p-3">
            <div>
                <p className="text-sm font-medium">{item.name}</p>
                <p className="text-muted-foreground text-xs">
                    {item.questions_count} {item.questions_count === 1 ? 'questão' : 'questões'}
                </p>
            </div>
            <div className="flex">
                <Button variant="ghost" size="icon" aria-label="Editar" onClick={() => setEditing(true)}>
                    <Pencil />
                </Button>
                <ConfirmDelete
                    url={route('admin.catalog.destroy', { catalog, id: item.id })}
                    title={`Excluir ${item.name}?`}
                    description="Só é possível excluir se não houver questões vinculadas."
                />
            </div>
        </li>
    );
}
