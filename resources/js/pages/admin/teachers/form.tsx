import { Form, Head } from '@inertiajs/react';
import TeacherController from '@/actions/App/Http/Controllers/Admin/TeacherController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import PageHeader from '@/components/admin/page-header';
import ToggleField from '@/components/admin/toggle-field';
import { Input } from '@/components/ui/input';
import type { Teacher } from '@/types';

export default function TeacherForm({ teacher }: { teacher: Teacher | null }) {
    const title = teacher ? 'Editar docente' : 'Nuevo docente';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader title={title} />
                <Form
                    {...(teacher
                        ? TeacherController.update.form(teacher.id)
                        : TeacherController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id="document_number"
                                label="Número de documento"
                                error={errors.document_number}
                                required
                                className="sm:max-w-xs"
                            >
                                <Input
                                    id="document_number"
                                    name="document_number"
                                    defaultValue={teacher?.document_number}
                                    required
                                    maxLength={20}
                                />
                            </FormField>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="last_name"
                                    label="Apellidos"
                                    error={errors.last_name}
                                    required
                                >
                                    <Input
                                        id="last_name"
                                        name="last_name"
                                        defaultValue={teacher?.last_name}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="first_name"
                                    label="Nombres"
                                    error={errors.first_name}
                                    required
                                >
                                    <Input
                                        id="first_name"
                                        name="first_name"
                                        defaultValue={teacher?.first_name}
                                        required
                                    />
                                </FormField>
                            </div>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="email"
                                    label="Correo electrónico"
                                    error={errors.email}
                                >
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        defaultValue={teacher?.email ?? ''}
                                        placeholder="docente@ucss.edu.pe"
                                    />
                                </FormField>
                                <FormField
                                    id="phone"
                                    label="Teléfono"
                                    error={errors.phone}
                                >
                                    <Input
                                        id="phone"
                                        name="phone"
                                        defaultValue={teacher?.phone ?? ''}
                                    />
                                </FormField>
                            </div>
                            <ToggleField
                                name="is_active"
                                label="Docente activo"
                                defaultChecked={teacher?.is_active ?? true}
                            />
                            <FormActions
                                cancelHref={TeacherController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

TeacherForm.layout = {
    breadcrumbs: [
        { title: 'Docentes', href: TeacherController.index() },
        { title: 'Formulario', href: TeacherController.create() },
    ],
};
