import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import ReviewStageCell from '@/components/reviews/review-stage-cell';
import { formatDate } from '@/lib/format';
import type { Paginated, ReviewCourseRow, ReviewStageSummary } from '@/types';

type SelectOption = { value: number; label: string };

export default function ReviewsIndex({
    periods,
    period,
    stages,
    courses,
    campuses,
    filters,
}: {
    periods: SelectOption[];
    period: { id: number; code: string; name: string } | null;
    stages: ReviewStageSummary[];
    courses: Paginated<ReviewCourseRow>;
    campuses: SelectOption[];
    filters: { search: string; campus: number | null };
}) {
    const [opening, setOpening] = useState<string | null>(null);
    const isAdmin = usePage().props.auth.can.manageAcademic;

    const open = (courseId: number, stageId: number) =>
        router.visit(ReviewController.store([courseId, stageId]), {
            onStart: () => setOpening(`${courseId}-${stageId}`),
            onFinish: () => setOpening(null),
        });

    return (
        <>
            <Head title="Revisiones" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Revisiones de aulas digitales"
                    description={
                        period
                            ? `${period.name}. Abre la revisión de cada etapa, califica los criterios y ciérrala al terminar.`
                            : 'No hay semestres registrados.'
                    }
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
                            name: 'campus',
                            label: 'Sede',
                            value: filters.campus,
                            options: campuses,
                        },
                    ]}
                />

                {period && stages.length === 0 && (
                    <p className="rounded-xl border border-dashed px-4 py-6 text-center text-sm text-muted-foreground">
                        El semestre {period.code} todavía no tiene etapas de
                        revisión. El administrador debe configurarlas en
                        Semestres → Etapas.
                    </p>
                )}

                <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Aula</th>
                                <th className="px-4 py-3 font-medium">
                                    Docente
                                </th>
                                {stages.map((stage) => (
                                    <th
                                        key={stage.id}
                                        className="px-4 py-3 text-center font-medium whitespace-nowrap"
                                    >
                                        Etapa {stage.number}
                                        <span className="block font-normal normal-case">
                                            sem. {stage.start_week}–
                                            {stage.end_week} ·{' '}
                                            {formatDate(stage.opens_on)} al{' '}
                                            {formatDate(stage.closes_on)}
                                        </span>
                                        <span
                                            className={`mt-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-medium normal-case ${
                                                stage.is_open
                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                    : 'bg-muted text-muted-foreground'
                                            }`}
                                        >
                                            {stage.is_open
                                                ? 'Abierta'
                                                : stage.has_closed
                                                  ? 'Cerrada'
                                                  : 'Próxima'}
                                        </span>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {courses.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={stages.length + 2}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No tienes aulas asignadas en este
                                        semestre.
                                    </td>
                                </tr>
                            ) : (
                                courses.data.map((course) => (
                                    <tr
                                        key={course.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="grid gap-0.5">
                                                <span className="font-medium">
                                                    {course.subject.name}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    Sección {course.section} ·
                                                    Ciclo {course.subject.cycle}{' '}
                                                    · {course.campus}
                                                    {course.reviewer &&
                                                        ` · Revisores: ${course.reviewer}`}
                                                </span>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {course.teacher ?? '—'}
                                        </td>
                                        {stages.map((stage) => {
                                            const review =
                                                course.reviews[stage.id];
                                            const key = `${course.id}-${stage.id}`;

                                            return (
                                                <td
                                                    key={stage.id}
                                                    className="px-4 py-3 text-center"
                                                >
                                                    <ReviewStageCell
                                                        review={review}
                                                        stage={stage}
                                                        canReview={
                                                            course.can_review
                                                        }
                                                        isAdmin={isAdmin}
                                                        starting={
                                                            opening === key
                                                        }
                                                        onStart={() =>
                                                            open(
                                                                course.id,
                                                                stage.id,
                                                            )
                                                        }
                                                    />
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                <Pagination paginator={courses} />
            </div>
        </>
    );
}

ReviewsIndex.layout = {
    breadcrumbs: [{ title: 'Revisiones', href: ReviewController.index() }],
};
