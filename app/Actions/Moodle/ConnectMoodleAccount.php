<?php

namespace App\Actions\Moodle;

use App\Models\User;
use SensitiveParameter;

/**
 * Signs in to the Aula Digital (/login/index.php) with the user's own account
 * and keeps the session cookies (encrypted). The password is never stored.
 */
class ConnectMoodleAccount
{
    public function __construct(private MoodleWebSession $session) {}

    public function handle(User $user, string $username, #[SensitiveParameter] string $password): User
    {
        $result = $this->session->login($username, $password);

        $user->forceFill([
            'moodle_username' => $username,
            'moodle_session' => $result['cookies'],
            'moodle_fullname' => $result['fullname'] ?? $username,
            'moodle_connected_at' => now(),
        ])->save();

        return $user;
    }
}
