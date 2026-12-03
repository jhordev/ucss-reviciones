import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Award,
    CalendarRange,
    ClipboardCheck,
    ExternalLink,
    FileText,
    GraduationCap,
    Layers,
    ListChecks,
    School,
    TrendingUp,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import ReviewReportController from '@/actions/App/Http/Controllers/Reviews/ReviewReportController';
import PdfViewerDialog from '@/components/reports/pdf-viewer-dialog';
import {
    ComplianceValue,
    ReviewStatusBadge,
} from '@/components/reviews/review-badges';
import ObservationsToVerifyPanel from '@/components/reviews/observations-to-verify-panel';
import ReviewClosingPanel from '@/components/reviews/review-closing-panel';
import ReviewEvidencePanel from '@/components/reviews/review-evidence-panel';
import ReviewGeneralForm from '@/components/reviews/review-general-form';
import MoodleSyncPanel from '@/components/reviews/moodle-sync-panel';
import ReviewItemCard from '@/components/reviews/review-item-card';
import ReviewObservationsPanel from '@/components/reviews/review-observations-panel';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type {
    LearningUnit,
    ReviewCourseInfo,
    ReviewDetail,
    MoodleReviewInfo,
    ObservationData,
    ObservationToVerify,
    Option,
    ReviewEvidence,
    ReviewItemData,
    WeeklyContent,
} from '@/types';

type Props = {
    review: ReviewDetail;
    course: ReviewCourseInfo;
    stage: {
        id: number;
        number: number;
        name: string;
        start_week: number;
        end_week: number;
    };
    items: ReviewItemData[];
    learningUnits: Pick<
        LearningUnit,
        | 'id'
        | 'number'
        | 'name'
        | 'learning_outcome'
        | 'start_week'
        | 'end_week'
    >[];
    weeklyContents: Pick<
        WeeklyContent,
        | 'id'
        | 'week_number'
        | 'topic'
        | 'planned_activities'
        | 'expected_resources'
    >[];
    evidences: ReviewEvidence[];
    otherReviews: {
        id: number;
        stage: string;
        status_label: string;
        compliance_percentage: number | null;
    }[];
    observations: ObservationData[];
    observationsToVerify: ObservationToVerify[];
    criterionOptions: { value: number; label: string }[];
    followUpStatuses: Option[];
    moodle: MoodleReviewInfo;
    closingIssues: string[];
    can: { update: boolean; reopen: boolean };
    evidenceRules: {
        max_kilobytes: number;
        mimes: string[];
        total_weeks: number;
    };
};

