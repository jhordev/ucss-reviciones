import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import LearningUnitController from '@/actions/App/Http/Controllers/Admin/LearningUnitController';
import FormField from '@/components/admin/form-field';
import Textarea from '@/components/admin/textarea';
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
import type { LearningUnit } from '@/types';

export default function LearningUnitDialog({
    syllabusId,
    unit,
    totalWeeks,
    nextNumber,
    trigger,
}: {
    syllabusId: number;
    unit?: LearningUnit;
    totalWeeks: number;
    nextNumber: number;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>
                    {unit
                        ? `Editar unidad ${unit.number}`
                        : 'Nueva unidad didáctica'}
                </DialogTitle>
                <DialogDescription>
                    Indica el rango de semanas del semestre (1 a {totalWeeks})
                    que abarca la unidad.
                </DialogDescription>
                <Form
                    {...(unit
                        ? LearningUnitController.update.form(unit.id)
                        : LearningUnitController.store.form(syllabusId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[6rem_1fr]">
                                <FormField
                                    id="unit_number"
                                    label="N.°"
                                    error={errors.number}
                                    required
                                >
                                    <Input
                                        id="unit_number"
                                        name="number"
                                        type="number"
                                        min={1}
                                        defaultValue={
                                            unit?.number ?? nextNumber
                                        }
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="unit_name"
                                    label="Nombre de la unidad"
                                    error={errors.name}
                                    required
                                >
                                    <Input
                                        id="unit_name"
                                        name="name"
                                        defaultValue={unit?.name}
                                        required
                                        placeholder="Instrucciones selectivas: if y switch"
                                    />
                                </FormField>
                            </div>
                            <FormField
                                id="unit_outcome"
                                label="Resultado de aprendizaje u objetivo"
                                error={errors.learning_outcome}
                            >
                                <Textarea
                                    id="unit_outcome"
                                    name="learning_outcome"
                                    defaultValue={unit?.learning_outcome ?? ''}
                                    rows={3}
                                />
                            </FormField>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField
                                    id="unit_start"
                                    label="Semana de inicio"
                                    error={errors.start_week}
                                    required
                                >
                                    <Input
                                        id="unit_start"
                                        name="start_week"
                                        type="number"
                                        min={1}
                                        max={totalWeeks}
                                        defaultValue={unit?.start_week}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="unit_end"
                                    label="Semana de fin"
                                    error={errors.end_week}
                                    required
                                >
                                    <Input
                                        id="unit_end"
                                        name="end_week"
                                        type="number"
                                        min={1}
                                        max={totalWeeks}
                                        defaultValue={unit?.end_week}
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
