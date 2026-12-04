<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DevUserSeeder extends Seeder
{
    /**
     * Seed development-only users.
     */
    public function run(): void
    {
        if (! app()->environment([
            'local',
            'testing',
        ])) {
            return;
        }

        $adminPassword = config('dev-users.admin_password');
        $teacherPassword = config('dev-users.teacher_password');

        if (
            ! is_string($adminPassword)
            || ! is_string($teacherPassword)
            || $adminPassword === ''
            || $teacherPassword === ''
        ) {
            throw new RuntimeException(
                'DEV_ADMIN_PASSWORD and DEV_TEACHER_PASSWORD '
                .'must be set in .env.'
            );
        }

        $admin = User::updateOrCreate(
            [
                'email' => 'admin@gems-ames.test',
            ],
            [
                'name' => 'Development Admin',
                'password' => Hash::make($adminPassword),
                'role' => Role::Admin,
                'is_active' => true,
            ]
        );

        // `email_verified_at` is intentionally not mass-assignable, so it must
        // be set explicitly or the account is stuck behind the verified
        // middleware (and mail is only logged locally).
        $admin->forceFill(['email_verified_at' => now()])->save();

        $teacher = User::updateOrCreate(
            [
                'email' => 'teacher@gems-ames.test',
            ],
            [
                'name' => 'Development Teacher',
                'password' => Hash::make($teacherPassword),
                'role' => Role::Teacher,
                'is_active' => true,
            ]
        );

        $teacher->forceFill(['email_verified_at' => now()])->save();
    }
}
