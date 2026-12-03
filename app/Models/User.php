<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\Role;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Role $role
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $moodle_username
 * @property array<int, array<string, mixed>>|null $moodle_session
 * @property string|null $moodle_fullname
 * @property CarbonImmutable|null $moodle_connected_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'coordinated_campus_id', 'coordinated_program_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'moodle_session'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, TwoFactorAuthenticatable;

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isReviewer(): bool
    {
        return $this->role === Role::Reviewer;
    }

    /**
     * Program coordinator of a campus: sees the indicators and reports of that program there.
     */
    public function isCoordinator(): bool
    {
        return $this->role === Role::Coordinator;
    }

    /**
     * Program and campus a coordinator is in charge of, e.g. "Ingeniería de Sistemas · Lima".
     */
    public function coordinationLabel(): string
    {
        $this->loadMissing(['coordinatedCampus', 'coordinatedProgram']);
        $program = $this->coordinatedProgram;
        $campus = $this->coordinatedCampus;

        if ($program === null || $campus === null) {
            return 'sin programa asignado';
        }

        return "{$program->name} · {$campus->name}";
    }

    /**
     * @return BelongsTo<Campus, $this>
     */
    public function coordinatedCampus(): BelongsTo
    {
        return $this->belongsTo(Campus::class, 'coordinated_campus_id');
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function coordinatedProgram(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'coordinated_program_id');
    }

    /**
     * The user connected a personal Moodle account (its token is stored encrypted).
     */
    public function hasMoodleAccount(): bool
    {
        return filled($this->moodle_session);
    }

    /**
     * Forget the personal Moodle connection.
     */
    public function disconnectMoodle(): void
    {
        $this->forceFill([
            'moodle_username' => null,
            'moodle_session' => null,
            'moodle_fullname' => null,
            'moodle_connected_at' => null,
        ])->save();
    }

    /**
     * Campuses assigned to this user as reviewer.
     *
     * @return BelongsToMany<Campus, $this>
     */
    public function campuses(): BelongsToMany
    {
        return $this->belongsToMany(Campus::class)->withTimestamps();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => Role::class,
            'is_active' => 'boolean',
            'moodle_session' => 'encrypted:array',
            'moodle_connected_at' => 'datetime',
        ];
    }
}
