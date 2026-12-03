<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Email account of a reviewer used to send the teacher reports of their reviews: either an
 * SMTP account (Gmail with an app password) or a Google account authorized by signing in
 * (sent through the Gmail API). One row per user; secrets are stored encrypted with the APP_KEY.
 *
 * @property int $id
 * @property int $user_id
 * @property string $driver
 * @property string $host
 * @property int $port
 * @property string $encryption
 * @property string $username
 * @property string|null $password
 * @property string|null $google_refresh_token
 * @property string $from_name
 * @property string|null $reply_to
 * @property string $subject_template
 * @property string $body_template
 * @property bool $is_active
 */
#[Fillable(['user_id', 'driver', 'google_refresh_token', 'host', 'port', 'encryption', 'username', 'password', 'from_name', 'reply_to', 'subject_template', 'body_template', 'is_active'])]
#[Hidden(['password', 'google_refresh_token'])]
class MailSetting extends Model
{
    use Auditable;

    public const DEFAULT_SUBJECT = 'Informe de monitoreo del aula digital · {curso} · Etapa {etapa}';

    public const DEFAULT_BODY = <<<'TXT'
        Estimado(a) docente {docente}:

        Reciba un cordial saludo. Le hacemos llegar el informe de la {nombre_etapa} (etapa {etapa}) del monitoreo de su aula digital {curso}, sede {sede}, correspondiente al semestre {semestre}.

        Nivel de cumplimiento obtenido: {cumplimiento}.

        En el documento adjunto encontrará el detalle de los criterios evaluados y las observaciones que corresponde subsanar.

        Atentamente,
        {revisor}
        Par observador · Monitoreo de Aulas Digitales
        Universidad Católica Sedes Sapientiae
        TXT;

    /**
     * Variables available in the subject and body templates.
     *
     * @var array<string, string>
     */
    public const PLACEHOLDERS = [
        '{docente}' => 'Nombre del docente',
        '{curso}' => 'Asignatura y sección',
        '{sede}' => 'Sede',
        '{programa}' => 'Programa de estudios',
        '{semestre}' => 'Código del semestre',
        '{etapa}' => 'Número de la etapa',
        '{nombre_etapa}' => 'Nombre de la etapa',
        '{cumplimiento}' => 'Porcentaje de cumplimiento',
        '{revisor}' => 'Par observador',
    ];

    /**
     * Account configured by the given user, if any.
     */
    public static function forUser(User $user): ?self
    {
        return static::query()->where('user_id', $user->id)->first();
    }

    public const DRIVER_SMTP = 'smtp';

    public const DRIVER_GOOGLE = 'google';

    public function usesGoogle(): bool
    {
        return $this->driver === self::DRIVER_GOOGLE;
    }

    /**
     * Whether the account has what it needs to send: the Google authorization or the SMTP password.
     */
    public function isReady(): bool
    {
        return $this->usesGoogle()
            ? filled($this->google_refresh_token)
            : filled($this->password);
    }

    /**
     * Mailer configuration for Mail::build().
     *
     * @return array<string, mixed>
     */
    public function mailerConfig(): array
    {
        if ($this->usesGoogle()) {
            return ['transport' => 'gmail_api', 'refresh_token' => $this->google_refresh_token];
        }

        return [
            'transport' => 'smtp',
            'scheme' => $this->encryption === 'ssl' ? 'smtps' : 'smtp',
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'password' => $this->password,
            'timeout' => 30,
        ];
    }

    /**
     * Replace the template variables with the given values.
     *
     * @param  array<string, string>  $values
     */
    public static function render(string $template, array $values): string
    {
        return strtr($template, $values);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Never write the password, not even encrypted, to the audit log.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function auditableValues(array $values): array
    {
        return array_diff_key($values, array_flip(['password', 'google_refresh_token', 'created_at', 'updated_at']));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'google_refresh_token' => 'encrypted',
            'port' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
