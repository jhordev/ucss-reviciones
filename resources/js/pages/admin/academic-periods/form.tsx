import { Form, Head } from '@inertiajs/react';
import AcademicPeriodController from '@/actions/App/Http/Controllers/Admin/AcademicPeriodController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import PageHeader from '@/components/admin/page-header';
import { Input } from '@/components/ui/input';
import type { AcademicPeriod, Option } from '@/types';

export default function AcademicPeriodForm({
    period,
    statuses,
}: {
    period: AcademicPeriod | null;
    statuses: Option[];
}) {
    const title = period
        ? 'Editar semestre académico'
        : 'Nuevo semestre académico';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader title={title} />
                <Form
                    {...(period
                        ? AcademicPeriodController.update.form(period.id)
                        : AcademicPeriodController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-[10rem_1fr]">
                                <FormField
                                    id="code"
                                    label="Código"
                                    error={errors.code}
                                    required
                                >
                                    <Input
                                        id="code"
                                        name="code"
                                        defaultValue={period?.code}
                                        required
                                        placeholder="2026-II"
                                    />
                                </FormField>
                                <FormField
                                    id="name"
                                    label="Nombre"
                                    error={errors.name}
                                    required
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={period?.name}
                                        required
                                        placeholder="Semestre Académico 2026-II"
                                    />
                                </FormField>
                            </div>
                            <div className="grid gap-5 sm:grid-cols-3">
                                <FormField
                                    id="starts_on"
                                    label="Fecha de inicio"
                                    error={errors.starts_on}
                                    required
                                >
                                    <Input
                                        id="starts_on"
                                        type="date"
                                        name="starts_on"
                                        defaultValue={period?.starts_on}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="ends_on"
                                    label="Fecha de fin"
                                    error={errors.ends_on}
                                    required
                                >
                                    <Input
                                        id="ends_on"
                                        type="date"
                                        name="ends_on"
                                        defaultValue={period?.ends_on}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="total_weeks"
                                    label="Total de semanas"
                                    error={errors.total_weeks}
                                    required
                                >
                                    <Input
                                        id="total_weeks"
                                        type="number"
                                        min={1}
                                        max={30}
                                        name="total_weeks"
                                        defaultValue={period?.total_weeks ?? 17}
                                        required
                                    />
                                </FormField>
                            </div>
                            <FormField
                                id="status"
                                label="Estado"
                                error={errors.status}
                                required
                                className="sm:max-w-xs"
                            >
                                <NativeSelect
                                    id="status"
                                    name="status"
                                    defaultValue={period?.status ?? 'planned'}
                                >
                                    {statuses.map((status) => (
                                        <option
                                            key={status.value}
                                            value={status.value}
                                        >
                                            {status.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            <FormActions
                                cancelHref={AcademicPeriodController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AcademicPeriodForm.layout = {
    breadcrumbs: [
        {
            title: 'Semestres académicos',
            href: AcademicPeriodController.index(),
        },
        { title: 'Formulario', href: AcademicPeriodController.create() },
    ],
};
