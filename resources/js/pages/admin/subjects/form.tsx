import { Form, Head } from '@inertiajs/react';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import PageHeader from '@/components/admin/page-header';
import ToggleField from '@/components/admin/toggle-field';
import { Input } from '@/components/ui/input';
import type { Program, Subject } from '@/types';

const CYCLES = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];

export default function SubjectForm({
    subject,
    programs,
}: {
    subject: Subject | null;
    programs: Pick<Program, 'id' | 'name'>[];
}) {
    const title = subject ? 'Editar asignatura' : 'Nueva asignatura';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader title={title} />
                <Form
                    {...(subject
                        ? SubjectController.update.form(subject.id)
                        : SubjectController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id="program_id"
                                label="Programa de estudios"
                                error={errors.program_id}
                                required
                            >
                                <NativeSelect
                                    id="program_id"
                                    name="program_id"
                                    defaultValue={subject?.program_id ?? ''}
                                    required
                                >
                                    <option value="" disabled>
                                        Selecciona un programa
                                    </option>
                                    {programs.map((program) => (
                                        <option
                                            key={program.id}
                                            value={program.id}
                                        >
                                            {program.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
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
                                        defaultValue={subject?.code}
                                        required
                                        maxLength={30}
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
                                        defaultValue={subject?.name}
                                        required
                                        placeholder="Algorítmica 1"
                                    />
                                </FormField>
                            </div>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="cycle"
                                    label="Ciclo"
                                    error={errors.cycle}
                                    required
                                >
                                    <NativeSelect
                                        id="cycle"
                                        name="cycle"
                                        defaultValue={subject?.cycle ?? ''}
                                        required
                                    >
                                        <option value="" disabled>
                                            Selecciona un ciclo
                                        </option>
                                        {CYCLES.map((cycle) => (
                                            <option key={cycle} value={cycle}>
                                                {cycle}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <FormField
                                    id="credits"
                                    label="Créditos"
                                    error={errors.credits}
                                >
                                    <Input
                                        id="credits"
                                        type="number"
                                        min={0}
                                        max={30}
                                        name="credits"
                                        defaultValue={subject?.credits ?? ''}
                                    />
                                </FormField>
                            </div>
                            <ToggleField
                                name="is_active"
                                label="Asignatura activa"
                                defaultChecked={subject?.is_active ?? true}
                            />
                            <FormActions
                                cancelHref={SubjectController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

SubjectForm.layout = {
    breadcrumbs: [
        { title: 'Asignaturas', href: SubjectController.index() },
        { title: 'Formulario', href: SubjectController.create() },
    ],
};
