<?php

namespace App\Actions\Moodle;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use SensitiveParameter;

/**
 * Talks to the Moodle REST web service.
 *
 * Used with the optional institutional token (MOODLE_TOKEN). Reviewers who
 * connect their own account are served through MoodleWebSession instead.
 *
 * Connection failures and server errors are retried up to the configured number
 * of attempts (3); after that the call stops and a MoodleException is thrown.
 * Errors reported by Moodle itself (wrong password, invalid token, missing
 * course...) are not retried because repeating them cannot succeed.
 */
class CallMoodleWebService
{
    /**
     * Attempts used by the last request.
     */
    public int $attempts = 0;

    /**
     * Call a web service function.
     *
     * @param  array<string, mixed>  $parameters
     * @return array<mixed>
     */
    public function handle(string $function, array $parameters = [], #[SensitiveParameter] ?string $token = null): array
    {
        $token ??= (string) config('monitoring.moodle.token');

        if ($token === '') {
            throw new MoodleException('No hay acceso a Moodle: conecta tu cuenta del Aula Digital (o registra MOODLE_TOKEN en el archivo .env).', 0, 'not_configured');
        }

        $response = $this->send('/webservice/rest/server.php', [
            'wstoken' => $token,
            'wsfunction' => $function,
            'moodlewsrestformat' => 'json',
            ...$parameters,
        ], $function);

        return $this->decode($response);
    }

    /**
     * POST to Moodle retrying connection and server failures.
     *
     * @param  array<string, mixed>  $payload
     */
    private function send(string $path, #[SensitiveParameter] array $payload, string $operation): Response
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
                $response = Http::asForm()
                    ->acceptJson()
                    ->timeout((int) config('monitoring.moodle.timeout', 20))
                    ->post($url.$path, $payload);
            } catch (ConnectionException) {
                $lastError = 'No se pudo conectar con Moodle.';
                $this->logAttempt($operation, $lastError);
                $this->pause($maxAttempts);

                continue;
            }

            if ($response->serverError()) {
                $lastError = "Moodle respondió con un error del servidor (HTTP {$response->status()}).";
                $this->logAttempt($operation, $lastError);
                $this->pause($maxAttempts);

                continue;
            }

            if ($response->failed()) {
                throw new MoodleException("Moodle rechazó la solicitud (HTTP {$response->status()}).", $this->attempts, 'http_'.$response->status());
            }

            return $response;
        }

        throw new MoodleException(
            "Se intentó {$this->attempts} veces y Moodle no respondió. Último error: {$lastError}",
            $this->attempts,
            'unreachable',
        );
    }

    /**
     * @return array<mixed>
     */
    private function decode(Response $response): array
    {
        $data = $response->json();

        if (! is_array($data)) {
            throw new MoodleException('Moodle devolvió una respuesta que no se pudo leer.', $this->attempts, 'invalid_response');
        }

        if (isset($data['exception'])) {
            $code = is_string($data['errorcode'] ?? null) ? $data['errorcode'] : 'moodle_exception';
            $message = is_string($data['message'] ?? null) ? $data['message'] : 'Error desconocido.';

            throw new MoodleException($this->explain($code, $message), $this->attempts, $code);
        }

        return $data;
    }

    /**
     * Friendly messages for the most common web service errors.
     */
    private function explain(string $code, string $message): string
    {
        return match ($code) {
            'invalidtoken' => 'El token institucional de Moodle (MOODLE_TOKEN) no es válido.',
            'accessexception', 'requireloginerror', 'nopermissions' => 'Tu cuenta de Moodle no tiene permiso para ver esta información del curso.',
            'invalidrecord', 'invalidcourseid' => 'El curso no existe en Moodle. Revisa el ID o el enlace del aula.',
            'servicenotavailable' => 'El servicio web no está habilitado para esta cuenta en Moodle.',
            default => "Moodle devolvió un error: {$message}",
        };
    }

    private function logAttempt(string $operation, string $error): void
    {
        Log::warning('Moodle request attempt failed', [
            'operation' => $operation,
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
