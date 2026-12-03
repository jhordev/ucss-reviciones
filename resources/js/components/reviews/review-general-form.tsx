import { Form } from '@inertiajs/react';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import Textarea from '@/components/admin/textarea';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/format';
import type { LearningUnit, ReviewDetail } from '@/types';

type UnitOption = Pick<
    LearningUnit,
    'id' | 'number' | 'name' | 'start_week' | 'end_week'
>;

/**
 * Section I of the institutional form: general data and observations for the teacher.
 */
export default function ReviewGeneralForm({
    review,
    learningUnits,
    editable,
}: {
    review: ReviewDetail;
    learningUnits: UnitOption[];
    editable: boolean;
}) {
    if (!editable) {
        return (
            <Card>
                <CardHeader>
                    <CardTitle>Datos generales</CardTitle>
                </CardHeader>
                <CardContent>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        <Detail label="Unidad didáctica">
                            {review.learning_unit_name ?? '—'}
                        </Detail>
                        <Detail label="Fecha y hora">
                            {formatDateTime(review.reviewed_at)}
                        </Detail>
                        <Detail label="Total de matriculados">
                            {review.enrolled_students ?? '—'}
                        </Detail>
                        <Detail label="Par observador">
                            {review.reviewer ?? '—'}
                        </Detail>
                        <Detail label="Resultado de aprendizaje" wide>
                            {review.learning_outcome ?? '—'}
                        </Detail>
                        <Detail label="Observaciones para el docente" wide>
                            <span className="whitespace-pre-line">
                                {review.general_observation ?? '—'}
                            </span>
                        </Detail>
                    </dl>
                </CardContent>
            </Card>
        );
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Datos generales</CardTitle>
                <CardDescription>Sección I del formulario.</CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    {...ReviewController.update.form(review.id)}
                    options={{ preserveScroll: true }}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField
                                    id="learning_unit_id"
                                    label="Unidad didáctica"
                                    error={errors.learning_unit_id}
                                >
                                    <NativeSelect
                                        id="learning_unit_id"
                                        name="learning_unit_id"
                                        defaultValue={
                                            review.learning_unit_id ?? ''
                                        }
                                    >
                                        <option value="">
                                            {learningUnits.length === 0
                                                ? 'El aula no tiene sílabo cargado'
                                                : 'Sin unidad'}
                                        </option>
                                        {learningUnits.map((unit) => (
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
                                <FormField
                                    id="reviewed_at"
                                    label="Fecha y hora de la revisión"
                                    error={errors.reviewed_at}
                                    required
                                >
                                    <Input
                                        id="reviewed_at"
                                        name="reviewed_at"
                                        type="datetime-local"
                                        defaultValue={review.reviewed_at ?? ''}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="enrolled_students"
                                    label="Total de matriculados"
                                    error={errors.enrolled_students}
                                    required
                                >
                                    <Input
                                        id="enrolled_students"
                                        name="enrolled_students"
                                        type="number"
                                        min={0}
                                        defaultValue={
                                            review.enrolled_students ?? 0
                                        }
                                        required
                                    />
                                </FormField>
                                <div className="grid gap-2">
                                    <span className="text-sm font-medium">
                                        Par observador
                                    </span>
                                    <span className="flex h-9 items-center text-sm text-muted-foreground">
                                        {review.reviewer ?? '—'}
                                    </span>
                                </div>
                            </div>
                            <FormField
                                id="learning_outcome"
                                label="Resultado de aprendizaje u objetivo"
                                error={errors.learning_outcome}
                            >
                                <Textarea
                                    id="learning_outcome"
                                    name="learning_outcome"
                                    defaultValue={review.learning_outcome ?? ''}
                                    rows={2}
                                />
                            </FormField>
                            <FormField
                                id="general_observation"
                                label="Observaciones para el docente (opcional)"
                                error={errors.general_observation}
                                hint="Si el aula cumple con todo, puedes dejarlo vacío: el informe dirá «Sin observaciones»."
                            >
                                <Textarea
                                    id="general_observation"
                                    name="general_observation"
                                    defaultValue={
                                        review.general_observation ?? ''
                                    }
                                    rows={4}
                                    placeholder="Resumen de lo encontrado y recomendaciones para el docente."
                                />
                            </FormField>
                            <div className="flex justify-end">
                                <Button type="submit" disabled={processing}>
                                    {processing
                                        ? 'Guardando...'
                                        : 'Guardar datos generales'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

function Detail({
    label,
    wide = false,
    children,
}: {
    label: string;
    wide?: boolean;
    children: React.ReactNode;
}) {
    return (
        <div className={wide ? 'grid gap-0.5 sm:col-span-2' : 'grid gap-0.5'}>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}
