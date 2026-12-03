import { Head, Link } from '@inertiajs/react';
import { FileSpreadsheet, Pencil, Plus } from 'lucide-react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ReportController from '@/actions/App/Http/Controllers/Reviews/ReportController';
import ActiveBadge from '@/components/admin/active-badge';
import DataTable from '@/components/admin/data-table';
import DeleteButton from '@/components/admin/delete-button';
import ListFilters from '@/components/admin/list-filters';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { ManagedUser, Option, Paginated } from '@/types';

export default function UsersIndex({
    users,
    roles,
    filters,
}: {
    users: Paginated<ManagedUser>;
    roles: Option[];
    filters: { search: string };
}) {
    const roleLabel = (value: string) =>
        roles.find((role) => role.value === value)?.label ?? value;

    return (
        <>
            <Head title="Usuarios" />
            <div className="flex flex-col gap-6 p-4">
                <PageHeader
                    title="Usuarios"
                    description="Administradores, revisores académicos y docentes con acceso al sistema."
                    actions={
                        <Button asChild>
                            <Link href={UserController.create()}>
                                <Plus /> Nuevo usuario
                            </Link>
                        </Button>
                    }
                />
                <ListFilters
                    search={filters.search}
                    placeholder="Buscar por nombre o correo"
                />
                <DataTable
                    rows={users.data}
                    columns={[
                        {
                            header: 'Nombre',
                            cell: (row) => (
                                <span className="font-medium">{row.name}</span>
                            ),
                        },
                        { header: 'Correo', cell: (row) => row.email },
                        {
                            header: 'Rol',
                            cell: (row) => (
                                <Badge
                                    variant={
                                        row.role === 'admin'
                                            ? 'default'
                                            : 'outline'
                                    }
                                >
                                    {roleLabel(row.role)}
                                </Badge>
                            ),
                        },
                        {
                            header: 'Sedes',
                            cell: (row) =>
                                row.role === 'coordinator' ? (
                                    row.coordinated_program ? (
                                        <div className="grid gap-0.5">
                                            <span>
                                                {row.coordinated_program.name}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {row.coordinated_campus?.name}
                                            </span>
                                        </div>
                                    ) : (
                                        <span className="text-muted-foreground">
                                            Sin asignar
                                        </span>
                                    )
                                ) : row.role !== 'reviewer' ? (
                                    <span className="text-muted-foreground">
                                        —
                                    </span>
                                ) : row.campuses && row.campuses.length > 0 ? (
                                    <div className="flex flex-wrap gap-1">
                                        {row.campuses.map((campus) => (
                                            <Badge
                                                key={campus.id}
                                                variant="secondary"
                                            >
                                                {campus.name}
                                            </Badge>
                                        ))}
                                    </div>
                                ) : (
                                    <span className="text-muted-foreground">
                                        Sin sede
                                    </span>
                                ),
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
                                    {row.role === 'reviewer' && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            asChild
                                            aria-label="Exportar sus revisiones a Excel"
                                            title="Exportar sus revisiones a Excel (formato del formulario, semestre activo)"
                                        >
                                            <a
                                                href={
                                                    ReportController.responses({
                                                        query: {
                                                            reviewer: row.id,
                                                        },
                                                    }).url
                                                }
                                            >
                                                <FileSpreadsheet className="size-4" />
                                            </a>
                                        </Button>
                                    )}
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label="Editar"
                                    >
                                        <Link
                                            href={UserController.edit(row.id)}
                                        >
                                            <Pencil className="size-4" />
                                        </Link>
                                    </Button>
                                    <DeleteButton
                                        action={UserController.destroy(row.id)}
                                        title={`¿Eliminar al usuario ${row.name}?`}
                                        description="Si el usuario ya participó en revisiones, es preferible desactivarlo para conservar el historial."
                                    />
                                </div>
                            ),
                        },
                    ]}
                />
                <Pagination paginator={users} />
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Usuarios', href: UserController.index() }],
};
