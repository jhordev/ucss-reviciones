import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import RatingScaleController from '@/actions/App/Http/Controllers/Admin/RatingScaleController';
import ActiveBadge from '@/components/admin/active-badge';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import PageHeader from '@/components/admin/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { RatingScale } from '@/types';

export default function RatingScalesIndex({
    scales,
}: {
    scales: RatingScale[];
}) {
    return (
        <>
            <Head title="Escalas de calificación" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Escalas de calificación"
                    description="Opciones de respuesta de cada criterio y el puntaje que vale cada una."
                    actions={
                        <Button asChild>
                            <Link href={RatingScaleController.create()}>
                                <Plus /> Nueva escala
                            </Link>
                        </Button>
                    }
                />
                <DataTable
                    rows={scales}
                    columns={[
                        {
                            header: 'Nombre',
                            cell: (row) => (
                                <div className="grid gap-0.5">
                                    <span className="font-medium">
                                        {row.name}
                                    </span>
                                    {row.description && (
                                        <span className="text-xs text-muted-foreground">
                                            {row.description}
                                        </span>
                                    )}
                                </div>
                            ),
                        },
                        {
                            header: 'Opciones',
                            cell: (row) => (
                                <div className="flex flex-wrap gap-1">
                                    {row.options.map((option) => (
                                        <Badge
                                            key={option.id}
                                            variant="outline"
                                            className="font-normal"
                                        >
                                            {option.label}
                                            <span className="text-muted-foreground">
                                                = {option.value}
                                            </span>
                                        </Badge>
                                    ))}
                                </div>
                            ),
                        },
                        {
                            header: 'Criterios',
                            cell: (row) => row.criteria_count,
                        },
                        {
                            header: 'Estado',
                            cell: (row) => (
                                <ActiveBadge active={row.is_active} />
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
                                            href={RatingScaleController.edit(
                                                row.id,
                                            )}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={RatingScaleController.destroy(
                                            row.id,
                                        )}
                                        title={`¿Eliminar la escala ${row.name}?`}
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

RatingScalesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Escalas de calificación',
            href: RatingScaleController.index(),
        },
    ],
};
