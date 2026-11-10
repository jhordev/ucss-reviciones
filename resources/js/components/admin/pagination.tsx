import { Link } from '@inertiajs/react';
import type { Paginated } from '@/types';
import { cn } from '@/lib/utils';

function cleanLabel(label: string): string {
    return label
        .replace('&laquo; Previous', '« Anterior')
        .replace('Next &raquo;', 'Siguiente »')
        .replace('pagination.previous', '« Anterior')
        .replace('pagination.next', 'Siguiente »');
}

export default function Pagination<T>({
    paginator,
}: {
    paginator: Paginated<T>;
}) {
    if (paginator.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-col items-center justify-between gap-3 text-sm sm:flex-row">
            <p className="text-muted-foreground">
                Mostrando {paginator.from}–{paginator.to} de {paginator.total}
            </p>
            {paginator.last_page > 1 && (
                <nav className="flex flex-wrap gap-1" aria-label="Paginación">
                    {paginator.links.map((link, index) =>
                        link.url ? (
                            <Link
                                key={index}
                                href={link.url}
                                preserveScroll
                                preserveState
                                className={cn(
                                    'rounded-md border px-3 py-1.5 transition-colors hover:bg-accent',
                                    link.active &&
                                        'border-primary bg-primary text-primary-foreground hover:bg-primary/90',
                                )}
                            >
                                {cleanLabel(link.label)}
                            </Link>
                        ) : (
                            <span
                                key={index}
                                className="rounded-md border px-3 py-1.5 text-muted-foreground opacity-50"
                            >
                                {cleanLabel(link.label)}
                            </span>
                        ),
                    )}
                </nav>
            )}
        </div>
    );
}
