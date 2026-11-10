import { Form, Head } from '@inertiajs/react';
import ProgramController from '@/actions/App/Http/Controllers/Admin/ProgramController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import PageHeader from '@/components/admin/page-header';
import ToggleField from '@/components/admin/toggle-field';
import { Input } from '@/components/ui/input';
import type { Program } from '@/types';

export default function ProgramForm({ program }: { program: Program | null }) {
    const title = program
        ? 'Editar programa de estudios'
        : 'Nuevo programa de estudios';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader title={title} />
                <Form
                    {...(program
                        ? ProgramController.update.form(program.id)
                        : ProgramController.store.form())}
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
                                        defaultValue={program?.code}
                                        required
                                        maxLength={20}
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
                                        defaultValue={program?.name}
                                        required
                                        placeholder="Ingeniería de Sistemas"
                                    />
                                </FormField>
                            </div>
                            <ToggleField
                                name="is_active"
                                label="Programa activo"
                                defaultChecked={program?.is_active ?? true}
                            />
                            <FormActions
                                cancelHref={ProgramController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ProgramForm.layout = {
    breadcrumbs: [
        { title: 'Programas de estudio', href: ProgramController.index() },
        { title: 'Formulario', href: ProgramController.create() },
    ],
};
