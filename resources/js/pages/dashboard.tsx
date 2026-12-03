import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Play } from 'lucide-react';
import ObservationController from '@/actions/App/Http/Controllers/Reviews/ObservationController';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import {
    ComplianceBars,
    StatTile,
    StateBar,
    StateLegend,
} from '@/components/dashboard/charts';
import type { StateSegment } from '@/components/dashboard/charts';
import { ComplianceValue } from '@/components/reviews/review-badges';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import { dashboard } from '@/routes';

type SelectOption = { value: number; label: string };

type StageStat = {
    id: number;
    number: number;
    name: string;
    opens_on: string | null;
    closes_on: string | null;
    is_open: boolean;
    has_closed: boolean;
    courses: number;
    completed: number;
    in_progress: number;
    pending: number;
    overdue: number;
    average_compliance: number | null;
};

type GroupStat = {
    label: string;
    average: number | null;
    reviews: number;
    courses: number;
};

type DashboardProps = {
    scope: 'all' | 'mine' | 'program' | 'none';
    scopeLabel?: string | null;
    periods?: SelectOption[];
    period?: { id: number; code: string; name: string } | null;
    campuses?: SelectOption[];
    programs?: SelectOption[];
    filters?: { campus: number | null; program: number | null };
    totals?: {
        courses: number;
        completed: number;
        in_progress: number;
        pending: number;
        overdue: number;
        average_compliance: number | null;
        open_observations: number;
        resolved_observations: number;
    };
    stages?: StageStat[];
    byCampus?: GroupStat[];
    byProgram?: GroupStat[];
    byTeacher?: {
        teacher: string;
        courses: number;
        stages: Record<string, number | null>;
        average: number | null;
    }[];
    criteria?: {
        code: string;
        name: string;
        average: number;
        below_max: number;
        rated: number;
    }[];
    reviewers?: {
        reviewer: string;
        courses: number;
        completed: number;
        in_progress: number;
        pending: number;
        overdue: number;
    }[];
    upcoming?: {
        review_id: number;
        course_id: number;
        stage_id: number;
        course: string;
        stage: number;
        status: 'pending' | 'in_progress';
        closes_on: string | null;
    }[];
};

const stateSegments = (stats: {
    completed: number;
    in_progress: number;
    pending: number;
    overdue: number;
}): StateSegment[] => [
    { key: 'completed', label: 'Finalizadas', value: stats.completed },
    { key: 'inProgress', label: 'En proceso', value: stats.in_progress },
    { key: 'pending', label: 'Pendientes', value: stats.pending },
    { key: 'overdue', label: 'Vencidas', value: stats.overdue },
];

