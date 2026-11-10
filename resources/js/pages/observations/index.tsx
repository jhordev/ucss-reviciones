import { Head, Link } from '@inertiajs/react';
import ObservationController from '@/actions/App/Http/Controllers/Reviews/ObservationController';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import DataTable from '@/components/admin/data-table';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { ObservationStatusBadge } from '@/components/reviews/review-badges';
import type { ObservationListItem, Option, Paginated } from '@/types';

type SelectOption = { value: number; label: string };

export default function ObservationsIndex({
    observations,
    periods,
    period,
    campuses,
    statuses,
    filters,
}: {
    observations: Paginated<ObservationListItem>;
    periods: SelectOption[];
    period: { id: number; code: string; name: string } | null;
    campuses: SelectOption[];
    statuses: Option[];
    filters: { search: string; status: string | null; campus: number | null };
}) {
    return (
        <>
            <Head title="Observaciones" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Observaciones"
                    description={`Incumplimientos registrados en las revisiones${period ? ` del ${period.code}` : ''} y el estado de su subsanación.`}
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar asignatura, sección o docente..."
                    selects={[
                        {
                            name: 'period',
                            label: 'Semestre',
                            value: period?.id ?? null,
                            options: periods,
                            allowEmpty: false,
                        },
                        {
                            name: 'status',
                            label: 'Estado',
                            value: filters.status,
                            options: statuses,
                        },
                        {
                            name: 'campus',
                            label: 'Sede',
                            value: filters.campus,
                            options: campuses,
                        },
                    ]}
                />
                <DataTable
                    rows={observations.data}
                    empty="No hay observaciones con estos filtros."
                    columns={[
                        {
                            header: 'Aula',
                            cell: (row) => (
                                <div className="grid gap-0.5">
                                    <span className="font-medium">
                                        {row.course}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {row.campus}
                                        {row.teacher && ` · ${row.teacher}`}
                                    </span>
                                </div>
                            ),
                        },
                        {
                            header: 'Observación',
                            className: 'max-w-md',
                            cell: (row) => (
                                <div className="grid gap-0.5">
                                    <span className="text-xs text-muted-foreground">
                                        {row.criterion
                                            ? `${row.criterion.code} · ${row.criterion.name}`
                                            : 'General'}
                                        {row.week_number &&
                                            ` · Semana ${row.week_number}`}
                                    </span>
                                    <span>{row.description}</span>
                                    {row.last_comment && (
                                        <span className="text-xs text-muted-foreground italic">
                                            Último seguimiento:{' '}
                                            {row.last_comment}
                                        </span>
                                    )}
                                </div>
                            ),
                        },
                        {
                            header: 'Estado',
                            cell: (row) => (
                                <div className="grid justify-items-start gap-1">
                                    <ObservationStatusBadge
                                        status={row.status}
                                        label={row.status_label}
                                    />
                                    {row.resolved_stage && (
                                        <span className="text-xs text-muted-foreground">
                                            en la etapa {row.resolved_stage}
                                        </span>
                                    )}
                                </div>
                            ),
                        },
                        {
                            header: 'Origen',
                            cell: (row) => (
                                <Link
                                    href={ReviewController.show(row.review_id)}
                                    className="whitespace-nowrap underline-offset-4 hover:underline"
                                >
                                    Etapa {row.stage}
                                </Link>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={observations} />
            </div>
        </>
    );
}

ObservationsIndex.layout = {
    breadcrumbs: [
        { title: 'Observaciones', href: ObservationController.index() },
    ],
};
