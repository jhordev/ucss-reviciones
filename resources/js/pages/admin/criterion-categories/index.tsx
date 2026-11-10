import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import CriterionCategoryController from '@/actions/App/Http/Controllers/Admin/CriterionCategoryController';
import CriterionController from '@/actions/App/Http/Controllers/Admin/CriterionController';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import PageHeader from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import type { CriterionCategory } from '@/types';

export default function CriterionCategoriesIndex({
    categories,
}: {
    categories: CriterionCategory[];
}) {
    return (
        <>
            <Head title="Categorías de criterios" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Categorías de criterios"
                    description="Secciones del instrumento de monitoreo que agrupan los criterios."
                    actions={
                        <Button asChild>
                            <Link href={CriterionCategoryController.create()}>
                                <Plus /> Nueva categoría
                            </Link>
                        </Button>
                    }
                />
                <DataTable
                    rows={categories}
                    columns={[
                        { header: 'Orden', cell: (row) => row.sort_order },
                        {
                            header: 'Código',
                            cell: (row) => (
                                <span className="font-medium">{row.code}</span>
                            ),
                        },
                        { header: 'Nombre', cell: (row) => row.name },
                        {
                            header: 'Criterios',
                            cell: (row) => (
                                <Link
                                    href={CriterionController.index({
                                        query: { category: row.id },
                                    })}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {row.criteria_count}
                                </Link>
                            ),
                        },
                        {
                            header: 'Acciones',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Editar"
                                    >
                                        <Link
                                            href={CriterionCategoryController.edit(
                                                row.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={CriterionCategoryController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar la categoría ${row.code}?`}
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

CriterionCategoriesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Categorías de criterios',
            href: CriterionCategoryController.index(),
        },
    ],
};
