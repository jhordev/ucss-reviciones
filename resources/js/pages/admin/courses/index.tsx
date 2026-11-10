import { Head, Link } from '@inertiajs/react';
import { ExternalLink, FileDown, Pencil, Plus } from 'lucide-react';
import CourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import ImportDialog from '@/components/admin/import-dialog';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import type { Course, Paginated } from '@/types';

export default function CoursesIndex({
    courses,
    periods,
    campuses,
    filters,
}: {
    courses: Paginated<Course>;
    periods: { id: number; code: string }[];
    campuses: { id: number; name: string }[];
    filters: {
        search: string;
        academic_period_id: number | null;
        campus_id: number | null;
    };
}) {
    const exportQuery = Object.fromEntries(
        Object.entries(filters).filter(
            ([, value]) => value !== null && value !== '',
        ),
    );

    return (
        <>
            <Head title="Aulas digitales" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Aulas digitales"
                    description="Cursos de cada semestre con su docente, los revisores de su sede y su aula de Moodle."
                    actions={
                        <>
                            <ImportDialog
                                title="Importar aulas digitales"
                                description="Llena la plantilla (una fila por aula) y súbela. Si el aula ya existe (mismo semestre, asignatura, sede y sección) se actualiza; las asignaturas y docentes nuevos se registran con los datos de la fila."
                                templateUrl={
                                    CourseController.importTemplate().url
                                }
                                form={CourseController.import.form()}
                            />
                            <Button variant="outline" asChild>
                                <a
                                    href={
                                        CourseController.export({
                                            query: exportQuery,
                                        }).url
                                    }
                                >
                                    <FileDown /> Exportar Excel
                                </a>
                            </Button>
                            <Button asChild>
                                <Link href={CourseController.create()}>
                                    <Plus /> Nueva aula
                                </Link>
                            </Button>
                        </>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar asignatura, docente o sección"
                    selects={[
                        {
                            name: 'academic_period_id',
                            label: 'Semestre',
                            value: filters.academic_period_id,
                            allowEmpty: false,
                            options: periods.map((period) => ({
                                value: period.id,
                                label: period.code,
                            })),
                        },
                        {
                            name: 'campus_id',
                            label: 'Sede',
                            value: filters.campus_id,
                            options: campuses.map((campus) => ({
                                value: campus.id,
                                label: campus.name,
                            })),
                        },
                    ]}
                />
                <DataTable
                    rows={courses.data}
                    empty="No hay aulas registradas para este semestre."
                    columns={[
                        {
                            header: 'Asignatura',
                            cell: (row) => (
                                <div className="grid">
                                    <Link
                                        href={CourseController.show(row.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {row.subject?.name}
                                    </Link>
                                    <span className="text-xs text-muted-foreground">
                                        {row.subject?.code} · Ciclo{' '}
                                        {row.subject?.cycle}
                                    </span>
                                </div>
                            ),
                        },
                        { header: 'Sección', cell: (row) => row.section },
                        {
                            header: 'Sede / Programa',
                            cell: (row) => (
                                <div className="grid">
                                    <span>{row.campus?.name}</span>
                                    <span className="text-xs text-muted-foreground">
                                        {row.program?.name}
                                    </span>
                                </div>
                            ),
                        },
                        {
                            header: 'Docente',
                            cell: (row) => row.teacher?.full_name ?? '—',
                        },
                        {
                            header: 'Revisores (sede)',
                            cell: (row) =>
                                row.campus?.reviewers &&
                                row.campus.reviewers.length > 0 ? (
                                    row.campus.reviewers
                                        .map((reviewer) => reviewer.name)
                                        .join(', ')
                                ) : (
                                    <span className="text-muted-foreground">
                                        Sin revisores
                                    </span>
                                ),
                        },
                        {
                            header: 'Matriculados',
                            cell: (row) => row.enrolled_students,
                        },
                        {
                            header: 'Acciones',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-1">
                                    {row.moodle_url && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            asChild
                                            aria-label="Abrir en Moodle"
                                        >
                                            <a
                                                href={row.moodle_url}
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                <ExternalLink className="size-4" />
                                            </a>
                                        </Button>
                                    )}
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Editar"
                                    >
                                        <Link
                                            href={CourseController.edit(row.id)}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={CourseController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar el aula ${row.subject?.name} (${row.section})?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={courses} />
            </div>
        </>
    );
}

CoursesIndex.layout = {
    breadcrumbs: [{ title: 'Aulas digitales', href: CourseController.index() }],
};
