import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import CriterionCategoryController from '@/actions/App/Http/Controllers/Admin/CriterionCategoryController';
import CriterionController from '@/actions/App/Http/Controllers/Admin/CriterionController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import PageHeader from '@/components/admin/page-header';
import Textarea from '@/components/admin/textarea';
import ToggleField from '@/components/admin/toggle-field';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import type {
    CriterionCategory,
    CriterionFormData,
    Option,
    RatingScale,
} from '@/types';

export default function CriterionForm({
    criterion,
    categories,
    scales,
    verificationModes,
    moodleChecks,
}: {
    criterion: CriterionFormData | null;
    categories: Pick<CriterionCategory, 'id' | 'code' | 'name'>[];
    scales: Omit<RatingScale, 'description'>[];
    verificationModes: Option[];
    moodleChecks: Option[];
}) {
    const title = criterion
        ? `Editar criterio ${criterion.code}`
        : 'Nuevo criterio';
    const availableScales = scales.filter(
        (scale) => scale.is_active || scale.id === criterion?.rating_scale_id,
    );
    const [scaleId, setScaleId] = useState(
        String(criterion?.rating_scale_id ?? availableScales[0]?.id ?? ''),
    );
    const selectedScale = scales.find((scale) => String(scale.id) === scaleId);

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-3xl flex-col gap-6 p-4">
                <PageHeader
                    title={title}
                    description="Redacta la pregunta tal como la verá el revisor al calificar el aula."
                />
                {criterion && criterion.review_items_count > 0 && (
                    <p className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                        Este criterio ya se usó en{' '}
                        {criterion.review_items_count} calificación(es). Los
                        cambios solo aplican a las revisiones nuevas; las
                        anteriores conservan la pregunta y el puntaje con que se
                        evaluaron.
                    </p>
                )}
                {categories.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Primero registra una{' '}
                        <Link
                            href={CriterionCategoryController.create()}
                            className="underline"
                        >
                            categoría
                        </Link>
                        .
                    </p>
                ) : (
                    <Form
                        {...(criterion
                            ? CriterionController.update.form(criterion.id)
                            : CriterionController.store.form())}
                        className="grid gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="criterion_category_id"
                                        label="Categoría"
                                        error={errors.criterion_category_id}
                                        required
                                    >
                                        <NativeSelect
                                            id="criterion_category_id"
                                            name="criterion_category_id"
                                            defaultValue={
                                                criterion?.criterion_category_id ??
                                                categories[0]?.id
                                            }
                                            required
                                        >
                                            {categories.map((category) => (
                                                <option
                                                    key={category.id}
                                                    value={category.id}
                                                >
                                                    {category.code}{' '}
                                                    {category.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="rating_scale_id"
                                        label="Escala de calificación"
                                        error={errors.rating_scale_id}
                                        required
                                    >
                                        <NativeSelect
                                            id="rating_scale_id"
                                            name="rating_scale_id"
                                            value={scaleId}
                                            onChange={(event) =>
                                                setScaleId(event.target.value)
                                            }
                                            required
                                        >
                                            {availableScales.map((scale) => (
                                                <option
                                                    key={scale.id}
                                                    value={scale.id}
                                                >
                                                    {scale.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                </div>
                                {selectedScale && (
                                    <div className="flex flex-wrap items-center gap-1 text-xs text-muted-foreground">
                                        Respuestas:
                                        {selectedScale.options.map((option) => (
                                            <Badge
                                                key={option.id}
                                                variant="outline"
                                                className="font-normal"
                                            >
                                                {option.label} = {option.value}
                                            </Badge>
                                        ))}
                                    </div>
                                )}

                                <div className="grid gap-5 sm:grid-cols-[12rem_1fr]">
                                    <FormField
                                        id="code"
                                        label="Código"
                                        error={errors.code}
                                        required
                                    >
                                        <Input
                                            id="code"
                                            name="code"
                                            defaultValue={criterion?.code}
                                            required
                                            maxLength={30}
                                            placeholder="R1"
                                            className="uppercase"
                                        />
                                    </FormField>
                                    <FormField
                                        id="name"
                                        label="Nombre corto"
                                        error={errors.name}
                                        required
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={criterion?.name}
                                            required
                                            placeholder="Recursos (R1)"
                                        />
                                    </FormField>
                                </div>
                                <FormField
                                    id="description"
                                    label="Pregunta o descripción"
                                    error={errors.description}
                                    required
                                >
                                    <Textarea
                                        id="description"
                                        name="description"
                                        defaultValue={criterion?.description}
                                        rows={3}
                                        required
                                        placeholder="Publica la bienvenida a los estudiantes y presenta la asignatura."
                                    />
                                </FormField>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="weight"
                                        label="Peso"
                                        error={errors.weight}
                                        required
                                    >
                                        <Input
                                            id="weight"
                                            name="weight"
                                            type="number"
                                            step="0.01"
                                            min={0.01}
                                            max={100}
                                            defaultValue={
                                                criterion?.weight ?? 1
                                            }
                                            required
                                        />
                                    </FormField>
                                    <FormField
                                        id="verification_mode"
                                        label="Modo de verificación"
                                        error={errors.verification_mode}
                                        required
                                    >
                                        <NativeSelect
                                            id="verification_mode"
                                            name="verification_mode"
                                            defaultValue={
                                                criterion?.verification_mode ??
                                                'manual'
                                            }
                                            required
                                        >
                                            {verificationModes.map((mode) => (
                                                <option
                                                    key={mode.value}
                                                    value={mode.value}
                                                >
                                                    {mode.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                </div>
                                <p className="-mt-3 text-xs text-muted-foreground">
                                    Automática: la calcula el sistema con datos
                                    de Moodle. Manual: la decide el revisor.
                                    Mixta: el sistema propone y el revisor
                                    confirma.
                                </p>

                                <FormField
                                    id="moodle_check"
                                    label="Verificación en Moodle"
                                    error={errors.moodle_check}
                                >
                                    <NativeSelect
                                        id="moodle_check"
                                        name="moodle_check"
                                        defaultValue={
                                            criterion?.moodle_check ?? ''
                                        }
                                    >
                                        <option value="">
                                            Ninguna (solo revisión manual)
                                        </option>
                                        {moodleChecks.map((check) => (
                                            <option
                                                key={check.value}
                                                value={check.value}
                                            >
                                                {check.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <p className="-mt-3 text-xs text-muted-foreground">
                                    Qué busca el sistema en el aula de Moodle
                                    para proponer la calificación. Las
                                    verificaciones semanales solo cuentan las
                                    semanas ya alcanzadas de la etapa.
                                </p>

                                <FormField
                                    id="compliance_conditions"
                                    label="Condiciones de cumplimiento"
                                    error={errors.compliance_conditions}
                                >
                                    <Textarea
                                        id="compliance_conditions"
                                        name="compliance_conditions"
                                        defaultValue={
                                            criterion?.compliance_conditions ??
                                            ''
                                        }
                                        rows={2}
                                        placeholder="Qué debe observar el revisor para dar el puntaje máximo."
                                    />
                                </FormField>
                                <FormField
                                    id="required_evidence"
                                    label="Evidencia requerida"
                                    error={errors.required_evidence}
                                >
                                    <Textarea
                                        id="required_evidence"
                                        name="required_evidence"
                                        defaultValue={
                                            criterion?.required_evidence ?? ''
                                        }
                                        rows={2}
                                        placeholder="Captura del recurso en Moodle, enlace, archivo..."
                                    />
                                </FormField>

                                <div className="grid gap-3 sm:grid-cols-2">
                                    <ToggleField
                                        name="is_required"
                                        label="Obligatorio"
                                        description="El revisor debe calificarlo para cerrar la revisión."
                                        defaultChecked={
                                            criterion?.is_required ?? true
                                        }
                                    />
                                    <ToggleField
                                        name="is_active"
                                        label="Criterio activo"
                                        description="Los inactivos no se usan en revisiones nuevas."
                                        defaultChecked={
                                            criterion?.is_active ?? true
                                        }
                                    />
                                </div>
                                <FormActions
                                    cancelHref={CriterionController.index()}
                                    processing={processing}
                                />
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

CriterionForm.layout = {
    breadcrumbs: [
        {
            title: 'Criterios de evaluación',
            href: CriterionController.index(),
        },
        { title: 'Formulario', href: CriterionController.create() },
    ],
};
