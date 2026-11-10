import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import CampusController from '@/actions/App/Http/Controllers/Admin/CampusController';
import ActiveBadge from '@/components/admin/active-badge';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { Campus, Paginated } from '@/types';

export default function CampusesIndex({
    campuses,
    filters,
}: {
    campuses: Paginated<Campus>;
    filters: { search: string };
}) {
    return (
        <>
            <Head title="Sedes" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Sedes"
                    description="Sedes universitarias y programas de estudio que se dictan en cada una."
                    actions={
                        <Button asChild>
                            <Link href={CampusController.create()}>
                                <Plus /> Nueva sede
                            </Link>
                        </Button>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar por código o nombre"
                />
                <DataTable
                    rows={campuses.data}
                    columns={[
                        { header: 'Código', cell: (row) => row.code },
                        {
                            header: 'Sede',
                            cell: (row) => (
                                <span className="font-medium">{row.name}</span>
                            ),
                        },
                        {
                            header: 'Programas',
                            cell: (row) => (
                                <div className="flex flex-wrap gap-1">
                                    {row.programs?.map((program) => (
                                        <Badge
                                            key={program.id}
                                            variant="outline"
                                        >
                                            {program.name}
                                        </Badge>
                                    ))}
                                </div>
                            ),
                        },
                        {
                            header: 'Revisores',
                            cell: (row) =>
                                row.reviewers && row.reviewers.length > 0 ? (
                                    <div className="flex flex-wrap gap-1">
                                        {row.reviewers.map((reviewer) => (
                                            <Badge
                                                key={reviewer.id}
                                                variant="secondary"
                                            >
                                                {reviewer.name}
                                            </Badge>
                                        ))}
                                    </div>
                                ) : (
                                    <span className="text-muted-foreground">
                                        Sin revisores
                                    </span>
                                ),
                        },
                        { header: 'Aulas', cell: (row) => row.courses_count },
                        {
                            header: 'Estado',
                            cell: (row) => (
                                <ActiveBadge active={row.is_active} />
                            ),
                        },
                        {
                            header: 'Acciones',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Editar"
                                    >
                                        <Link
                                            href={CampusController.edit(row.id)}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={CampusController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar la sede ${row.name}?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={campuses} />
            </div>
        </>
    );
}

CampusesIndex.layout = {
    breadcrumbs: [{ title: 'Sedes', href: CampusController.index() }],
};
