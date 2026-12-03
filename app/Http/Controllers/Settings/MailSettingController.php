<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Reports\SendReviewReportEmail;
use App\Http\Controllers\Controller;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Email account (Gmail by default) with which the signed-in reviewer sends the
 * teacher reports of their reviews, and the message that goes with the PDF.
 */
class MailSettingController extends Controller
{
    private const ATTRIBUTES = [
        'username' => 'correo de envío',
        'password' => 'contraseña de aplicación',
        'from_name' => 'nombre del remitente',
        'reply_to' => 'correo de respuesta',
        'subject_template' => 'asunto',
        'body_template' => 'mensaje',
    ];

    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $settings = MailSetting::forUser($user);

        return Inertia::render('settings/mail', [
            'settings' => $settings ? [
                ...$settings->only(['driver', 'host', 'port', 'encryption', 'username', 'from_name', 'reply_to', 'subject_template', 'body_template', 'is_active']),
                'has_password' => filled($settings->getRawOriginal('password')),
                'updated_at' => $settings->updated_at?->toIso8601String(),
            ] : null,
            'defaults' => [
                'host' => 'smtp.gmail.com',
                'port' => 587,
                'encryption' => 'tls',
                'from_name' => $user->name,
                'subject_template' => MailSetting::DEFAULT_SUBJECT,
                'body_template' => MailSetting::DEFAULT_BODY,
            ],
            'placeholders' => collect(MailSetting::PLACEHOLDERS)
                ->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label])
                ->values(),
            'testEmail' => $user->email,
            'google' => [
                'available' => GoogleMailAccountController::isAvailable(),
                'redirectUri' => config('services.google.redirect_uri'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $settings = MailSetting::forUser($user);

        // With Google sign-in only the message and the sender name are edited here.
        if ($settings?->usesGoogle()) {
            $settings->update($request->validate([
                'from_name' => ['required', 'string', 'max:120'],
                'reply_to' => ['nullable', 'email', 'max:255'],
                'subject_template' => ['required', 'string', 'max:255'],
                'body_template' => ['required', 'string', 'max:5000'],
                'is_active' => ['required', 'boolean'],
            ], [], self::ATTRIBUTES));

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Correo de envío guardado.']);

            return to_route('mail-settings.edit');
        }

        $data = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['tls', 'ssl'])],
            'username' => ['required', 'email', 'max:255'],
            'password' => [filled($settings?->getRawOriginal('password')) ? 'nullable' : 'required', 'string', 'max:255'],
            'from_name' => ['required', 'string', 'max:120'],
            'reply_to' => ['nullable', 'email', 'max:255'],
            'subject_template' => ['required', 'string', 'max:255'],
            'body_template' => ['required', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ], [], self::ATTRIBUTES);

        // Google shows app passwords in groups of four letters: the spaces are not part of it.
        if (filled($data['password'] ?? null)) {
            $data['password'] = str_replace(' ', '', $data['password']);
        } else {
            unset($data['password']);
        }

        MailSetting::query()->updateOrCreate(['user_id' => $user->id], [...$data, 'driver' => MailSetting::DRIVER_SMTP]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Correo de envío guardado.']);

        return to_route('mail-settings.edit');
    }

    /**
     * Sends a short message with the saved account to check that it works.
     */
    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']], [], ['email' => 'correo de prueba']);
        $settings = MailSetting::forUser($request->user());

        if ($settings === null || ! $settings->isReady()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Primero conecta o guarda tu correo de envío.']);

            return back();
        }

        try {
            SendReviewReportEmail::mailer($settings)->raw(
                "Prueba de envío del Sistema de Monitoreo de Aulas Digitales.\n\nSi recibes este mensaje, la cuenta {$settings->username} está bien configurada para enviar los informes a los docentes.",
                fn ($message) => $message
                    ->from($settings->username, $settings->from_name)
                    ->to($data['email'])
                    ->subject('Prueba de correo · Monitoreo de Aulas Digitales'),
            );
        } catch (Throwable $exception) {
            Log::warning('Falló el correo de prueba.', ['user_id' => $settings->user_id, 'error' => $exception->getMessage()]);
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se pudo enviar: '.self::explain($exception->getMessage())]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Correo de prueba enviado a {$data['email']}."]);

        return back();
    }

    /**
     * Plain explanation for the usual Gmail errors.
     */
    public static function explain(string $error): string
    {
        return match (true) {
            str_contains($error, 'invalid_grant') => 'El permiso de Google caducó o fue retirado. Vuelve a conectar tu cuenta de Google en «Correo de envío».',
            str_contains($error, 'Gmail API 403') => 'Google no permite que esta cuenta envíe desde el sistema (posible restricción de la universidad o permiso no otorgado). Vuelve a conectar la cuenta o usa una contraseña de aplicación.',
            str_contains($error, 'Gmail API 400') && str_contains($error, 'ailing') => 'Gmail rechazó el mensaje: '.mb_substr($error, 0, 200),
            str_contains($error, '535') || str_contains($error, 'Username and Password not accepted') => 'Gmail rechazó el usuario o la contraseña. Usa una contraseña de aplicación (no la contraseña normal) y verifica que la cuenta tenga activada la verificación en dos pasos.',
            str_contains($error, 'Connection could not be established') || str_contains($error, 'timed out') => 'No se pudo conectar con el servidor SMTP. Revisa el servidor, el puerto y que el servidor tenga salida a internet.',
            default => mb_substr($error, 0, 300),
        };
    }
}
