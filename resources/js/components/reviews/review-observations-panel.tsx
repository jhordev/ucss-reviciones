import { Form } from '@inertiajs/react';
import { MessageSquareWarning, Pencil, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import ObservationController from '@/actions/App/Http/Controllers/Reviews/ObservationController';
import DeleteButton from '@/components/admin/delete-button';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import Textarea from '@/components/admin/textarea';
import { ObservationStatusBadge } from '@/components/reviews/review-badges';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import type { ObservationData } from '@/types';

type CriterionOption = { value: number; label: string };

/**
 * Non-compliances raised in this review. They are verified in the next stages.
 */
export default function ReviewObservationsPanel({
    reviewId,
    observations,
    criterionOptions,
    totalWeeks,
    editable,
}: {
    reviewId: number;
    observations: ObservationData[];
    criterionOptions: CriterionOption[];
    totalWeeks: number;
    editable: boolean;
}) {
    return (
        <section className="grid gap-3 rounded-xl border p-4">
            <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div className="space-y-1">
                    <h2 className="flex items-center gap-2 font-semibold">
                        <MessageSquareWarning className="size-4" />
                        Observaciones de esta revisión
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Registra cada incumplimiento concreto. En la siguiente
                        etapa se verificará si el docente lo subsanó.
                    </p>
                </div>
                {editable && (
                    <ObservationDialog
                        reviewId={reviewId}
                        criterionOptions={criterionOptions}
                        totalWeeks={totalWeeks}
                        trigger={
                            <Button size="sm">
                                <Plus /> Nueva observación
                            </Button>
                        }
                    />
                )}
            </div>

            {observations.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Sin observaciones registradas.
                </p>
            ) : (
                <ul className="grid gap-2">
                    {observations.map((observation) => (
                        <li
                            key={observation.id}
                            className="flex items-start justify-between gap-3 rounded-lg border p-3 text-sm"
                        >
                            <div className="grid gap-1">
                                <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                    <ObservationStatusBadge
                                        status={observation.status}
                                        label={observation.status_label}
                                    />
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
                                <p>{observation.description}</p>
                            </div>
                            {observation.can_edit && (
                                <div className="flex shrink-0">
                                    <ObservationDialog
                                        reviewId={reviewId}
                                        observation={observation}
                                        criterionOptions={criterionOptions}
                                        totalWeeks={totalWeeks}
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
                                        action={ObservationController.destroy([
                                            reviewId,
                                            observation.id,
                                        ])}
                                        title="¿Eliminar esta observación?"
                                    />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function ObservationDialog({
    reviewId,
    observation,
    criterionOptions,
    totalWeeks,
    trigger,
}: {
    reviewId: number;
    observation?: ObservationData;
    criterionOptions: CriterionOption[];
    totalWeeks: number;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>
                    {observation ? 'Editar observación' : 'Nueva observación'}
                </DialogTitle>
                <DialogDescription>
                    Describe qué falta o qué debe corregir el docente, de forma
                    que se pueda verificar en la siguiente revisión.
                </DialogDescription>
                <Form
                    {...(observation
                        ? ObservationController.update.form([
                              reviewId,
                              observation.id,
                          ])
                        : ObservationController.store.form(reviewId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess={!observation}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[1fr_7rem]">
                                <FormField
                                    id="observation_criterion"
                                    label="Criterio"
                                    error={errors.criterion_id}
                                >
                                    <NativeSelect
                                        id="observation_criterion"
                                        name="criterion_id"
                                        defaultValue={
                                            observation?.criterion_id ?? ''
                                        }
                                    >
                                        <option value="">General</option>
                                        {criterionOptions.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <FormField
                                    id="observation_week"
                                    label="Semana"
                                    error={errors.week_number}
                                >
                                    <Input
                                        id="observation_week"
                                        name="week_number"
                                        type="number"
                                        min={1}
                                        max={totalWeeks}
                                        defaultValue={
                                            observation?.week_number ?? ''
                                        }
                                    />
                                </FormField>
                            </div>
                            <FormField
                                id="observation_description"
                                label="Descripción"
                                error={errors.description}
                                required
                            >
                                <Textarea
                                    id="observation_description"
                                    name="description"
                                    defaultValue={observation?.description}
                                    rows={4}
                                    required
                                    placeholder="No se publicó la lectura complementaria de la semana 3."
                                />
                            </FormField>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Guardando...' : 'Guardar'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
