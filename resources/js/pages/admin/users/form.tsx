import { Form, Head } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import FormActions from '@/components/admin/form-actions';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import PageHeader from '@/components/admin/page-header';
import ToggleField from '@/components/admin/toggle-field';
import PasswordInput from '@/components/password-input';
import { Input } from '@/components/ui/input';
import type { ManagedUser, Option } from '@/types';

export default function UserForm({
    user,
    roles,
}: {
    user: ManagedUser | null;
    roles: Option[];
}) {
    const title = user ? 'Editar usuario' : 'Nuevo usuario';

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
                                    defaultValue={user?.role ?? 'reviewer'}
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
