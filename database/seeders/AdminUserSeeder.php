<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Create (or keep) the default administrator account.
     */
    public function run(): void
    {
        $admin = config('monitoring.admin');

        if (blank($admin['password'])) {
            throw new RuntimeException('Define ADMIN_PASSWORD en el archivo .env antes de ejecutar el seeder.');
        }

        $user = User::firstOrNew(['email' => $admin['email']]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => $admin['name'],
                'password' => $admin['password'],
                'email_verified_at' => now(),
            ]);
        }

        $user->forceFill([
            'role' => Role::Admin,
            'is_active' => true,
        ])->save();
    }
}
