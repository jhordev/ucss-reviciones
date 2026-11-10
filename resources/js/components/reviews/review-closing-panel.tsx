import { Form } from '@inertiajs/react';
import { Lock, LockOpen } from 'lucide-react';
import { useState } from 'react';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import Textarea from '@/components/admin/textarea';
import InputError from '@/components/input-error';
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
import { formatDateTime } from '@/lib/format';
import type { ReviewDetail } from '@/types';

/**
 * Close an open review, or let an administrator reopen a closed one.
 */
export default function ReviewClosingPanel({
    review,
    issues,
    canUpdate,
    canReopen,
}: {
    review: ReviewDetail;
    issues: string[];
    canUpdate: boolean;
    canReopen: boolean;
}) {
    if (review.status === 'completed') {
        return (
            <div className="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-500/30 dark:bg-emerald-500/5">
                <p className="flex items-center gap-2 text-sm">
                    <Lock className="size-4" />
                    Revisión cerrada el {formatDateTime(review.completed_at)}.
                    Ya no se puede modificar.
                </p>
                {canReopen && <ReopenDialog reviewId={review.id} />}
            </div>
        );
    }

    if (!canUpdate) {
        return null;
    }

    return (
        <div className="grid gap-3 rounded-xl border p-4">
            <div className="space-y-1">
                <h2 className="font-semibold">Cerrar la revisión</h2>
                <p className="text-sm text-muted-foreground">
                    Al cerrarla se guarda el porcentaje de cumplimiento y la
                    revisión queda inmutable.
                </p>
            </div>
            {issues.length > 0 && (
                <ul className="list-disc space-y-1 pl-5 text-sm text-amber-800 dark:text-amber-300">
                    {issues.map((issue) => (
                        <li key={issue}>{issue}</li>
                    ))}
                </ul>
            )}
            <CloseDialog reviewId={review.id} disabled={issues.length > 0} />
        </div>
    );
}

function CloseDialog({
    reviewId,
    disabled,
}: {
    reviewId: number;
    disabled: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button className="justify-self-end" disabled={disabled}>
                    <Lock /> Cerrar revisión
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>¿Cerrar la revisión?</DialogTitle>
                <DialogDescription>
                    Después de cerrarla no podrás cambiar calificaciones,
                    comentarios ni evidencias. Solo un administrador puede
                    reabrirla.
                </DialogDescription>
                <Form
                    {...ReviewController.complete.form(reviewId)}
                    options={{ preserveScroll: true }}
                    onFinish={() => setOpen(false)}
                >
                    {({ errors, processing }) => (
                        <>
                            <InputError message={errors.complete} />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing
                                        ? 'Cerrando...'
                                        : 'Sí, cerrar revisión'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ReopenDialog({ reviewId }: { reviewId: number }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    <LockOpen /> Reabrir
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Reabrir la revisión</DialogTitle>
                <DialogDescription>
                    El motivo queda registrado en la auditoría.
                </DialogDescription>
                <Form
                    {...ReviewController.reopen.form(reviewId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-3"
                >
                    {({ errors, processing }) => (
                        <>
                            <Textarea
                                name="reason"
                                rows={3}
                                required
                                minLength={10}
                                placeholder="Motivo de la reapertura"
                                aria-label="Motivo"
                            />
                            <InputError message={errors.reason} />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Reabrir
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
