<?php

namespace App\Http\Controllers\Reviews;

use App\Actions\Moodle\ConnectMoodleAccount;
use App\Actions\Moodle\MoodleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

/**
 * Personal connection of the reviewer with Moodle.
 *
 * After 3 failed sign-ins the form is blocked for 15 minutes so the Moodle
 * account is not locked by repeated wrong passwords.
 */
class MoodleAccountController extends Controller
{
    public const MAX_FAILED_ATTEMPTS = 3;

    public const LOCK_SECONDS = 900;

    public function store(Request $request, ConnectMoodleAccount $connectMoodleAccount): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $key = "moodle-login:{$user->id}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILED_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors([
                'moodle_password' => 'Se alcanzó el límite de '.self::MAX_FAILED_ATTEMPTS." intentos fallidos. Se detuvo el inicio de sesión para no bloquear tu cuenta de Moodle; vuelve a intentarlo en {$minutes} minuto(s) o revisa tus datos en Moodle.",
            ]);
        }

        $credentials = $request->validate(
            [
                'moodle_username' => ['required', 'string', 'max:255'],
                'moodle_password' => ['required', 'string', 'max:255'],
            ],
            [],
            ['moodle_username' => 'usuario de Moodle', 'moodle_password' => 'contraseña de Moodle'],
        );

        try {
            $connectMoodleAccount->handle($user, trim($credentials['moodle_username']), $credentials['moodle_password']);
        } catch (MoodleException $exception) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            $remaining = RateLimiter::remaining($key, self::MAX_FAILED_ATTEMPTS);

            return back()->withErrors([
                'moodle_password' => $exception->getMessage().($remaining > 0
                    ? " Te quedan {$remaining} intento(s)."
                    : ' Se alcanzó el límite de '.self::MAX_FAILED_ATTEMPTS.' intentos fallidos; el inicio de sesión se detuvo por 15 minutos.'),
            ]);
        }

        RateLimiter::clear($key);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cuenta de Moodle conectada: {$user->moodle_fullname}."]);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->disconnectMoodle();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cuenta de Moodle desconectada.']);

        return back();
    }
}
