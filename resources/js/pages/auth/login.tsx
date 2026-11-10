import { Form, Head } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

type Props = {
    status?: string;
};

export default function Login({ status }: Props) {
    return (
        <>
            <Head title="Iniciar sesión" />

            <div className="grid min-h-svh bg-background lg:grid-cols-[1.1fr_1fr]">
                <aside className="relative hidden overflow-hidden bg-[linear-gradient(160deg,oklch(0.3_0.1_262),oklch(0.5_0.19_260))] p-12 text-white lg:flex lg:flex-col lg:justify-between">
                    <div
                        className="pointer-events-none absolute inset-0 opacity-[0.07]"
                        style={{
                            backgroundImage:
                                'linear-gradient(white 1px, transparent 1px), linear-gradient(90deg, white 1px, transparent 1px)',
                            backgroundSize: '44px 44px',
                        }}
                    />

                    <div className="relative flex items-center gap-4">
                        <div className="flex size-16 items-center justify-center overflow-hidden rounded-2xl bg-white/10 p-2 ring-1 ring-white/20">
                            <AppLogoIcon className="size-full" />
                        </div>
                        <div className="leading-tight">
                            <p className="text-xl font-semibold tracking-wide">
                                UCSS
                            </p>
                            <p className="text-sm text-blue-100/80">
                                Universidad Católica Sedes Sapientiae
                            </p>
                        </div>
                    </div>

                    <div className="relative max-w-xl space-y-6">
                        <div className="h-1 w-16 rounded-full bg-white/70" />
                        <h2 className="text-5xl leading-tight font-semibold tracking-tight">
                            Sistema de Monitoreo de Aulas Digitales
                        </h2>
                        <p className="text-xl text-blue-100/85">
                            Gestión académica institucional
                        </p>
                    </div>

                    <p className="relative text-sm text-blue-100/70">
                        © {new Date().getFullYear()} Universidad Católica Sedes
                        Sapientiae. Uso exclusivo del personal autorizado.
                    </p>
                </aside>

                <main className="flex items-center justify-center p-6 sm:p-10">
                    <div className="w-full max-w-md space-y-10">
                        <div className="flex flex-col items-center gap-3 text-center lg:items-start lg:text-left">
                            <div className="flex size-14 items-center justify-center overflow-hidden rounded-2xl bg-muted p-2 lg:hidden">
                                <AppLogoIcon className="size-full" />
                            </div>
                            <div className="space-y-1.5">
                                <h1 className="text-4xl font-semibold tracking-tight">
                                    Bienvenido de nuevo
                                </h1>
                                <p className="text-base text-muted-foreground">
                                    Ingresa tus credenciales para acceder al
                                    sistema.
                                </p>
                            </div>
                        </div>

                        {status && (
                            <div className="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-center text-sm font-medium text-green-700 dark:border-green-900 dark:bg-green-950 dark:text-green-400">
                                {status}
                            </div>
                        )}

                        <Form
                            {...store.form()}
                            resetOnSuccess={['password']}
                            className="flex flex-col gap-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="email" className="text-base">
                                            Correo electrónico
                                        </Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            name="email"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="email"
                                            placeholder="usuario@ucss.edu.pe"
                                            className="h-12 text-base"
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password" className="text-base">
                                            Contraseña
                                        </Label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            placeholder="Tu contraseña"
                                            className="h-12 text-base"
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="flex items-center space-x-3">
                                        <Checkbox
                                            id="remember"
                                            name="remember"
                                            tabIndex={3}
                                        />
                                        <Label
                                            htmlFor="remember"
                                            className="text-base font-normal"
                                        >
                                            Mantener sesión iniciada
                                        </Label>
                                    </div>

                                    <Button
                                        type="submit"
                                        size="lg"
                                        className="h-12 text-base w-full"
                                        tabIndex={4}
                                        disabled={processing}
                                        data-test="login-button"
                                    >
                                        {processing && <Spinner />}
                                        Iniciar sesión
                                    </Button>
                                </>
                            )}
                        </Form>
                    </div>
                </main>
            </div>
        </>
    );
}
