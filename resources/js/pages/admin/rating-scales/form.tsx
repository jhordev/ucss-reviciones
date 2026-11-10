import { Form, Head } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import RatingScaleController from '@/actions/App/Http/Controllers/Admin/RatingScaleController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import PageHeader from '@/components/admin/page-header';
import Textarea from '@/components/admin/textarea';
import ToggleField from '@/components/admin/toggle-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { RatingScale } from '@/types';

type OptionRow = {
    key: number;
    id: number | null;
    label: string;
    value: string;
};

let nextKey = 1;

const toRow = (option: {
    id: number | null;
    label: string;
    value: number | string;
}): OptionRow => ({
    key: nextKey++,
    id: option.id,
    label: option.label,
    value: String(option.value),
});

const defaultOptions = ['No cumple', 'Cumple parcialmente', 'Cumple'].map(
    (label, value) => toRow({ id: null, label, value }),
);

export default function RatingScaleForm({
    scale,
}: {
    scale: (RatingScale & { criteria_count: number }) | null;
}) {
    const title = scale ? 'Editar escala' : 'Nueva escala de calificación';
    const [rows, setRows] = useState<OptionRow[]>(() =>
        scale ? scale.options.map(toRow) : defaultOptions,
    );

    const update = (key: number, changes: Partial<OptionRow>) =>
        setRows((current) =>
            current.map((row) =>
                row.key === key ? { ...row, ...changes } : row,
            ),
        );

    const move = (index: number, offset: number) =>
        setRows((current) => {
            const target = index + offset;

            if (target < 0 || target >= current.length) {
                return current;
            }

            const copy = [...current];
            [copy[index], copy[target]] = [copy[target], copy[index]];

            return copy;
        });

    const addRow = () =>
        setRows((current) => {
            const highest = Math.max(
                -1,
                ...current.map((row) => Number(row.value) || 0),
            );

            return [
                ...current,
                toRow({ id: null, label: '', value: highest + 1 }),
            ];
        });

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-3xl flex-col gap-6 p-4">
                <PageHeader
                    title={title}
                    description="La calificación de cada criterio es el valor de la opción elegida. El valor más alto es el puntaje máximo."
                />
                <Form
                    {...(scale
                        ? RatingScaleController.update.form(scale.id)
                        : RatingScaleController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id="name"
                                label="Nombre"
                                error={errors.name}
                                required
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={scale?.name}
                                    required
                                    placeholder="Frecuencia"
                                />
                            </FormField>
                            <FormField
                                id="description"
                                label="Descripción"
                                error={errors.description}
                            >
                                <Textarea
                                    id="description"
                                    name="description"
                                    defaultValue={scale?.description ?? ''}
                                    rows={2}
                                />
                            </FormField>

                            <fieldset className="grid gap-3">
                                <legend className="mb-1 text-sm font-medium">
                                    Opciones de respuesta
                                    <span className="text-destructive">*</span>
                                </legend>
                                {scale && scale.criteria_count > 0 && (
                                    <p className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                                        Esta escala la usan{' '}
                                        {scale.criteria_count} criterio(s). Los
                                        cambios aplican a las revisiones nuevas;
                                        las revisiones ya registradas conservan
                                        su puntaje.
                                    </p>
                                )}
                                <div className="grid grid-cols-[1fr_6rem_auto] gap-2 text-xs font-medium text-muted-foreground">
                                    <span>Etiqueta</span>
                                    <span>Valor</span>
                                    <span className="sr-only">Acciones</span>
                                </div>
                                {rows.map((row, index) => (
                                    <div key={row.key} className="grid gap-1">
                                        <div className="grid grid-cols-[1fr_6rem_auto] items-center gap-2">
                                            <input
                                                type="hidden"
                                                name={`options[${index}][id]`}
                                                value={row.id ?? ''}
                                            />
                                            <Input
                                                name={`options[${index}][label]`}
                                                value={row.label}
                                                onChange={(event) =>
                                                    update(row.key, {
                                                        label: event.target
                                                            .value,
                                                    })
                                                }
                                                aria-label={`Etiqueta de la opción ${index + 1}`}
                                                required
                                            />
                                            <Input
                                                name={`options[${index}][value]`}
                                                type="number"
                                                step="0.01"
                                                min={0}
                                                max={100}
                                                value={row.value}
                                                onChange={(event) =>
                                                    update(row.key, {
                                                        value: event.target
                                                            .value,
                                                    })
                                                }
                                                aria-label={`Valor de la opción ${index + 1}`}
                                                required
                                            />
                                            <div className="flex">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Subir"
                                                    disabled={index === 0}
                                                    onClick={() =>
                                                        move(index, -1)
                                                    }
                                                >
                                                    <ArrowUp className="size-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Bajar"
                                                    disabled={
                                                        index ===
                                                        rows.length - 1
                                                    }
                                                    onClick={() =>
                                                        move(index, 1)
                                                    }
                                                >
                                                    <ArrowDown className="size-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="text-destructive hover:text-destructive"
                                                    aria-label="Quitar opción"
                                                    disabled={rows.length <= 2}
                                                    onClick={() =>
                                                        setRows((current) =>
                                                            current.filter(
                                                                (item) =>
                                                                    item.key !==
                                                                    row.key,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            </div>
                                        </div>
                                        <InputError
                                            message={
                                                errors[
                                                    `options.${index}.label`
                                                ] ??
                                                errors[`options.${index}.value`]
                                            }
                                        />
                                    </div>
                                ))}
                                <div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={addRow}
                                    >
                                        <Plus /> Agregar opción
                                    </Button>
                                </div>
                                <InputError message={errors.options} />
                            </fieldset>

                            <ToggleField
                                name="is_active"
                                label="Escala activa"
                                description="Solo las escalas activas se pueden asignar a criterios nuevos."
                                defaultChecked={scale?.is_active ?? true}
                            />
                            <FormActions
                                cancelHref={RatingScaleController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

RatingScaleForm.layout = {
    breadcrumbs: [
        {
            title: 'Escalas de calificación',
            href: RatingScaleController.index(),
        },
        { title: 'Formulario', href: RatingScaleController.create() },
    ],
};
