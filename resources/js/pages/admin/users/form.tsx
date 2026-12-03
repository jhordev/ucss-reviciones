import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import PageHeader from '@/components/admin/page-header';
import ToggleField from '@/components/admin/toggle-field';
import PasswordInput from '@/components/password-input';
import { Input } from '@/components/ui/input';
import type { ManagedUser, Option } from '@/types';

type CampusOption = {
    id: number;
    name: string;
    programs: { id: number; name: string }[];
};

export default function UserForm({
    user,
    roles,
    campuses,
}: {
    user: ManagedUser | null;
    roles: Option[];
    campuses: CampusOption[];
}) {
    const title = user ? 'Editar usuario' : 'Nuevo usuario';
    const [role, setRole] = useState<string>(user?.role ?? 'reviewer');
    const [campusId, setCampusId] = useState<string>(
        user?.coordinated_campus_id ? String(user.coordinated_campus_id) : '',
    );
    const programs =
        campuses.find((campus) => String(campus.id) === campusId)?.programs ??
        [];

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <PageHeader title={title} />
                <Form
                    {...(user
                        ? UserController.update.form(user.id)
                        : UserController.store.form())}
                    resetOnSuccess={['password', 'password_confirmation']}
                    className="grid gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="name"
                                    label="Nombre completo"
                                    error={errors.name}
                                    required
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={user?.name}
                                        required
                                        autoComplete="off"
                                    />
                                </FormField>
                                <FormField
                                    id="email"
                                    label="Correo electrónico"
                                    error={errors.email}
                                    required
                                >
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        defaultValue={user?.email}
                                        required
                                        autoComplete="off"
                                    />
                                </FormField>
                            </div>
                            <FormField
                                id="role"
                                label="Rol"
                                error={errors.role}
                                required
                                className="sm:max-w-xs"
                            >
                                <NativeSelect
                                    id="role"
                                    name="role"
                                    value={role}
                                    onChange={(event) =>
                                        setRole(event.target.value)
                                    }
                                >
                                    {roles.map((role) => (
                                        <option
                                            key={role.value}
                                            value={role.value}
                                        >
                                            {role.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            {role === 'coordinator' && (
                                <div className="grid gap-5 rounded-lg border p-4 sm:grid-cols-2">
                                    <p className="text-sm text-muted-foreground sm:col-span-2">
                                        El coordinador de filial ve los
                                        indicadores y los informes de las aulas
                                        de su programa en su sede. No realiza
                                        revisiones.
                                    </p>
                                    <FormField
                                        id="coordinated_campus_id"
                                        label="Sede (filial)"
                                        error={errors.coordinated_campus_id}
                                        required
                                    >
                                        <NativeSelect
                                            id="coordinated_campus_id"
                                            name="coordinated_campus_id"
                                            value={campusId}
                                            onChange={(event) =>
                                                setCampusId(event.target.value)
                                            }
                                            required
                                        >
                                            <option value="">
                                                Elegir sede
                                            </option>
                                            {campuses.map((campus) => (
                                                <option
                                                    key={campus.id}
                                                    value={campus.id}
                                                >
                                                    {campus.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="coordinated_program_id"
                                        label="Programa que coordina"
                                        error={errors.coordinated_program_id}
                                        required
                                    >
                                        <NativeSelect
                                            key={campusId}
                                            id="coordinated_program_id"
                                            name="coordinated_program_id"
                                            defaultValue={
                                                user?.coordinated_program_id ??
                                                ''
                                            }
                                            disabled={campusId === ''}
                                            required
                                        >
                                            <option value="">
                                                Elegir programa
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
                                </div>
                            )}
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="password"
                                    label="Contraseña"
                                    error={errors.password}
                                    required={!user}
                                    hint={
                                        user
                                            ? 'Déjala en blanco para mantener la actual.'
                                            : undefined
                                    }
                                >
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        autoComplete="new-password"
                                        required={!user}
                                    />
                                </FormField>
                                <FormField
                                    id="password_confirmation"
                                    label="Confirmar contraseña"
                                    error={errors.password_confirmation}
                                    required={!user}
                                >
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        autoComplete="new-password"
                                        required={!user}
                                    />
                                </FormField>
                            </div>
                            <ToggleField
                                name="is_active"
                                label="Cuenta activa"
                                description="Las cuentas inactivas no pueden iniciar sesión."
                                defaultChecked={user?.is_active ?? true}
                            />
                            <FormActions
                                cancelHref={UserController.index()}
                                processing={processing}
                            />
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

UserForm.layout = {
    breadcrumbs: [
        { title: 'Usuarios', href: UserController.index() },
        { title: 'Formulario', href: UserController.create() },
    ],
};
