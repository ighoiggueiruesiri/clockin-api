<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the first admin account. Credentials come from the environment,
 * never from this file:
 *
 *   SEED_ADMIN_STAFF_ID=admin
 *   SEED_ADMIN_PASSWORD=<a strong password>
 *
 * In the local environment only, three demo staff accounts are also created,
 * using SEED_STAFF_PASSWORD.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('SEED_ADMIN_PASSWORD');

        if (!$adminPassword) {
            $this->command->warn('SEED_ADMIN_PASSWORD is not set. No users were created.');
            return;
        }

        User::firstOrCreate(
            ['staff_id' => env('SEED_ADMIN_STAFF_ID', 'admin')],
            ['name' => 'System Admin', 'password' => $adminPassword, 'is_admin' => true]
        );

        $staffPassword = env('SEED_STAFF_PASSWORD');

        if (!app()->environment('local') || !$staffPassword) {
            return;
        }

        foreach (['STAFF001', 'STAFF002', 'STAFF003'] as $staffId) {
            User::firstOrCreate(
                ['staff_id' => $staffId],
                ['name' => "Demo {$staffId}", 'password' => $staffPassword, 'is_admin' => false]
            );
        }
    }
}
