import { Form } from '@inertiajs/react';
import { CheckCircle2, CircleDashed } from 'lucide-react';
import ReviewItemController from '@/actions/App/Http/Controllers/Reviews/ReviewItemController';
import Textarea from '@/components/admin/textarea';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ReviewItemData } from '@/types';

/**
 * One criterion of the review: the question, its scale and the reviewer rating.
 */
export default function ReviewItemCard({
    reviewId,
    item,
    editable,
}: {
    reviewId: number;
    item: ReviewItemData;
    editable: boolean;
}) {
    const rated = item.final_value !== null;
    const automaticLabel = item.scale_snapshot.find(
        (option) => Number(option.value) === Number(item.automatic_value),
    )?.label;
    const selectedLabel = item.scale_snapshot.find(
        (option) => Number(option.value) === Number(item.final_value),
    )?.label;

    return (
        <article
            className={cn(
                'grid gap-4 rounded-xl border border-l-4 bg-card p-4 shadow-sm transition-colors',
                rated
                    ? 'border-emerald-200 border-l-emerald-500 dark:border-emerald-500/30'
                    : 'border-l-primary/60',
            )}
        >
            <header className="flex items-start justify-between gap-3">
                <div className="grid gap-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="rounded-md bg-primary/10 px-1.5 py-0.5 font-mono text-xs font-medium text-primary">
                            {item.criterion_code}
                        </span>
                        <h3 className="font-semibold">{item.criterion_name}</h3>
                        {!item.is_required && (
                            <Badge variant="outline" className="font-normal">
                                Opcional
                            </Badge>
                        )}
                        {item.weight !== 1 && (
                            <Badge variant="outline" className="font-normal">
                                Peso {item.weight}
                            </Badge>
                        )}
                    </div>
                    <p className="text-sm">{item.criterion_description}</p>
                    {(item.compliance_conditions || item.required_evidence) && (
                        <div className="mt-1 grid gap-1 rounded-lg border border-dashed border-primary/20 bg-primary/[0.03] px-3 py-2 text-xs text-muted-foreground">
                            {item.compliance_conditions && (
                                <span>
                                    <strong className="text-foreground">
                                        Cumple si:
                                    </strong>{' '}
                                    {item.compliance_conditions}
                                </span>
                            )}
                            {item.required_evidence && (
                                <span>
                                    <strong className="text-foreground">
                                        Evidencia:
                                    </strong>{' '}
                                    {item.required_evidence}
                                </span>
                            )}
                        </div>
                    )}
                </div>
                {rated ? (
                    <span className="flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <CheckCircle2 className="size-3.5" />
                        Calificado
                    </span>
                ) : (
                    <span className="flex shrink-0 items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                        <CircleDashed className="size-3.5" />
                        Sin calificar
                    </span>
                )}
            </header>

            {item.automatic_details && (
                <div className="grid gap-1 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-900 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-200">
                    <span className="font-medium">
                        Moodle:{' '}
                        {item.automatic_value !== null
                            ? `resultado preliminar ${automaticLabel ?? ''} (${item.automatic_value} de ${item.max_value}).`
                            : 'sin resultado todavía.'}{' '}
                        {item.automatic_details.note}
                    </span>
                    {item.automatic_details.items.length > 0 && (
                        <details>
                            <summary className="cursor-pointer">
                                Ver lo encontrado (
                                {item.automatic_details.items.length})
                            </summary>
                            <ul className="mt-1 list-disc pl-4">
                                {item.automatic_details.items.map((found) => (
                                    <li key={found}>{found}</li>
                                ))}
                            </ul>
                        </details>
                    )}
                    {item.automatic_value !== null && editable && (
                        <span>
                            {item.final_value === null
                                ? 'La sugerencia ya está marcada: revisa el aula y guarda para confirmarla.'
                                : 'Si eliges un valor distinto, escribe la justificación.'}
                        </span>
                    )}
                </div>
            )}

            {editable ? (
                <Form
                    {...ReviewItemController.update.form([reviewId, item.id])}
                    options={{ preserveScroll: true }}
                    className="grid gap-3"
                >
                    {({ errors, processing, isDirty }) => (
                        <>
                            <fieldset
                                className="flex flex-wrap gap-2"
                                aria-label={`Calificación de ${item.criterion_code}`}
                            >
                                {item.scale_snapshot.map((option) => (
                                    <label
                                        key={option.value}
                                        className="flex cursor-pointer items-center gap-2 rounded-lg border bg-background px-3 py-2 text-sm transition-colors hover:border-primary/40 hover:bg-primary/5 has-[:checked]:border-primary has-[:checked]:bg-primary/10 has-[:checked]:font-medium has-[:checked]:text-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring/50"
                                    >
                                        <input
                                            type="radio"
                                            name="value"
                                            value={option.value}
                                            defaultChecked={
                                                Number(option.value) ===
                                                Number(
                                                    item.final_value ??
                                                        item.automatic_value,
                                                )
                                            }
                                            className="size-4 accent-primary"
                                        />
                                        {option.label}
                                        <span className="text-xs text-muted-foreground">
                                            ({option.value})
                                        </span>
                                    </label>
                                ))}
                            </fieldset>
                            <InputError message={errors.value} />
                            <div className="grid gap-3 md:grid-cols-2">
                                <div className="grid gap-1">
                                    <Textarea
                                        name="comment"
                                        defaultValue={item.comment ?? ''}
                                        rows={2}
                                        placeholder="Comentario: qué encontraste en el aula (opcional)"
                                        aria-label="Comentario"
                                    />
                                    <InputError message={errors.comment} />
                                </div>
                                {item.automatic_value !== null && (
                                    <div className="grid gap-1">
                                        <Textarea
                                            name="justification"
                                            defaultValue={
                                                item.justification ?? ''
                                            }
                                            rows={2}
                                            placeholder="Justificación si difiere del resultado automático"
                                            aria-label="Justificación"
                                        />
                                        <InputError
                                            message={errors.justification}
                                        />
                                    </div>
                                )}
                            </div>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="text-xs text-muted-foreground">
                                    {item.evaluated_at
                                        ? `Calificado por ${item.evaluated_by ?? '—'} el ${formatDateTime(item.evaluated_at)}`
                                        : 'Aún sin calificar'}
                                </span>
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant={
                                        rated && !isDirty
                                            ? 'outline'
                                            : 'default'
                                    }
                                    disabled={processing}
                                >
                                    {processing
                                        ? 'Guardando...'
                                        : rated
                                          ? 'Actualizar'
                                          : 'Guardar calificación'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            ) : (
                <div className="grid gap-2 text-sm">
                    <p>
                        <strong>Calificación:</strong>{' '}
                        {rated
                            ? `${selectedLabel ?? ''} (${item.final_value} de ${item.max_value})`
                            : 'Sin calificar'}
                    </p>
                    {item.comment && (
                        <p className="text-muted-foreground">
                            <strong className="text-foreground">
                                Comentario:
                            </strong>{' '}
                            {item.comment}
                        </p>
                    )}
                    {item.justification && (
                        <p className="text-muted-foreground">
                            <strong className="text-foreground">
                                Justificación:
                            </strong>{' '}
                            {item.justification}
                        </p>
                    )}
                </div>
            )}
        </article>
    );
}