export default function ReviewShow({
    review,
    course,
    stage,
    items,
    learningUnits,
    weeklyContents,
    evidences,
    otherReviews,
    observations,
    observationsToVerify,
    criterionOptions,
    followUpStatuses,
    moodle,
    closingIssues,
    can,
    evidenceRules,
}: Props) {
    const ratedCount = items.filter((item) => item.final_value !== null).length;
    const categories = [...new Set(items.map((item) => item.category_name))];

    return (
        <>
            <Head title={`Revisión ${course.subject.name}`} />
            <div className="flex flex-col gap-6 p-4">
                <section className="relative overflow-hidden rounded-2xl border bg-card shadow-sm">
                    <div className="absolute inset-x-0 top-0 h-1 bg-linear-to-r from-primary via-sky-500 to-primary/30" />
                    <div className="flex flex-col gap-5 p-5 pt-6 lg:flex-row lg:items-start lg:justify-between">
                        <div className="flex gap-4">
                            <div className="hidden size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary sm:flex">
                                <GraduationCap className="size-6" />
                            </div>
                            <div className="grid gap-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge className="border-transparent bg-primary text-primary-foreground">
                                        Etapa {stage.number} · {stage.name}
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        className="gap-1 border-primary/20 bg-primary/5 font-normal text-primary"
                                    >
                                        <CalendarRange className="size-3" />
                                        Semanas {stage.start_week} a{' '}
                                        {stage.end_week}
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        className="font-normal text-muted-foreground"
                                    >
                                        {course.period.name}
                                    </Badge>
                                </div>
                                <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                                    {course.subject.name}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        · Sección {course.section}
                                    </span>
                                </h1>
                                <p className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
                                    <span className="flex items-center gap-1.5">
                                        <UserRound className="size-4 text-primary/70" />
                                        {course.teacher?.full_name ??
                                            'Sin docente asignado'}
                                    </span>
                                    <span className="flex items-center gap-1.5">
                                        <School className="size-4 text-primary/70" />
                                        {course.program} · {course.campus}
                                    </span>
                                </p>
                            </div>
                        </div>
                        <div className="flex shrink-0 flex-wrap gap-2">
                            <PdfViewerDialog
                                title={`Informe para el docente · Etapa ${stage.number}`}
                                description={
                                    review.status === 'completed'
                                        ? undefined
                                        : 'La revisión sigue en proceso: el informe se muestra como borrador.'
                                }
                                previewUrl={
                                    ReviewReportController(review.id, {
                                        query: { inline: 1 },
                                    }).url
                                }
                                downloadUrl={
                                    ReviewReportController(review.id).url
                                }
                                trigger={
                                    <Button>
                                        <FileText />
                                        {review.status === 'completed'
                                            ? 'Informe para el docente'
                                            : 'Vista previa del informe'}
                                    </Button>
                                }
                            />
                            {course.moodle_url && (
                                <Button variant="outline" asChild>
                                    <a
                                        href={course.moodle_url}
                                        target="_blank"
                                        rel="noreferrer noopener"
                                    >
                                        <ExternalLink /> Abrir en Moodle
                                    </a>
                                </Button>
                            )}
                            <Button variant="ghost" asChild>
                                <Link href={ReviewController.index()}>
                                    <ArrowLeft /> Revisiones
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <Stat label="Estado" icon={ClipboardCheck}>
                        <ReviewStatusBadge status={review.status} />
                    </Stat>
                    <Stat
                        label="Cumplimiento"
                        icon={TrendingUp}
                        progress={review.compliance_percentage}
                        progressClassName={complianceBar(
                            review.compliance_percentage,
                        )}
                    >
                        <ComplianceValue
                            value={review.compliance_percentage}
                            className="text-2xl"
                        />
                    </Stat>
                    <Stat
                        label="Criterios calificados"
                        icon={ListChecks}
                        progress={
                            items.length > 0
                                ? (ratedCount / items.length) * 100
                                : null
                        }
                    >
                        <span className="text-2xl font-semibold tabular-nums">
                            {ratedCount}
                            <span className="text-base text-muted-foreground">
                                /{items.length}
                            </span>
                        </span>
                    </Stat>
                    <Stat label="Puntaje ponderado" icon={Award}>
                        <span className="text-2xl font-semibold tabular-nums">
                            {review.score ?? '—'}
                        </span>
                    </Stat>
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div className="grid content-start gap-6">
                        <ObservationsToVerifyPanel
                            reviewId={review.id}
                            observations={observationsToVerify}
                            statuses={followUpStatuses}
                            editable={can.update}
                        />

                        <ReviewGeneralForm
                            review={review}
                            learningUnits={learningUnits}
                            stage={stage}
                            editable={can.update}
                        />

                        {categories.map((category) => (
                            <CategorySection
                                key={category}
                                name={category}
                                items={items.filter(
                                    (item) => item.category_name === category,
                                )}
                                reviewId={review.id}
                                editable={can.update}
                            />
                        ))}

                        <ReviewObservationsPanel
                            reviewId={review.id}
                            observations={observations}
                            criterionOptions={criterionOptions}
                            totalWeeks={evidenceRules.total_weeks}
                            editable={can.update}
                        />

                        <ReviewClosingPanel
                            review={review}
                            issues={closingIssues}
                            canUpdate={can.update}
                            canReopen={can.reopen}
                        />
                    </div>

                    <aside className="grid content-start gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <School className="size-4" />
                                    Aula digital
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid divide-y divide-border/70 text-sm">
                                    <Info label="Programa">
                                        {course.program}
                                    </Info>
                                    <Info label="Sede">{course.campus}</Info>
                                    <Info label="Asignatura">
                                        {course.subject.code} ·{' '}
                                        {course.subject.name}
                                    </Info>
                                    <Info label="Ciclo / sección">
                                        {course.subject.cycle} /{' '}
                                        {course.section}
                                    </Info>
                                    <Info label="Docente">
                                        {course.teacher?.full_name ?? '—'}
                                    </Info>
                                    <Info label="Revisores de la sede">
                                        {course.reviewer ?? '—'}
                                    </Info>
                                </dl>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <CalendarRange className="size-4" />
                                    Lo que dice el sílabo
                                </CardTitle>
                                <CardDescription>
                                    Contenidos de las semanas {stage.start_week}{' '}
                                    a {stage.end_week} de esta etapa; la
                                    revisión abarca el aula hasta la semana{' '}
                                    {stage.end_week}. Compáralos con lo
                                    publicado en Moodle.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {weeklyContents.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        El aula no tiene contenidos semanales
                                        registrados para estas semanas.
                                    </p>
                                ) : (
                                    <ol className="grid gap-3 text-sm">
                                        {weeklyContents.map((content) => (
                                            <li
                                                key={content.id}
                                                className="flex gap-3"
                                            >
                                                <span
                                                    className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary tabular-nums"
                                                    aria-label={`Semana ${content.week_number}`}
                                                >
                                                    {content.week_number}
                                                </span>
                                                <span className="grid gap-0.5">
                                                    <span className="font-medium">
                                                        {content.topic}
                                                    </span>
                                                    {content.expected_resources && (
                                                        <span className="text-xs whitespace-pre-line text-muted-foreground">
                                                            {
                                                                content.expected_resources
                                                            }
                                                        </span>
                                                    )}
                                                </span>
                                            </li>
                                        ))}
                                    </ol>
                                )}
                            </CardContent>
                        </Card>

                        <MoodleSyncPanel
                            reviewId={review.id}
                            moodle={moodle}
                            editable={can.update}
                        />

                        <ReviewEvidencePanel
                            reviewId={review.id}
                            evidences={evidences}
                            editable={can.update}
                            rules={evidenceRules}
                        />

                        {otherReviews.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2">
                                        <Layers className="size-4" />
                                        Otras etapas
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <ul className="grid gap-1 text-sm">
                                        {otherReviews.map((other) => (
                                            <li key={other.id}>
                                                <Link
                                                    href={ReviewController.show(
                                                        other.id,
                                                    )}
                                                    className="flex items-center justify-between gap-2 rounded-lg border border-transparent px-3 py-2 transition-colors hover:border-primary/20 hover:bg-primary/5"
                                                >
                                                    <span>
                                                        {other.stage} ·{' '}
                                                        {other.status_label}
                                                    </span>
                                                    <ComplianceValue
                                                        value={
                                                            other.compliance_percentage
                                                        }
                                                    />
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </CardContent>
                            </Card>
                        )}
                    </aside>
                </div>
            </div>
        </>
    );
}

/**
 * Background color for a compliance bar: green ≥ 80, amber ≥ 60, red below.
 */
function complianceBar(value: number | null): string {
    if (value === null) {
        return 'bg-muted-foreground/30';
    }

    if (value >= 80) {
        return 'bg-emerald-500';
    }

    if (value >= 60) {
        return 'bg-amber-500';
    }

    return 'bg-red-500';
}

function CategorySection({
    name,
    items,
    reviewId,
    editable,
}: {
    name: string;
    items: ReviewItemData[];
    reviewId: number;
    editable: boolean;
}) {
    const ratedCount = items.filter((item) => item.final_value !== null).length;
    const isComplete = ratedCount === items.length;

    return (
        <section className="grid gap-3">
            <div className="flex items-center gap-3 border-b border-primary/15 pb-2">
                <span className="h-5 w-1 rounded-full bg-primary" />
                <h2 className="text-sm font-semibold tracking-wide text-primary uppercase">
                    {name}
                </h2>
                <span
                    className={cn(
                        'ml-auto shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium tabular-nums',
                        isComplete
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                            : 'bg-primary/10 text-primary',
                    )}
                >
                    {ratedCount}/{items.length} calificados
                </span>
            </div>
            {items.map((item) => (
                <ReviewItemCard
                    key={item.id}
                    reviewId={reviewId}
                    item={item}
                    editable={editable}
                />
            ))}
        </section>
    );
}

function Stat({
    label,
    icon: Icon,
    progress,
    progressClassName = 'bg-primary',
    children,
}: {
    label: string;
    icon: LucideIcon;
    progress?: number | null;
    progressClassName?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-3 rounded-xl border bg-card p-4 shadow-sm">
            <div className="flex items-center justify-between gap-2">
                <span className="text-xs font-medium text-muted-foreground">
                    {label}
                </span>
                <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <Icon className="size-4" />
                </span>
            </div>
            <div>{children}</div>
            {progress !== undefined && (
                <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                    <div
                        className={cn(
                            'h-full rounded-full transition-all',
                            progressClassName,
                        )}
                        style={{
                            width: `${Math.min(100, Math.max(0, Number(progress ?? 0)))}%`,
                        }}
                    />
                </div>
            )}
        </div>
    );
}

function Info({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid grid-cols-[8rem_1fr] gap-2 py-2 first:pt-0 last:pb-0">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium">{children}</dd>
        </div>
    );
}

ReviewShow.layout = {
    breadcrumbs: [
        { title: 'Revisiones', href: ReviewController.index() },
        { title: 'Ficha de revisión', href: ReviewController.index() },
    ],
};
