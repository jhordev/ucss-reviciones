import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import ReviewStageController from '@/actions/App/Http/Controllers/Admin/ReviewStageController';
import FormField from '@/components/admin/form-field';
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
import type { ReviewStage } from '@/types';

export default function ReviewStageDialog({
    period,
    stage,
    nextNumber,
    trigger,
}: {
    period: {
        id: number;
        total_weeks: number;
        starts_on: string;
        ends_on: string;
    };
    stage?: ReviewStage;
    nextNumber: number;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>
                    {stage ? `Editar etapa ${stage.number}` : 'Nueva etapa'}
                </DialogTitle>
                <DialogDescription>
                    Rango de semanas que revisa la etapa (1 a{' '}
                    {period.total_weeks}). Las fechas indican cuándo los
                    revisores pueden registrar sus revisiones.
                </DialogDescription>
                <Form
                    {...(stage
                        ? ReviewStageController.update.form(stage.id)
                        : ReviewStageController.store.form(period.id))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[6rem_1fr]">
                                <FormField
                                    id="stage_number"
                                    label="N.°"
                                    error={errors.number}
                                    required
                                >
                                    <Input
                                        id="stage_number"
                                        name="number"
                                        type="number"
                                        min={1}
                                        defaultValue={
                                            stage?.number ?? nextNumber
                                        }
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="stage_name"
                                    label="Nombre"
                                    error={errors.name}
                                    required
                                >
                                    <Input
                                        id="stage_name"
                                        name="name"
                                        defaultValue={stage?.name}
                                        required
                                        placeholder="Primera revisión"
                                    />
                                </FormField>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField
                                    id="stage_start"
                                    label="Semana de inicio"
                                    error={errors.start_week}
                                    required
                                >
                                    <Input
                                        id="stage_start"
                                        name="start_week"
                                        type="number"
                                        min={1}
                                        max={period.total_weeks}
                                        defaultValue={stage?.start_week}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="stage_end"
                                    label="Semana de fin"
                                    error={errors.end_week}
                                    required
                                >
                                    <Input
                                        id="stage_end"
                                        name="end_week"
                                        type="number"
                                        min={1}
                                        max={period.total_weeks}
                                        defaultValue={stage?.end_week}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="stage_opens"
                                    label="Fecha de apertura"
                                    error={errors.opens_on}
                                    required
                                >
                                    <Input
                                        id="stage_opens"
                                        name="opens_on"
                                        type="date"
                                        min={period.starts_on}
                                        max={period.ends_on}
                                        defaultValue={stage?.opens_on ?? ''}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="stage_closes"
                                    label="Fecha de cierre"
                                    error={errors.closes_on}
                                    required
                                >
                                    <Input
                                        id="stage_closes"
                                        name="closes_on"
                                        type="date"
                                        min={period.starts_on}
                                        max={period.ends_on}
                                        defaultValue={stage?.closes_on ?? ''}
                                        required
                                    />
                                </FormField>
                            </div>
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