export default function Dashboard(props: DashboardProps) {
    if (props.scope === 'none' || !props.totals) {
        return (
            <>
                <Head title="Panel de control" />
                <div className="p-4">
                    <PageHeader
                        title="Panel de control"
                        description="Tu perfil todavía no tiene indicadores disponibles. Pronto podrás consultar aquí los resultados de tus aulas."
                    />
                </div>
            </>
        );
    }

    const {
        scope,
        scopeLabel,
        periods = [],
        period,
        campuses = [],
        programs = [],
        filters,
        totals,
        stages = [],
        byCampus = [],
        byProgram = [],
        byTeacher = [],
        criteria = [],
        reviewers = [],
        upcoming = [],
    } = props;

    const started = totals.completed + totals.in_progress;
    const generated = started + totals.pending + totals.overdue;
    const hasCompleted = totals.completed > 0;

    return (
        <>
            <Head title="Panel de control" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Panel de control"
                    description={`${period ? period.name : 'Sin semestre'} · ${scope === 'all' ? 'todas las aulas' : scope === 'program' ? `aulas de ${scopeLabel}` : 'mis aulas asignadas'}. El cumplimiento promedio considera solo revisiones cerradas.`}
                />
                <FiltersRow
                    periods={periods}
                    period={period ?? null}
                    campuses={campuses}
                    programs={programs}
                    filters={filters ?? { campus: null, program: null }}
                />

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <StatTile
                        label="Cumplimiento promedio"
                        value={
                            <ComplianceValue
                                value={totals.average_compliance}
                                className="text-3xl"
                            />
                        }
                        hint={`${totals.completed} revisiones cerradas de ${totals.courses} aulas`}
                    />
                    <StatTile
                        label="Avance de revisiones"
                        value={`${started}/${generated}`}
                        hint={`${totals.completed} finalizadas · ${totals.in_progress} en proceso`}
                    />
                    <StatTile
                        label="Revisiones vencidas"
                        value={totals.overdue}
                        tone={totals.overdue > 0 ? 'critical' : undefined}
                        hint={`${totals.pending} pendientes en etapas abiertas`}
                    />
                    <StatTile
                        label="Observaciones por verificar"
                        value={totals.open_observations}
                        hint={
                            scope === 'program' ? (
                                `${totals.resolved_observations} subsanadas`
                            ) : (
                                <Link
                                    href={ObservationController.index({
                                        query: { status: 'open' },
                                    })}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {totals.resolved_observations} subsanadas ·
                                    ver todas
                                </Link>
                            )
                        }
                    />
                </div>

                <div
                    className={
                        scope === 'program'
                            ? 'grid gap-6'
                            : 'grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]'
                    }
                >
                    <Card>
                        <CardHeader>
                            <CardTitle>Avance por etapa</CardTitle>
                            <CardDescription>
                                Estado de la revisión de cada aula en cada
                                etapa.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-5">
                            {stages.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    El semestre no tiene etapas configuradas.
                                </p>
                            ) : (
                                <>
                                    <StateLegend
                                        segments={stateSegments(stages[0])}
                                    />
                                    {stages.map((stage) => (
                                        <div
                                            key={stage.id}
                                            className="grid gap-1.5"
                                        >
                                            <div className="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                                <span className="font-medium">
                                                    Etapa {stage.number} ·{' '}
                                                    {stage.name}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {stage.is_open
                                                        ? `Abierta hasta el ${formatDate(stage.closes_on)}`
                                                        : stage.has_closed
                                                          ? `Cerró el ${formatDate(stage.closes_on)}`
                                                          : `Se habilita el ${formatDate(stage.opens_on)}`}
                                                </span>
                                            </div>
                                            <StateBar
                                                segments={stateSegments(stage)}
                                                total={stage.courses}
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                {stage.completed} finalizadas ·{' '}
                                                {stage.in_progress} en proceso ·{' '}
                                                {stage.pending} pendientes
                                                {stage.overdue > 0 &&
                                                    ` · ${stage.overdue} vencidas`}
                                                {stage.average_compliance !==
                                                    null &&
                                                    ` · cumplimiento ${stage.average_compliance}%`}
                                            </p>
                                        </div>
                                    ))}
                                </>
                            )}
                        </CardContent>
                    </Card>

                    {scope !== 'program' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    {scope === 'all'
                                        ? 'Revisiones en curso'
                                        : 'Mis revisiones por hacer'}
                                </CardTitle>
                                <CardDescription>
                                    Las iniciadas primero; luego las pendientes
                                    de etapas abiertas, por fecha de cierre.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {upcoming.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No hay revisiones por hacer ahora.
                                    </p>
                                ) : (
                                    <ul className="grid gap-2">
                                        {upcoming.map((item) => (
                                            <li
                                                key={item.review_id}
                                                className="flex items-center justify-between gap-2 rounded-lg border p-2.5 text-sm"
                                            >
                                                <div className="grid min-w-0 gap-0.5">
                                                    <span className="truncate font-medium">
                                                        {item.course}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground">
                                                        Etapa {item.stage} ·{' '}
                                                        {item.status ===
                                                        'in_progress'
                                                            ? 'En proceso'
                                                            : 'Pendiente'}{' '}
                                                        · cierra el{' '}
                                                        {formatDate(
                                                            item.closes_on,
                                                        )}
                                                    </span>
                                                </div>
                                                {item.status ===
                                                'in_progress' ? (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={ReviewController.show(
                                                                item.review_id,
                                                            )}
                                                        >
                                                            Continuar
                                                            <ArrowRight />
                                                        </Link>
                                                    </Button>
                                                ) : (
                                                    <Button size="sm" asChild>
                                                        <Link
                                                            href={ReviewController.store(
                                                                [
                                                                    item.course_id,
                                                                    item.stage_id,
                                                                ],
                                                            )}
                                                            as="button"
                                                        >
                                                            <Play /> Comenzar
                                                        </Link>
                                                    </Button>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Cumplimiento por sede</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ComplianceBars
                                rows={byCampus.map((row) => ({
                                    key: row.label,
                                    label: row.label,
                                    value: row.average,
                                    detail: `${row.reviews} revisiones cerradas · ${row.courses} aulas`,
                                }))}
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Cumplimiento por programa</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ComplianceBars
                                rows={byProgram.map((row) => ({
                                    key: row.label,
                                    label: row.label,
                                    value: row.average,
                                    detail: `${row.reviews} revisiones cerradas · ${row.courses} aulas`,
                                }))}
                            />
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Criterios con menor cumplimiento</CardTitle>
                        <CardDescription>
                            Promedio de la calificación obtenida sobre el
                            puntaje máximo de cada criterio, en revisiones
                            cerradas. Los primeros son los que más se incumplen.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ComplianceBars
                            rows={criteria.map((row) => ({
                                key: row.code,
                                label: (
                                    <>
                                        <span className="mr-1 font-mono text-xs text-muted-foreground">
                                            {row.code}
                                        </span>
                                        {row.name}
                                    </>
                                ),
                                value: row.average,
                                detail: `${row.below_max} de ${row.rated} aulas no alcanzaron el máximo`,
                            }))}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Cumplimiento por docente</CardTitle>
                        <CardDescription>
                            Evolución entre etapas; los docentes con menor
                            cumplimiento aparecen primero. Verde ≥ 80 %, ámbar
                            60–79 %, rojo &lt; 60 %.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {!hasCompleted ? (
                            <p className="text-sm text-muted-foreground">
                                Aún no hay revisiones cerradas.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead className="text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <tr className="border-b">
                                            <th className="py-2 pr-4 font-medium">
                                                Docente
                                            </th>
                                            <th className="px-3 py-2 text-right font-medium">
                                                Aulas
                                            </th>
                                            {stages.map((stage) => (
                                                <th
                                                    key={stage.id}
                                                    className="px-3 py-2 text-right font-medium whitespace-nowrap"
                                                >
                                                    Etapa {stage.number}
                                                </th>
                                            ))}
                                            <th className="py-2 pl-3 text-right font-medium">
                                                Promedio
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {byTeacher.map((row) => (
                                            <tr key={row.teacher}>
                                                <td className="py-2 pr-4">
                                                    {row.teacher}
                                                </td>
                                                <td className="px-3 py-2 text-right tabular-nums">
                                                    {row.courses}
                                                </td>
                                                {stages.map((stage) => (
                                                    <td
                                                        key={stage.id}
                                                        className="px-3 py-2 text-right"
                                                    >
                                                        <ComplianceValue
                                                            value={
                                                                row.stages[
                                                                    stage.id
                                                                ] ?? null
                                                            }
                                                        />
                                                    </td>
                                                ))}
                                                <td className="py-2 pl-3 text-right">
                                                    <ComplianceValue
                                                        value={row.average}
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {scope === 'all' && reviewers.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Avance por sede y revisores</CardTitle>
                            <CardDescription>
                                Revisiones de todas las etapas generadas hasta
                                hoy.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <StateLegend
                                segments={stateSegments(reviewers[0])}
                            />
                            <ul className="grid gap-3">
                                {reviewers.map((row) => {
                                    const total =
                                        row.completed +
                                        row.in_progress +
                                        row.pending +
                                        row.overdue;

                                    return (
                                        <li
                                            key={row.reviewer}
                                            className="grid gap-1.5"
                                        >
                                            <div className="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                                <span className="font-medium">
                                                    {row.reviewer}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {row.courses} aulas ·{' '}
                                                    {row.completed}/{total}{' '}
                                                    finalizadas
                                                    {row.overdue > 0 &&
                                                        ` · ${row.overdue} vencidas`}
                                                </span>
                                            </div>
                                            <StateBar
                                                segments={stateSegments(row)}
                                                total={total}
                                            />
                                        </li>
                                    );
                                })}
                            </ul>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

function FiltersRow({
    periods,
    period,
    campuses,
    programs,
    filters,
}: {
    periods: SelectOption[];
    period: { id: number } | null;
    campuses: SelectOption[];
    programs: SelectOption[];
    filters: { campus: number | null; program: number | null };
}) {
    if (periods.length === 0) {
        return null;
    }

    return (
        <ListFilters
            showSearch={false}
            selects={[
                {
                    name: 'period',
                    label: 'Semestre',
                    value: period?.id ?? null,
                    options: periods,
                    allowEmpty: false,
                },
                ...(campuses.length > 0
                    ? [
                          {
                              name: 'campus',
                              label: 'Sede',
                              value: filters.campus,
                              options: campuses,
                          },
                      ]
                    : []),
                ...(programs.length > 0
                    ? [
                          {
                              name: 'program',
                              label: 'Programa',
                              value: filters.program,
                              options: programs,
                          },
                      ]
                    : []),
            ]}
        />
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Panel de control',
            href: dashboard(),
        },
    ],
};
