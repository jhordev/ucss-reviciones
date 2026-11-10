import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import WeeklyContentController from '@/actions/App/Http/Controllers/Admin/WeeklyContentController';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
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
import type { LearningUnit, WeeklyContent } from '@/types';

export default function WeeklyContentDialog({
    syllabusId,
    content,
    units,
    totalWeeks,
    defaultWeek,
    trigger,
}: {
    syllabusId: number;
    content?: WeeklyContent;
    units: LearningUnit[];
    totalWeeks: number;
    defaultWeek?: number;
    trigger: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const week = content?.week_number ?? defaultWeek;
    const suggestedUnit =
        content?.learning_unit_id ??
        units.find(
            (unit) =>
                week !== undefined &&
                week >= unit.start_week &&
                week <= unit.end_week,
        )?.id ??
        '';

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>
                    {content
                        ? `Editar semana ${content.week_number}`
                        : 'Nuevo contenido semanal'}
                </DialogTitle>
                <DialogDescription>
                    Este contenido sirve de referencia para verificar lo
                    publicado en Moodle cada semana.
                </DialogDescription>
                <Form
                    {...(content
                        ? WeeklyContentController.update.form(content.id)
                        : WeeklyContentController.store.form(syllabusId))}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[7rem_1fr]">
                                <FormField
                                    id="content_week"
                                    label="Semana"
                                    error={errors.week_number}
                                    required
                                >
                                    <Input
                                        id="content_week"
                                        name="week_number"
                                        type="number"
                                        min={1}
                                        max={totalWeeks}
                                        defaultValue={week}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="content_unit"
                                    label="Unidad didáctica"
                                    error={errors.learning_unit_id}
                                >
                                    <NativeSelect
                                        id="content_unit"
                                        name="learning_unit_id"
                                        defaultValue={suggestedUnit}
                                    >
                                        <option value="">Sin unidad</option>
                                        {units.map((unit) => (
                                            <option
                                                key={unit.id}
                                                value={unit.id}
                                            >
                                                Unidad {unit.number}:{' '}
                                                {unit.name} (sem.{' '}
                                                {unit.start_week}–
                                                {unit.end_week})
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            </div>
                            <FormField
                                id="content_topic"
                                label="Tema"
                                error={errors.topic}
                                required
                            >
                                <Input
                                    id="content_topic"
                                    name="topic"
                                    defaultValue={content?.topic}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="content_activities"
                                label="Actividades planificadas"
                                error={errors.planned_activities}
                            >
                                <Textarea
                                    id="content_activities"
                                    name="planned_activities"
                                    defaultValue={
                                        content?.planned_activities ?? ''
                                    }
                                    rows={2}
                                    placeholder="Tarea 1, foro de discusión, cuestionario..."
                                />
                            </FormField>
                            <FormField
                                id="content_resources"
                                label="Recursos esperados en el aula"
                                error={errors.expected_resources}
                            >
                                <Textarea
                                    id="content_resources"
                                    name="expected_resources"
                                    defaultValue={
                                        content?.expected_resources ?? ''
                                    }
                                    rows={2}
                                    placeholder="PPT de la semana, lectura complementaria, video..."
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
