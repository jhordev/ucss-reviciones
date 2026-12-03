import { Form, Head } from '@inertiajs/react';
import {
    CheckCircle2,
    ExternalLink,
    KeyRound,
    LogIn,
    Send,
    Unplug,
} from 'lucide-react';
import GoogleMailAccountController from '@/actions/App/Http/Controllers/Settings/GoogleMailAccountController';
import MailSettingController from '@/actions/App/Http/Controllers/Settings/MailSettingController';
import FormField from '@/components/admin/form-field';
import NativeSelect from '@/components/admin/native-select';
import Textarea from '@/components/admin/textarea';
import ToggleField from '@/components/admin/toggle-field';
import Heading from '@/components/heading';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';

type Settings = {
    driver: 'smtp' | 'google';
    host: string;
    port: number;
    encryption: 'tls' | 'ssl';
    username: string;
    from_name: string;
    reply_to: string | null;
    subject_template: string;
    body_template: string;
    is_active: boolean;
    has_password: boolean;
    updated_at: string | null;
};

export default function MailSettings({
    settings,
    defaults,
    placeholders,
    testEmail,
    google,
}: {
    settings: Settings | null;
    defaults: {
        host: string;
        port: number;
        encryption: string;
        from_name: string;
        subject_template: string;
        body_template: string;
    };
    placeholders: { key: string; label: string }[];
    testEmail: string;
    google: { available: boolean; redirectUri: string };
}) {
    const usesGoogle = settings?.driver === 'google';

    return (
        <>
            <Head title="Correo de envío" />

            <h1 className="sr-only">Correo de envío</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Correo de envío"
                    description="La cuenta con la que envías a los docentes los informes de las revisiones que realizas. Cada revisor configura la suya."
                />

                {usesGoogle ? (
                    <GoogleConnected email={settings.username} />
                ) : google.available ? (
                    <GoogleConnect redirectUri={google.redirectUri} />
                ) : (
                    <GooglePending />
                )}

                {!usesGoogle && (
                    <p className="text-sm font-medium text-muted-foreground">
                        O bien, con una contraseña de aplicación:
                    </p>
                )}

                {!usesGoogle && (
                    <Alert>
                        <KeyRound />
                        <AlertTitle>
                            Usa una contraseña de aplicación de Google
                        </AlertTitle>
                        <AlertDescription>
                            <ol className="list-decimal space-y-0.5 pl-4">
                                <li>
                                    Activa la verificación en dos pasos en tu
                                    cuenta de Google (Seguridad).
                                </li>
                                <li>
                                    Entra a{' '}
                                    <a
                                        href="https://myaccount.google.com/apppasswords"
                                        target="_blank"
                                        rel="noreferrer"
                                        className="font-medium underline"
                                    >
                                        myaccount.google.com/apppasswords
                                    </a>
                                    , crea una con el nombre «Monitoreo» y copia
                                    las 16 letras.
                                </li>
                                <li>
                                    Pégala abajo. La contraseña normal del
                                    correo no funciona: Gmail la rechaza.
                                </li>
                            </ol>
                        </AlertDescription>
                    </Alert>
                )}

                <Form
                    {...MailSettingController.update.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-2">
                                {!usesGoogle && (
                                    <>
                                        <FormField
                                            id="username"
                                            label="Correo de Gmail"
                                            error={errors.username}
                                            required
                                        >
                                            <Input
                                                id="username"
                                                name="username"
                                                type="email"
                                                defaultValue={
                                                    settings?.username
                                                }
                                                placeholder="tu.correo@gmail.com"
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            id="password"
                                            label="Contraseña de aplicación"
                                            error={errors.password}
                                            required={!settings?.has_password}
                                            hint={
                                                settings?.has_password
                                                    ? 'Ya hay una guardada (cifrada). Déjalo vacío para conservarla.'
                                                    : '16 letras; los espacios se quitan solos.'
                                            }
                                        >
                                            <Input
                                                id="password"
                                                name="password"
                                                type="password"
                                                autoComplete="new-password"
                                                placeholder={
                                                    settings?.has_password
                                                        ? '••••••••••••••••'
                                                        : 'abcd efgh ijkl mnop'
                                                }
                                                required={
                                                    !settings?.has_password
                                                }
                                            />
                                        </FormField>
                                    </>
                                )}
                                <FormField
                                    id="from_name"
                                    label="Nombre del remitente"
                                    error={errors.from_name}
                                    required
                                    hint="Es el nombre que verá el docente en su bandeja."
                                >
                                    <Input
                                        id="from_name"
                                        name="from_name"
                                        defaultValue={
                                            settings?.from_name ??
                                            defaults.from_name
                                        }
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="reply_to"
                                    label="Responder a (opcional)"
                                    error={errors.reply_to}
                                    hint="Si los docentes deben responder a otro correo."
                                >
                                    <Input
                                        id="reply_to"
                                        name="reply_to"
                                        type="email"
                                        defaultValue={settings?.reply_to ?? ''}
                                    />
                                </FormField>
                            </div>

                            {!usesGoogle && (
                                <details className="rounded-lg border p-3 text-sm">
                                    <summary className="cursor-pointer font-medium">
                                        Servidor SMTP (avanzado)
                                    </summary>
                                    <div className="mt-4 grid gap-5 sm:grid-cols-[1fr_7rem_10rem]">
                                        <FormField
                                            id="host"
                                            label="Servidor"
                                            error={errors.host}
                                            required
                                        >
                                            <Input
                                                id="host"
                                                name="host"
                                                defaultValue={
                                                    settings?.host ??
                                                    defaults.host
                                                }
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            id="port"
                                            label="Puerto"
                                            error={errors.port}
                                            required
                                        >
                                            <Input
                                                id="port"
                                                name="port"
                                                type="number"
                                                defaultValue={
                                                    settings?.port ??
                                                    defaults.port
                                                }
                                                required
                                            />
                                        </FormField>
                                        <FormField
                                            id="encryption"
                                            label="Seguridad"
                                            error={errors.encryption}
                                            required
                                        >
                                            <NativeSelect
                                                id="encryption"
                                                name="encryption"
                                                defaultValue={
                                                    settings?.encryption ??
                                                    defaults.encryption
                                                }
                                            >
                                                <option value="tls">
                                                    STARTTLS (587)
                                                </option>
                                                <option value="ssl">
                                                    SSL (465)
                                                </option>
                                            </NativeSelect>
                                        </FormField>
                                    </div>
                                </details>
                            )}

                            <ToggleField
                                name="is_active"
                                label="Envío de correos activado"
                                description="Desactívalo para impedir envíos sin borrar tu configuración."
                                defaultChecked={settings?.is_active ?? true}
                            />

                            <Separator />

                            <Heading
                                variant="small"
                                title="Mensaje para el docente"
                                description="El informe de la revisión se adjunta en PDF. Puedes usar estas variables en el asunto y el mensaje:"
                            />
                            <div className="-mt-3 flex flex-wrap gap-1.5">
                                {placeholders.map((item) => (
                                    <code
                                        key={item.key}
                                        className="rounded bg-muted px-1.5 py-0.5 text-xs"
                                    >
                                        {item.key}
                                        <span className="ml-1 font-sans text-muted-foreground">
                                            {item.label}
                                        </span>
                                    </code>
                                ))}
                            </div>

                            <FormField
                                id="subject_template"
                                label="Asunto"
                                error={errors.subject_template}
                                required
                            >
                                <Input
                                    id="subject_template"
                                    name="subject_template"
                                    defaultValue={
                                        settings?.subject_template ??
                                        defaults.subject_template
                                    }
                                    required
                                />
                            </FormField>
                            <FormField
                                id="body_template"
                                label="Mensaje"
                                error={errors.body_template}
                                required
                            >
                                <Textarea
                                    id="body_template"
                                    name="body_template"
                                    rows={12}
                                    defaultValue={
                                        settings?.body_template ??
                                        defaults.body_template
                                    }
                                    required
                                />
                            </FormField>

                            <div className="flex items-center gap-4">
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Guardando...' : 'Guardar'}
                                </Button>
                                {settings?.updated_at && (
                                    <p className="text-xs text-muted-foreground">
                                        Última modificación:{' '}
                                        {new Date(
                                            settings.updated_at,
                                        ).toLocaleString('es-PE')}
                                    </p>
                                )}
                            </div>
                        </>
                    )}
                </Form>

                <Separator />

                <Heading
                    variant="small"
                    title="Probar el envío"
                    description="Envía un mensaje corto con tu cuenta guardada para confirmar que Google acepta el envío."
                />
                <Form
                    {...MailSettingController.test.form()}
                    options={{ preserveScroll: true }}
                    className="flex flex-col gap-3 sm:flex-row sm:items-start"
                >
                    {({ errors, processing }) => (
                        <>
                            <FormField
                                id="test_email"
                                label="Enviar la prueba a"
                                error={errors.email}
                                className="flex-1"
                            >
                                <Input
                                    id="test_email"
                                    name="email"
                                    type="email"
                                    defaultValue={testEmail}
                                    required
                                />
                            </FormField>
                            <Button
                                type="submit"
                                variant="outline"
                                className="sm:mt-[1.375rem]"
                                disabled={processing || !settings}
                            >
                                <Send />
                                {processing ? 'Enviando...' : 'Enviar prueba'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function GoogleConnected({ email }: { email: string }) {
    return (
        <Alert>
            <CheckCircle2 />
            <AlertTitle>Conectado con Google: {email}</AlertTitle>
            <AlertDescription>
                <p>
                    Los informes se envían desde esta cuenta con el permiso
                    «Enviar correo en tu nombre». El sistema no puede leer tu
                    correo.
                </p>
                <Form
                    {...GoogleMailAccountController.disconnect.form()}
                    options={{ preserveScroll: true }}
                    className="mt-2"
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            variant="outline"
                            size="sm"
                            disabled={processing}
                        >
                            <Unplug />
                            Desconectar
                        </Button>
                    )}
                </Form>
            </AlertDescription>
        </Alert>
    );
}

function GooglePending() {
    return (
        <div className="space-y-2 rounded-lg border border-dashed p-4">
            <h3 className="font-medium">
                Iniciar sesión con Google (para el correo institucional)
            </h3>
            <p className="text-sm text-muted-foreground">
                Aún no está disponible: falta registrar las credenciales de
                Google del sistema (GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET en
                el archivo .env del servidor). Cuando estén, aquí aparecerá el
                botón «Abrir Google».
            </p>
            <Button variant="outline" disabled>
                <LogIn />
                Abrir Google
            </Button>
        </div>
    );
}

function GoogleConnect({ redirectUri }: { redirectUri: string }) {
    return (
        <div className="space-y-4 rounded-lg border p-4">
            <div>
                <h3 className="font-medium">
                    Iniciar sesión con Google (recomendado para el correo
                    institucional)
                </h3>
                <p className="text-sm text-muted-foreground">
                    No necesitas contraseña de aplicación. Funciona con tu
                    cuenta @ucss.edu.pe si la universidad permite esta
                    aplicación.
                </p>
            </div>
            <ol className="list-decimal space-y-1 pl-5 text-sm">
                <li>
                    Pulsa <strong>Abrir Google</strong>, elige tu cuenta y
                    acepta el permiso «Enviar correo electrónico en tu nombre».
                </li>
                <li>
                    Google te llevará a una página que <strong>no carga</strong>{' '}
                    ({redirectUri}/?…). Es normal: copia la dirección completa
                    de la barra del navegador.
                </li>
                <li>Pégala abajo y pulsa Conectar.</li>
            </ol>
            <Button variant="outline" asChild>
                <a
                    href={GoogleMailAccountController.redirect.url()}
                    target="_blank"
                    rel="noreferrer"
                >
                    <LogIn />
                    Abrir Google
                    <ExternalLink className="size-3.5" />
                </a>
            </Button>
            <Form
                {...GoogleMailAccountController.connect.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
                className="flex flex-col gap-3 sm:flex-row sm:items-start"
            >
                {({ errors, processing }) => (
                    <>
                        <FormField
                            id="callback_url"
                            label="Dirección copiada"
                            error={errors.callback_url}
                            className="flex-1"
                        >
                            <Input
                                id="callback_url"
                                name="callback_url"
                                placeholder={`${redirectUri}/?state=…&code=…`}
                                autoComplete="off"
                                required
                            />
                        </FormField>
                        <Button
                            type="submit"
                            className="sm:mt-[1.375rem]"
                            disabled={processing}
                        >
                            {processing ? 'Conectando...' : 'Conectar'}
                        </Button>
                    </>
                )}
            </Form>
        </div>
    );
}

MailSettings.layout = {
    breadcrumbs: [
        { title: 'Correo de envío', href: MailSettingController.edit() },
    ],
};
