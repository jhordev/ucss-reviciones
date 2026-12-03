<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Mail\Transport\GmailApiTransport;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * "Sign in with Google" for sending the reports with the reviewer's own account
 * (institutional included) without an app password. The system only asks for the
 * gmail.send permission: it can send mail on the reviewer's behalf but never read it.
 *
 * The server has no public domain, so Google sends the browser back to a loopback
 * address (which shows an error page) and the reviewer pastes that address here.
 */
class GoogleMailAccountController extends Controller
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    public const SCOPES = 'openid email https://www.googleapis.com/auth/gmail.send';

    private const SESSION_STATE = 'google_mail_oauth_state';

    public static function isAvailable(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * Opens the Google consent screen.
     */
    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(self::isAvailable(), 404);

        $state = Str::random(40);
        $request->session()->put(self::SESSION_STATE, $state);

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'false',
            'login_hint' => $request->user()?->email,
            'state' => $state,
        ]));
    }

    /**
     * Receives the address Google returned to (or just its code) and stores the authorization.
     */
    public function connect(Request $request): RedirectResponse
    {
        abort_unless(self::isAvailable(), 404);

        $data = $request->validate(['callback_url' => ['required', 'string', 'max:4000']], [], ['callback_url' => 'dirección copiada']);
        [$code, $state, $error] = $this->parseCallback($data['callback_url']);

        if ($error !== null) {
            $this->fail($error === 'access_denied'
                ? 'No se otorgó el permiso en Google. Si la cuenta es institucional, es posible que la universidad no permita esta aplicación.'
                : "Google devolvió el error «{$error}».");
        }

        if ($code === null) {
            $this->fail('No se encontró el código de autorización. Copia la dirección completa de la barra del navegador.');
        }

        if ($state !== null && ! hash_equals((string) $request->session()->get(self::SESSION_STATE), $state)) {
            $this->fail('Esa dirección corresponde a otro intento. Vuelve a pulsar «Abrir Google» y copia la nueva dirección.');
        }

        try {
            $tokens = Http::asForm()->timeout(30)->post(GmailApiTransport::TOKEN_URL, [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => config('services.google.redirect_uri'),
            ]);

            if ($tokens->failed()) {
                Log::warning('Google rechazó el código de autorización.', ['user_id' => $request->user()?->id, 'error' => $tokens->body()]);

                $this->fail($tokens->json('error') === 'invalid_grant'
                    ? 'El código ya se usó o caducó (dura pocos minutos). Vuelve a pulsar «Abrir Google».'
                    : 'Google rechazó la autorización: '.($tokens->json('error_description') ?? $tokens->json('error') ?? 'error desconocido').'.');
            }

            if (! str_contains((string) $tokens->json('scope'), 'gmail.send')) {
                $this->fail('No marcaste el permiso «Enviar correo electrónico en tu nombre». Vuelve a intentarlo y acéptalo.');
            }

            $refreshToken = $tokens->json('refresh_token');

            if (! is_string($refreshToken) || $refreshToken === '') {
                $this->fail('Google no entregó un permiso permanente. Quita el acceso del sistema en myaccount.google.com/permissions y vuelve a conectar.');
            }

            $email = Http::withToken((string) $tokens->json('access_token'))->timeout(30)->get(self::USERINFO_URL)->json('email');
        } catch (ConnectionException) {
            $this->fail('No se pudo conectar con Google. Revisa que el servidor tenga salida a internet.');
        }

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('No se pudo obtener el correo de la cuenta de Google.');
        }

        /** @var User $user */
        $user = $request->user();
        $settings = MailSetting::forUser($user) ?? new MailSetting([
            'user_id' => $user->id,
            'from_name' => $user->name,
            'subject_template' => MailSetting::DEFAULT_SUBJECT,
            'body_template' => MailSetting::DEFAULT_BODY,
            'is_active' => true,
        ]);

        $settings->fill([
            'driver' => MailSetting::DRIVER_GOOGLE,
            'username' => Str::lower($email),
            'google_refresh_token' => $refreshToken,
        ])->save();

        $request->session()->forget(self::SESSION_STATE);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Cuenta de Google conectada: {$email}."]);

        return to_route('mail-settings.edit');
    }

    /**
     * Revokes the authorization and goes back to the SMTP account (if one was saved).
     */
    public function disconnect(Request $request): RedirectResponse
    {
        $settings = MailSetting::forUser($request->user());

        if ($settings?->usesGoogle()) {
            try {
                Http::asForm()->timeout(15)->post(self::REVOKE_URL, ['token' => $settings->google_refresh_token]);
            } catch (ConnectionException) {
                // The local authorization is removed anyway.
            }

            $settings->fill(['driver' => MailSetting::DRIVER_SMTP, 'google_refresh_token' => null])->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cuenta de Google desconectada.']);

        return to_route('mail-settings.edit');
    }

    /**
     * Code, state and error from a pasted address such as http://localhost/?state=…&code=…,
     * or from a bare code.
     *
     * @return array{0: string|null, 1: string|null, 2: string|null}
     */
    private function parseCallback(string $input): array
    {
        $input = trim($input);

        if (! str_contains($input, '=')) {
            return [$input === '' ? null : urldecode($input), null, null];
        }

        parse_str((string) (parse_url($input, PHP_URL_QUERY) ?? ltrim($input, '?')), $query);

        $value = fn (string $key): ?string => isset($query[$key]) && is_string($query[$key]) && $query[$key] !== '' ? $query[$key] : null;

        return [$value('code'), $value('state'), $value('error')];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['callback_url' => $message]);
    }
}
