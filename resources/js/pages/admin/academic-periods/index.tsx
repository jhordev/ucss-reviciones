import { Head, Link } from '@inertiajs/react';
import { ListChecks, Pencil, Plus } from 'lucide-react';
import AcademicPeriodController from '@/actions/App/Http/Controllers/Admin/AcademicPeriodController';
import ReviewStageController from '@/actions/App/Http/Controllers/Admin/ReviewStageController';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { AcademicPeriod, Option, Paginated } from '@/types';

export default function AcademicPeriodsIndex({
    periods,
    statuses,
}: {
    periods: Paginated<AcademicPeriod>;
    statuses: Option[];
}) {
    const statusLabel = (value: string) =>
        statuses.find((status) => status.value === value)?.label ?? value;

    return (
        <>
            <Head title="Semestres académicos" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Semestres académicos"
                    description="Periodos en los que se monitorean las aulas digitales."
                    actions={
                        <Button asChild>
                            <Link href={AcademicPeriodController.create()}>
                                <Plus /> Nuevo semestre
                            </Link>
                        </Button>
                    }
                />
                <DataTable
                    rows={periods.data}
                    columns={[
                        {
                            header: 'Código',
                            cell: (row) => (
                                <span className="font-medium">{row.code}</span>
                            ),
                        },
                        { header: 'Nombre', cell: (row) => row.name },
                        {
                            header: 'Inicio',
                            cell: (row) => formatDate(row.starts_on),
                        },
                        {
                            header: 'Fin',
                            cell: (row) => formatDate(row.ends_on),
                        },
                        { header: 'Semanas', cell: (row) => row.total_weeks },
                        {
                            header: 'Etapas',
                            cell: (row) => (
                                <Link
                                    href={ReviewStageController.index(row.id)}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {row.review_stages_count}
                                </Link>
                            ),
                        },
                        { header: 'Aulas', cell: (row) => row.courses_count },
                        {
                            header: 'Estado',
                            cell: (row) => (
                                <Badge
                                    variant={
                                        row.status === 'active'
                                            ? 'default'
                                            : 'secondary'
                                    }
                                >
                                    {statusLabel(row.status)}
                                </Badge>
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
                                        aria-label="Etapas y criterios"
                                        title="Etapas y criterios"
                                    >
                                        <Link
                                            href={ReviewStageController.index(
                                                row.id,
                                            )}
                                        >
                                            <ListChecks className="size-4" />
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Editar"
                                    >
                                        <Link
                                            href={AcademicPeriodController.edit(
                                                row.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={AcademicPeriodController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar el semestre ${row.code}?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={periods} />
            </div>
        </>
    );
}

AcademicPeriodsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Semestres académicos',
            href: AcademicPeriodController.index(),
        },
    ],
};
