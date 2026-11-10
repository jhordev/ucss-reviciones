import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import ProgramController from '@/actions/App/Http/Controllers/Admin/ProgramController';
import ActiveBadge from '@/components/admin/active-badge';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated, Program } from '@/types';

export default function ProgramsIndex({
    programs,
    filters,
}: {
    programs: Paginated<Program>;
    filters: { search: string };
}) {
    return (
        <>
            <Head title="Programas de estudio" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Programas de estudio"
                    description="Regístralos primero; luego asígnalos a las sedes donde se dictan."
                    actions={
                        <Button asChild>
                            <Link href={ProgramController.create()}>
                                <Plus /> Nuevo programa
                            </Link>
                        </Button>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar por código o nombre"
                />
                <DataTable
                    rows={programs.data}
                    columns={[
                        { header: 'Código', cell: (row) => row.code },
                        {
                            header: 'Nombre',
                            cell: (row) => (
                                <span className="font-medium">{row.name}</span>
                            ),
                        },
                        { header: 'Sedes', cell: (row) => row.campuses_count },
                        {
                            header: 'Asignaturas',
                            cell: (row) => row.subjects_count,
                        },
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
                                            href={ProgramController.edit(
                                                row.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={ProgramController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar el programa ${row.name}?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={programs} />
            </div>
        </>
    );
}

ProgramsIndex.layout = {
    breadcrumbs: [
        { title: 'Programas de estudio', href: ProgramController.index() },
    ],
};
