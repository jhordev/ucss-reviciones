import { Head, Link } from '@inertiajs/react';
import { FileDown, Pencil, Plus } from 'lucide-react';
import TeacherController from '@/actions/App/Http/Controllers/Admin/TeacherController';
import ActiveBadge from '@/components/admin/active-badge';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import ImportDialog from '@/components/admin/import-dialog';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated, Teacher } from '@/types';

export default function TeachersIndex({
    teachers,
    filters,
}: {
    teachers: Paginated<Teacher>;
    filters: { search: string };
}) {
    return (
        <>
            <Head title="Docentes" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Docentes"
                    description="Docentes responsables de las aulas digitales."
                    actions={
                        <>
                            <ImportDialog
                                title="Importar docentes"
                                description="Llena la plantilla (una fila por docente) y súbela. Si el DNI ya está registrado, se actualizan sus datos; las celdas opcionales vacías no cambian lo registrado."
                                templateUrl={
                                    TeacherController.importTemplate().url
                                }
                                form={TeacherController.import.form()}
                            />
                            <Button variant="outline" asChild>
                                <a
                                    href={
                                        TeacherController.export({
                                            query: filters.search
                                                ? { search: filters.search }
                                                : {},
                                        }).url
                                    }
                                >
                                    <FileDown /> Exportar Excel
                                </a>
                            </Button>
                            <Button asChild>
                                <Link href={TeacherController.create()}>
                                    <Plus /> Nuevo docente
                                </Link>
                            </Button>
                        </>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar por nombre, documento o correo"
                />
                <DataTable
                    rows={teachers.data}
                    columns={[
                        {
                            header: 'Documento',
                            cell: (row) => row.document_number,
                        },
                        {
                            header: 'Apellidos y nombres',
                            cell: (row) => (
                                <span className="font-medium">
                                    {row.full_name}
                                </span>
                            ),
                        },
                        { header: 'Correo', cell: (row) => row.email ?? '—' },
                        { header: 'Teléfono', cell: (row) => row.phone ?? '—' },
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
                                            href={TeacherController.edit(
                                                row.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={TeacherController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar al docente ${row.full_name}?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={teachers} />
            </div>
        </>
    );
}

TeachersIndex.layout = {
    breadcrumbs: [{ title: 'Docentes', href: TeacherController.index() }],
};
