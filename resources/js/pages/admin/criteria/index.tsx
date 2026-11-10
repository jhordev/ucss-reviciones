import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Pencil, Plus, Power } from 'lucide-react';
import CriterionCategoryController from '@/actions/App/Http/Controllers/Admin/CriterionCategoryController';
import CriterionController from '@/actions/App/Http/Controllers/Admin/CriterionController';
import RatingScaleController from '@/actions/App/Http/Controllers/Admin/RatingScaleController';
import ActiveBadge from '@/components/admin/active-badge';
import DeleteButton from '@/components/admin/delete-button';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { CriterionCategory, CriterionListItem, Option } from '@/types';

export default function CriteriaIndex({
    categories,
    criteria,
    verificationModes,
    filters,
}: {
    categories: Pick<CriterionCategory, 'id' | 'code' | 'name'>[];
    criteria: CriterionListItem[];
    verificationModes: Option[];
    filters: {
        search: string;
        category: number | null;
        status: string | null;
    };
}) {
    const modeLabel = (value: string) =>
        verificationModes.find((mode) => mode.value === value)?.label ?? value;

    const groups = categories
        .map((category) => ({
            category,
            items: criteria.filter(
                (criterion) => criterion.criterion_category_id === category.id,
            ),
        }))
        .filter((group) => group.items.length > 0);

    const visit = (
        action: Parameters<typeof router.visit>[0],
        data?: Record<string, string>,
    ) => router.visit(action, { data, preserveScroll: true });

    return (
        <>
            <Head title="Criterios de evaluación" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Criterios de evaluación"
                    description="Preguntas del instrumento de monitoreo. Cada criterio se califica con su escala y se asigna a las etapas de cada semestre."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link
                                    href={CriterionCategoryController.index()}
                                >
                                    Categorías
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={RatingScaleController.index()}>
                                    Escalas
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={CriterionController.create()}>
                                    <Plus /> Nuevo criterio
                                </Link>
                            </Button>
                        </>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar por código, nombre o pregunta..."
                    selects={[
                        {
                            name: 'category',
                            label: 'Categoría',
                            value: filters.category,
                            options: categories.map((category) => ({
                                value: category.id,
                                label: `${category.code} ${category.name}`,
                            })),
                        },
                        {
                            name: 'status',
                            label: 'Estado',
                            value: filters.status,
                            options: [
                                { value: 'active', label: 'Activos' },
                                { value: 'inactive', label: 'Inactivos' },
                            ],
                        },
                    ]}
                />

                {groups.length === 0 && (
                    <div className="rounded-xl border px-4 py-10 text-center text-sm text-muted-foreground">
                        No hay criterios con estos filtros.
                    </div>
                )}

                {groups.map(({ category, items }) => (
                    <section key={category.id} className="grid gap-2">
                        <h2 className="text-sm font-semibold">
                            <span className="text-muted-foreground">
                                {category.code}
                            </span>{' '}
                            {category.name}
                        </h2>
                        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th className="w-20 px-3 py-3 font-medium">
                                            Orden
                                        </th>
                                        <th className="px-3 py-3 font-medium">
                                            Criterio
                                        </th>
                                        <th className="px-3 py-3 font-medium whitespace-nowrap">
                                            Escala
                                        </th>
                                        <th className="px-3 py-3 font-medium">
                                            Peso
                                        </th>
                                        <th className="px-3 py-3 font-medium whitespace-nowrap">
                                            Verificación
                                        </th>
                                        <th className="px-3 py-3 font-medium">
                                            Etapas
                                        </th>
                                        <th className="px-3 py-3 font-medium">
                                            Estado
                                        </th>
                                        <th className="px-3 py-3 text-right font-medium">
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {items.map((criterion, index) => (
                                        <tr
                                            key={criterion.id}
                                            className={
                                                criterion.is_active
                                                    ? 'hover:bg-muted/30'
                                                    : 'bg-muted/20 text-muted-foreground'
                                            }
                                        >
                                            <td className="px-3 py-3">
                                                <div className="flex">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-7"
                                                        aria-label="Subir"
                                                        disabled={index === 0}
                                                        onClick={() =>
                                                            visit(
                                                                CriterionController.move(
                                                                    criterion.id,
                                                                ),
                                                                {
                                                                    direction:
                                                                        'up',
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <ArrowUp className="size-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-7"
                                                        aria-label="Bajar"
                                                        disabled={
                                                            index ===
                                                            items.length - 1
                                                        }
                                                        onClick={() =>
                                                            visit(
                                                                CriterionController.move(
                                                                    criterion.id,
                                                                ),
                                                                {
                                                                    direction:
                                                                        'down',
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <ArrowDown className="size-4" />
                                                    </Button>
                                                </div>
                                            </td>
                                            <td className="max-w-xl px-3 py-3">
                                                <div className="grid gap-0.5">
                                                    <span className="font-medium text-foreground">
                                                        <span className="mr-2 font-mono text-xs text-muted-foreground">
                                                            {criterion.code}
                                                        </span>
                                                        {criterion.name}
                                                        {!criterion.is_required && (
                                                            <Badge
                                                                variant="outline"
                                                                className="ml-2 font-normal"
                                                            >
                                                                Opcional
                                                            </Badge>
                                                        )}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground">
                                                        {criterion.description}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-3 py-3 whitespace-nowrap">
                                                {criterion.rating_scale.name}
                                                {criterion.rating_scale
                                                    .max_value !== null && (
                                                    <span className="text-xs text-muted-foreground">
                                                        {' '}
                                                        (máx.{' '}
                                                        {
                                                            criterion
                                                                .rating_scale
                                                                .max_value
                                                        }
                                                        )
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3">
                                                {criterion.weight}
                                            </td>
                                            <td className="px-3 py-3">
                                                {modeLabel(
                                                    criterion.verification_mode,
                                                )}
                                            </td>
                                            <td className="px-3 py-3">
                                                {criterion.review_stages_count}
                                            </td>
                                            <td className="px-3 py-3">
                                                <ActiveBadge
                                                    active={criterion.is_active}
                                                />
                                            </td>
                                            <td className="px-3 py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={
                                                            criterion.is_active
                                                                ? 'Desactivar'
                                                                : 'Activar'
                                                        }
                                                        title={
                                                            criterion.is_active
                                                                ? 'Desactivar'
                                                                : 'Activar'
                                                        }
                                                        onClick={() =>
                                                            visit(
                                                                CriterionController.toggle(
                                                                    criterion.id,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <Power className="size-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        asChild
                                                        aria-label="Editar"
                                                    >
                                                        <Link
                                                            href={CriterionController.edit(
                                                                criterion.id,
                                                            )}
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Link>
                                                    </Button>
                                                    <DeleteButton
                                                        action={CriterionController.destroy(
                                                            criterion.id,
                                                        )}
                                                        title={`¿Eliminar el criterio ${criterion.code}?`}
                                                        description="Se quitará de todas las etapas. Las revisiones ya registradas conservan su calificación."
                                                    />
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ))}
            </div>
        </>
    );
}

CriteriaIndex.layout = {
    breadcrumbs: [
        {
            title: 'Criterios de evaluación',
            href: CriterionController.index(),
        },
    ],
};
