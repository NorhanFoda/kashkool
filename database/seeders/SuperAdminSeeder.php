<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public const EMAIL = 'superadmin@kashkool.test';

    public function run(): void
    {
        if (User::query()->where('email', self::EMAIL)->exists()) {
            return;
        }

        // No organization: the super admin belongs to the platform, not to a center.
        User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => self::EMAIL,
            'phone' => '01000000000',
        ]);
    }
}
