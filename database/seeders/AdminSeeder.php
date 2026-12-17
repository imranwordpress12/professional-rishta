<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Create the single Admin account from explicit environment credentials.
     * Never seeds a production default password.
     */
    public function run(): void
    {
        if (User::query()->where('role', UserRole::Admin)->exists()) {
            return;
        }

        $email = config('matrimonial.admin.initial_email');
        $password = config('matrimonial.admin.initial_password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_INITIAL_EMAIL / ADMIN_INITIAL_PASSWORD not configured; skipping AdminSeeder.');

            return;
        }

        $admin = new User([
            'name' => 'Administrator',
            'email' => strtolower(trim((string) $email)),
            'password' => Hash::make((string) $password),
        ]);
        $admin->role = UserRole::Admin;
        $admin->status = AccountStatus::Active;
        $admin->save();
    }
}
