<?php

namespace App\Actions\Moodle;

use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use SensitiveParameter;

/**
 * Browses the Aula Digital (Moodle) like the reviewer's own browser does:
 * signs in through /login/index.php and keeps the session cookies to open the
 * course pages. The password is only sent to Moodle; it is never stored.
 *
 * Connection failures and server errors are retried up to 3 times; after that
 * the work stops and a MoodleException explains what happened.
 */
class MoodleWebSession
{
    /**
     * Attempts used by the last request.
     */
    public int $attempts = 0;

    /**
     * Sign in and return the session cookies plus the name Moodle shows for the user.
     *
     * @return array{cookies: array<int, array<string, mixed>>, fullname: string|null}
     */
    public function login(string $username, #[SensitiveParameter] string $password): array
    {
        $jar = new CookieJar;

        $loginPage = $this->request('get', '/login/index.php', $jar)->body();
        $loginToken = $this->match('/name="logintoken"\s+value="([^"]*)"/', $loginPage);

        if (! str_contains($loginPage, 'id="login"')) {
            throw new MoodleException('No se encontró el formulario de inicio de sesión del Aula Digital.', $this->attempts, 'login_form_missing');
        }

        $page = $this->request('post', '/login/index.php', $jar, [
            'anchor' => '',
            'logintoken' => $loginToken ?? '',
            'username' => $username,
            'password' => $password,
        ])->body();

        if (! $this->isSignedIn($page)) {
            throw new MoodleException(
                str_contains($page, 'loginerrormessage')
                    ? 'Usuario o contraseña de Moodle incorrectos.'
                    : 'Moodle no permitió iniciar sesión con esta cuenta.',
                $this->attempts,
                'invalidlogin',
            );
        }

        return ['cookies' => $jar->toArray(), 'fullname' => $this->fullname($page)];
    }

    /**
     * Open a page of the Aula Digital with a saved session.
     *
     * @param  array<int, array<string, mixed>>  $cookies
     * @return array{html: string, cookies: array<int, array<string, mixed>>}
     */
    public function page(string $path, array $cookies): array
    {
        $jar = new CookieJar(false, array_map(fn (array $cookie): SetCookie => new SetCookie($cookie), $cookies));

        $html = $this->request('get', $path, $jar)->body();

        if (! $this->isSignedIn($html) && str_contains($html, 'name="logintoken"')) {
            throw new MoodleException('Tu sesión del Aula Digital venció. Vuelve a conectar tu cuenta de Moodle.', $this->attempts, 'session_expired');
        }

        return ['html' => $html, 'cookies' => $jar->toArray()];
    }

    /**
     * @param  array<string, string>  $form
     */
    private function request(string $method, string $path, CookieJar $jar, #[SensitiveParameter] array $form = []): Response
    {
        $url = (string) config('monitoring.moodle.url');
        $maxAttempts = max(1, (int) config('monitoring.moodle.attempts', 3));

        if ($url === '') {
            throw new MoodleException('Moodle no está configurado: falta MOODLE_URL en el archivo .env.', 0, 'not_configured');
        }

        $this->attempts = 0;
        $lastError = '';

        while ($this->attempts < $maxAttempts) {
            $this->attempts++;

            try {
                $client = Http::withOptions(['cookies' => $jar, 'allow_redirects' => ['max' => 10, 'referer' => true]])
                    ->withUserAgent('Mozilla/5.0 (compatible; MonitoreoAulasUCSS/1.0)')
                    ->withHeaders(['Accept-Language' => 'es'])
                    ->timeout((int) config('monitoring.moodle.timeout', 20));

                $response = $method === 'post'
                    ? $client->asForm()->withHeaders(['Referer' => "{$url}/login/index.php"])->post($url.$path, $form)
                    : $client->get($url.$path);
            } catch (ConnectionException) {
                $lastError = 'No se pudo conectar con el Aula Digital.';
                $this->logAttempt($path, $lastError);
                $this->pause($maxAttempts);

                continue;
            }

            if ($response->serverError()) {
                $lastError = "El Aula Digital respondió con un error del servidor (HTTP {$response->status()}).";
                $this->logAttempt($path, $lastError);
                $this->pause($maxAttempts);

                continue;
            }

            if ($response->failed()) {
                throw new MoodleException("El Aula Digital rechazó la solicitud (HTTP {$response->status()}).", $this->attempts, 'http_'.$response->status());
            }

            return $response;
        }

        throw new MoodleException(
            "Se intentó {$this->attempts} veces y el Aula Digital no respondió. Último error: {$lastError}",
            $this->attempts,
            'unreachable',
        );
    }

    /**
     * Signed-in pages always include the logout link with the session key.
     */
    private function isSignedIn(string $html): bool
    {
        return str_contains($html, 'login/logout.php?sesskey=');
    }

    private function fullname(string $html): ?string
    {
        $name = $this->match('/<span class="usertext[^"]*">([^<]+)<\/span>/', $html);

        return $name === null ? null : trim(html_entity_decode($name, ENT_QUOTES | ENT_HTML5));
    }

    private function match(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $matches) === 1 ? $matches[1] : null;
    }

    private function logAttempt(string $path, string $error): void
    {
        Log::warning('Aula Digital request attempt failed', [
            'path' => strtok($path, '?'),
            'attempt' => $this->attempts,
            'error' => $error,
        ]);
    }

    /**
     * Wait a little longer after each failed attempt; never after the last one.
     */
    private function pause(int $maxAttempts): void
    {
        if ($this->attempts < $maxAttempts) {
            Sleep::for($this->attempts)->seconds();
        }
    }
}
