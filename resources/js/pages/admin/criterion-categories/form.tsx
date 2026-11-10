import { Form, Head } from '@inertiajs/react';
import CriterionCategoryController from '@/actions/App/Http/Controllers/Admin/CriterionCategoryController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import PageHeader from '@/components/admin/page-header';
import { Input } from '@/components/ui/input';
import type { CriterionCategory } from '@/types';

export default function CriterionCategoryForm({
    category,
    nextOrder,
}: {
    category: CriterionCategory | null;
    nextOrder: number;
}) {
    const title = category ? 'Editar categoría' : 'Nueva categoría';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader
                    title={title}
                    description="Por ejemplo: 2.1 Actividades y recursos del aula digital."
                />
                <Form
                    {...(category
                        ? CriterionCategoryController.update.form(category.id)
                        : CriterionCategoryController.store.form())}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-[8rem_1fr_7rem]">
                                <FormField
                                    id="code"
                                    label="Código"
                                    error={errors.code}
                                    required
                                >
                                    <Input
                                        id="code"
                                        name="code"
                                        defaultValue={category?.code}
                                        required
                                        maxLength={20}
                                        placeholder="2.1"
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
                                        defaultValue={category?.name}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="sort_order"
                                    label="Orden"
                                    error={errors.sort_order}
                                    required
                                >
                                    <Input
                                        id="sort_order"
                                        name="sort_order"
                                        type="number"
                                        min={0}
                                        defaultValue={
                                            category?.sort_order ?? nextOrder
                                        }
                                        required
                                    />
                                </FormField>
                            </div>
                            <FormActions
                                cancelHref={CriterionCategoryController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CriterionCategoryForm.layout = {
    breadcrumbs: [
        {
            title: 'Categorías de criterios',
            href: CriterionCategoryController.index(),
        },
        { title: 'Formulario', href: CriterionCategoryController.create() },
    ],
};
