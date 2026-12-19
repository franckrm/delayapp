import { Button } from '@/components/ui/button';
import { type Paginated } from '@/types';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export function Pagination({ page }: { page: Paginated<unknown> }) {
    const { current_page, last_page } = page.meta;

    if (last_page <= 1) return null;

    return (
        <nav className="flex items-center justify-between gap-2" aria-label="Paginação">
            <PageLink href={page.links.prev}>
                <ChevronLeft /> Anterior
            </PageLink>
            <span className="text-muted-foreground text-sm">
                Página {current_page} de {last_page}
            </span>
            <PageLink href={page.links.next}>
                Próxima <ChevronRight />
            </PageLink>
        </nav>
    );
}

function PageLink({ href, children }: { href: string | null; children: React.ReactNode }) {
    if (!href) {
        return (
            <Button variant="outline" size="sm" disabled>
                {children}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <Link href={href} prefetch>
                {children}
            </Link>
        </Button>
    );
}
