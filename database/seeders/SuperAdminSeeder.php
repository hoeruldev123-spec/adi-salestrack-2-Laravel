<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeder production: membuat semua role + satu akun ADMIN dari .env
 * (SUPER_ADMIN_EMAIL / SUPER_ADMIN_NAME / SUPER_ADMIN_PASSWORD).
 * Aman dijalankan berulang dan TIDAK mengisi data demo.
 *
 *   php artisan db:seed --class=SuperAdminSeeder --force
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleEnum::cases() as $role) {
            Role::firstOrCreate(['name' => $role->value], ['description' => $role->label()]);
        }

        $email = config('salestrack.super_admin.email');
        $password = config('salestrack.super_admin.password');

        if (! $email || ! $password) {
            throw new RuntimeException('Isi SUPER_ADMIN_EMAIL dan SUPER_ADMIN_PASSWORD di .env terlebih dahulu.');
        }

        if (app()->isProduction() && in_array($password, ['password', 'secret', '12345678'], true)) {
            throw new RuntimeException('SUPER_ADMIN_PASSWORD terlalu lemah untuk production.');
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} sudah ada, tidak diubah.");

            return;
        }

        User::create([
            'name' => config('salestrack.super_admin.name') ?: 'Super Administrator',
            'email' => $email,
            'password' => $password,
            'role_id' => Role::where('name', RoleEnum::ADMIN->value)->value('id'),
            'status' => UserStatus::ACTIVE->value,
        ]);

        $this->command?->info("Admin {$email} dibuat.");
    }
}
