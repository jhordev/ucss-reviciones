import { Form } from '@inertiajs/react';
import { History, ListChecks } from 'lucide-react';
import ObservationController from '@/actions/App/Http/Controllers/Reviews/ObservationController';
import Textarea from '@/components/admin/textarea';
import InputError from '@/components/input-error';
import { ObservationStatusBadge } from '@/components/reviews/review-badges';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import type { Option, ObservationToVerify } from '@/types';

/**
 * Observations raised in earlier stages that the reviewer verifies in this review.
 */
export default function ObservationsToVerifyPanel({
    reviewId,
    observations,
    statuses,
    editable,
}: {
    reviewId: number;
    observations: ObservationToVerify[];
    statuses: Option[];
    editable: boolean;
}) {
    if (observations.length === 0) {
        return null;
    }

    return (
        <section className="grid gap-3 rounded-xl border border-amber-300 bg-amber-50/40 p-4 dark:border-amber-500/40 dark:bg-amber-500/5">
            <div className="space-y-1">
                <h2 className="flex items-center gap-2 font-semibold">
                    <ListChecks className="size-4" />
                    Seguimiento de observaciones anteriores
                </h2>
                <p className="text-sm text-muted-foreground">
                    Verifica en Moodle si el docente subsanó cada observación de
                    las etapas anteriores. Es obligatorio para cerrar la
                    revisión.
                </p>
            </div>
            <ul className="grid gap-3">
                {observations.map((observation) => {
                    const current = observation.history.find(
                        (entry) => entry.is_current_review,
                    );

                    return (
                        <li
                            key={observation.id}
                            className="grid gap-3 rounded-lg border bg-background p-3 text-sm"
                        >
                            <div className="grid gap-1">
                                <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                    <ObservationStatusBadge
                                        status={observation.status}
                                        label={observation.status_label}
                                    />
                                    <span>Etapa {observation.stage}</span>
                                    {observation.criterion && (
                                        <span>
                                            {observation.criterion.code} ·{' '}
                                            {observation.criterion.name}
                                        </span>
                                    )}
                                    {observation.week_number && (
                                        <span>
                                            Semana {observation.week_number}
                                        </span>
                                    )}
                                </div>
                                <p className="font-medium">
                                    {observation.description}
                                </p>
                            </div>

                            {observation.history.length > 0 && (
                                <ol className="grid gap-1 border-l-2 pl-3 text-xs text-muted-foreground">
                                    {observation.history.map((entry) => (
                                        <li key={entry.id}>
                                            <History className="mr-1 inline size-3" />
                                            Etapa {entry.stage ?? '—'}:{' '}
                                            {entry.previous_status_label} →{' '}
                                            <strong className="text-foreground">
                                                {entry.new_status_label}
                                            </strong>
                                            {entry.comment &&
                                                ` — ${entry.comment}`}{' '}
                                            ({entry.verified_by ?? '—'},{' '}
                                            {formatDateTime(entry.created_at)})
                                        </li>
                                    ))}
                                </ol>
                            )}

                            {editable && (
                                <Form
                                    {...ObservationController.followUp.form([
                                        reviewId,
                                        observation.id,
                                    ])}
                                    options={{ preserveScroll: true }}
                                    className="grid gap-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <fieldset
                                                className="flex flex-wrap gap-2"
                                                aria-label="Resultado de la verificación"
                                            >
                                                {statuses.map((status) => (
                                                    <label
                                                        key={status.value}
                                                        className="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-1.5 text-xs has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:checked]:font-medium"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="new_status"
                                                            value={status.value}
                                                            defaultChecked={
                                                                current?.new_status ===
                                                                status.value
                                                            }
                                                            className="size-3.5 accent-primary"
                                                        />
                                                        {status.label}
                                                    </label>
                                                ))}
                                            </fieldset>
                                            <InputError
                                                message={errors.new_status}
                                            />
                                            <Textarea
                                                name="comment"
                                                rows={2}
                                                defaultValue={
                                                    current?.comment ?? ''
                                                }
                                                placeholder="Qué encontraste: lo que se corrigió o lo que aún falta"
                                                aria-label="Comentario del seguimiento"
                                            />
                                            <InputError
                                                message={errors.comment}
                                            />
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-xs text-muted-foreground">
                                                    {current
                                                        ? 'Ya verificada en esta revisión; puedes corregirla.'
                                                        : 'Pendiente de verificar en esta revisión.'}
                                                </span>
                                                <Button
                                                    type="submit"
                                                    size="sm"
                                                    variant={
                                                        current
                                                            ? 'outline'
                                                            : 'default'
                                                    }
                                                    disabled={processing}
                                                >
                                                    {processing
                                                        ? 'Guardando...'
                                                        : 'Registrar seguimiento'}
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            )}
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
