import { Head, Link } from '@inertiajs/react';
import { FileDown, Pencil, Plus } from 'lucide-react';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import ActiveBadge from '@/components/admin/active-badge';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import ImportDialog from '@/components/admin/import-dialog';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated, Program, Subject } from '@/types';

export default function SubjectsIndex({
    subjects,
    programs,
    filters,
}: {
    subjects: Paginated<Subject>;
    programs: Pick<Program, 'id' | 'name'>[];
    filters: { search: string; program_id: number | null };
}) {
    return (
        <>
            <Head title="Asignaturas" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Asignaturas"
                    description="Se reutilizan en cada semestre; el historial de cada periodo se conserva por aula."
                    actions={
                        <>
                            <ImportDialog
                                title="Importar asignaturas"
                                description="Llena la plantilla (una fila por asignatura) y súbela. Si el código ya existe en el programa, se actualizan sus datos."
                                templateUrl={
                                    SubjectController.importTemplate().url
                                }
                                form={SubjectController.import.form()}
                            />
                            <Button variant="outline" asChild>
                                <a
                                    href={
                                        SubjectController.export({
                                            query: {
                                                ...(filters.search
                                                    ? { search: filters.search }
                                                    : {}),
                                                ...(filters.program_id
                                                    ? {
                                                          program_id:
                                                              filters.program_id,
                                                      }
                                                    : {}),
                                            },
                                        }).url
                                    }
                                >
                                    <FileDown /> Exportar Excel
                                </a>
                            </Button>
                            <Button asChild>
                                <Link href={SubjectController.create()}>
                                    <Plus /> Nueva asignatura
                                </Link>
                            </Button>
                        </>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar por código o nombre"
                    selects={[
                        {
                            name: 'program_id',
                            label: 'Programa',
                            value: filters.program_id,
                            options: programs.map((program) => ({
                                value: program.id,
                                label: program.name,
                            })),
                        },
                    ]}
                />
                <DataTable
                    rows={subjects.data}
                    columns={[
                        { header: 'Código', cell: (row) => row.code },
                        {
                            header: 'Asignatura',
                            cell: (row) => (
                                <span className="font-medium">{row.name}</span>
                            ),
                        },
                        {
                            header: 'Programa',
                            cell: (row) => row.program?.name,
                        },
                        { header: 'Ciclo', cell: (row) => row.cycle },
                        {
                            header: 'Créditos',
                            cell: (row) => row.credits ?? '—',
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
                                            href={SubjectController.edit(
                                                row.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={SubjectController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar la asignatura ${row.name}?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={subjects} />
            </div>
        </>
    );
}

SubjectsIndex.layout = {
    breadcrumbs: [{ title: 'Asignaturas', href: SubjectController.index() }],
};
