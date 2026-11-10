import { Form, Head, Link, router } from '@inertiajs/react';
import { CalendarDays, Pencil, Plus, Wand2 } from 'lucide-react';
import { useState } from 'react';
import AcademicPeriodController from '@/actions/App/Http/Controllers/Admin/AcademicPeriodController';
import CriterionController from '@/actions/App/Http/Controllers/Admin/CriterionController';
import ReviewStageController from '@/actions/App/Http/Controllers/Admin/ReviewStageController';
import DeleteButton from '@/components/admin/delete-button';
import PageHeader from '@/components/admin/page-header';
import ReviewStageDialog from '@/components/review-stages/review-stage-dialog';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { CriterionCategory, ReviewStage } from '@/types';

type PeriodSummary = {
    id: number;
    code: string;
    name: string;
    total_weeks: number;
    courses_count: number;
    starts_on: string;
    ends_on: string;
};

type StageCriterion = {
    id: number;
    criterion_category_id: number;
    code: string;
    name: string;
    is_active: boolean;
};

export default function ReviewStagesIndex({
    period,
    stages,
    categories,
    criteria,
}: {
    period: PeriodSummary;
    stages: ReviewStage[];
    categories: Pick<CriterionCategory, 'id' | 'code' | 'name'>[];
    criteria: StageCriterion[];
}) {
    const nextNumber = Math.max(0, ...stages.map((stage) => stage.number)) + 1;
    const [generating, setGenerating] = useState(false);
    const [generatingStage, setGeneratingStage] = useState<number | null>(null);

    const generateReviews = (stageId: number) =>
        router.visit(ReviewStageController.generateReviews(stageId), {
            preserveScroll: true,
            onStart: () => setGeneratingStage(stageId),
            onFinish: () => setGeneratingStage(null),
        });

    const generate = () =>
        router.visit(ReviewStageController.generate(period.id), {
            preserveScroll: true,
            onStart: () => setGenerating(true),
            onFinish: () => setGenerating(false),
        });

    const groups = categories
        .map((category) => ({
            category,
            items: criteria.filter(
                (criterion) => criterion.criterion_category_id === category.id,
            ),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <>
            <Head title={`Etapas ${period.code}`} />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title={`Etapas de revisión · ${period.code}`}
                    description={`${period.name}: ${formatDate(period.starts_on)} al ${formatDate(period.ends_on)}, ${period.total_weeks} semanas.`}
                    actions={
                        <ReviewStageDialog
                            period={period}
                            nextNumber={nextNumber}
                            trigger={
                                <Button>
                                    <Plus /> Nueva etapa
                                </Button>
                            }
                        />
                    }
                />

                {stages.length === 0 ? (
                    <div className="grid place-items-center gap-3 rounded-xl border border-dashed px-4 py-10 text-center">
                        <CalendarDays className="size-8 text-muted-foreground" />
                        <div className="grid gap-1">
                            <p className="font-medium">
                                Este semestre aún no tiene etapas
                            </p>
                            <p className="max-w-md text-sm text-muted-foreground">
                                Puedes generar la plantilla institucional (tres
                                revisiones que dividen las semanas del semestre)
                                y luego ajustarla.
                            </p>
                        </div>
                        <Button onClick={generate} disabled={generating}>
                            <Wand2 />
                            {generating
                                ? 'Generando...'
                                : 'Generar etapas sugeridas'}
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {stages.map((stage) => (
                            <div
                                key={stage.id}
                                className="flex flex-col gap-3 rounded-xl border p-4"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div className="grid gap-0.5">
                                        <span className="text-xs font-medium text-muted-foreground uppercase">
                                            Etapa {stage.number}
                                        </span>
                                        <span className="font-semibold">
                                            {stage.name}
                                        </span>
                                    </div>
                                    <div className="flex">
                                        <ReviewStageDialog
                                            period={period}
                                            stage={stage}
                                            nextNumber={nextNumber}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Editar"
                                                >
                                                    <Pencil className="size-4" />
                                                </Button>
                                            }
                                        />
                                        <DeleteButton
                                            action={ReviewStageController.destroy(
                                                stage.id,
                                            )}
                                            title={`¿Eliminar la etapa ${stage.number}?`}
                                        />
                                    </div>
                                </div>
                                <div className="flex flex-wrap gap-2 text-sm">
                                    <Badge
                                        variant="secondary"
                                        className={
                                            stage.is_open
                                                ? 'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                : undefined
                                        }
                                    >
                                        {stage.is_open
                                            ? 'Abierta'
                                            : stage.has_closed
                                              ? 'Cerrada'
                                              : 'Próxima'}
                                    </Badge>
                                    <Badge variant="secondary">
                                        Semanas {stage.start_week} a{' '}
                                        {stage.end_week}
                                    </Badge>
                                    <Badge variant="outline">
                                        {stage.criterion_ids.length} criterios
                                    </Badge>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {stage.opens_on
                                        ? `Se habilita a los revisores del ${formatDate(stage.opens_on)} al ${formatDate(stage.closes_on)}.`
                                        : 'Sin fechas: edita la etapa y define su apertura y cierre.'}
                                </p>
                                <dl className="grid grid-cols-3 gap-2 text-center text-xs">
                                    <StageCount
                                        label={
                                            stage.has_closed
                                                ? 'Vencidas'
                                                : 'Pendientes'
                                        }
                                        value={stage.pending_reviews_count}
                                        alert={stage.has_closed}
                                    />
                                    <StageCount
                                        label="En proceso"
                                        value={stage.in_progress_reviews_count}
                                    />
                                    <StageCount
                                        label="Finalizadas"
                                        value={stage.completed_reviews_count}
                                    />
                                </dl>
                                {stage.reviews_count < period.courses_count && (
                                    <div className="grid gap-2 rounded-md border border-dashed p-2 text-xs">
                                        <span className="text-muted-foreground">
                                            {period.courses_count -
                                                stage.reviews_count}{' '}
                                            de {period.courses_count} aulas aún
                                            no tienen revisión en esta etapa.
                                            {!stage.is_open &&
                                                !stage.has_closed &&
                                                ` Se generarán automáticamente el ${formatDate(stage.opens_on)}.`}
                                        </span>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            disabled={
                                                generatingStage === stage.id
                                            }
                                            onClick={() =>
                                                generateReviews(stage.id)
                                            }
                                        >
                                            <Wand2 />
                                            {generatingStage === stage.id
                                                ? 'Generando...'
                                                : 'Generar revisiones ahora'}
                                        </Button>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                )}

                {stages.length > 0 && (
                    <section className="grid gap-3">
                        <div className="space-y-1">
                            <h2 className="font-semibold">
                                Criterios que se evalúan en cada etapa
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Marca qué preguntas debe calificar el revisor en
                                cada etapa. Por ejemplo, los recursos R1 a R4
                                solo en la primera y la retroalimentación desde
                                la segunda.
                            </p>
                        </div>
                        {criteria.length === 0 ? (
                            <p className="rounded-xl border px-4 py-6 text-center text-sm text-muted-foreground">
                                No hay criterios activos.{' '}
                                <Link
                                    href={CriterionController.create()}
                                    className="underline"
                                >
                                    Registra un criterio
                                </Link>
                                .
                            </p>
                        ) : (
                            <Form
                                {...ReviewStageController.updateCriteria.form(
                                    period.id,
                                )}
                                options={{ preserveScroll: true }}
                                className="grid gap-3"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                                            <table className="w-full text-sm">
                                                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                                    <tr>
                                                        <th className="px-4 py-3 font-medium">
                                                            Criterio
                                                        </th>
                                                        {stages.map((stage) => (
                                                            <th
                                                                key={stage.id}
                                                                className="px-4 py-3 text-center font-medium whitespace-nowrap"
                                                            >
                                                                Etapa{' '}
                                                                {stage.number}
                                                                <span className="block font-normal normal-case">
                                                                    sem.{' '}
                                                                    {
                                                                        stage.start_week
                                                                    }
                                                                    –
                                                                    {
                                                                        stage.end_week
                                                                    }
                                                                </span>
                                                            </th>
                                                        ))}
                                                    </tr>
                                                </thead>
                                                {groups.map(
                                                    ({ category, items }) => (
                                                        <tbody
                                                            key={category.id}
                                                            className="divide-y border-t"
                                                        >
                                                            <tr className="bg-muted/20">
                                                                <td
                                                                    colSpan={
                                                                        stages.length +
                                                                        1
                                                                    }
                                                                    className="px-4 py-2 text-xs font-semibold"
                                                                >
                                                                    {
                                                                        category.code
                                                                    }{' '}
                                                                    {
                                                                        category.name
                                                                    }
                                                                </td>
                                                            </tr>
                                                            {items.map(
                                                                (criterion) => (
                                                                    <tr
                                                                        key={
                                                                            criterion.id
                                                                        }
                                                                        className="hover:bg-muted/30"
                                                                    >
                                                                        <td className="px-4 py-2">
                                                                            <span className="mr-2 font-mono text-xs text-muted-foreground">
                                                                                {
                                                                                    criterion.code
                                                                                }
                                                                            </span>
                                                                            {
                                                                                criterion.name
                                                                            }
                                                                            {!criterion.is_active && (
                                                                                <Badge
                                                                                    variant="secondary"
                                                                                    className="ml-2"
                                                                                >
                                                                                    Inactivo
                                                                                </Badge>
                                                                            )}
                                                                        </td>
                                                                        {stages.map(
                                                                            (
                                                                                stage,
                                                                            ) => (
                                                                                <td
                                                                                    key={
                                                                                        stage.id
                                                                                    }
                                                                                    className="px-4 py-2 text-center"
                                                                                >
                                                                                    <input
                                                                                        type="checkbox"
                                                                                        name={`stages[${stage.id}][]`}
                                                                                        value={
                                                                                            criterion.id
                                                                                        }
                                                                                        defaultChecked={stage.criterion_ids.includes(
                                                                                            criterion.id,
                                                                                        )}
                                                                                        aria-label={`${criterion.code} en la etapa ${stage.number}`}
                                                                                        className="size-4 accent-primary"
                                                                                    />
                                                                                </td>
                                                                            ),
                                                                        )}
                                                                    </tr>
                                                                ),
                                                            )}
                                                        </tbody>
                                                    ),
                                                )}
                                            </table>
                                        </div>
                                        <InputError message={errors.stages} />
                                        <div className="flex justify-end">
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {processing
                                                    ? 'Guardando...'
                                                    : 'Guardar criterios por etapa'}
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        )}
                    </section>
                )}
            </div>
        </>
    );
}

function StageCount({
    label,
    value,
    alert = false,
}: {
    label: string;
    value: number;
    alert?: boolean;
}) {
    return (
        <div className="rounded-md bg-muted/50 p-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd
                className={
                    alert && value > 0
                        ? 'text-base font-semibold text-red-700 dark:text-red-400'
                        : 'text-base font-semibold'
                }
            >
                {value}
            </dd>
        </div>
    );
}

ReviewStagesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Semestres académicos',
            href: AcademicPeriodController.index(),
        },
        { title: 'Etapas de revisión', href: AcademicPeriodController.index() },
    ],
};
