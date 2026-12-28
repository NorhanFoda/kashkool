<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Creates the platform owner's account. It has no organization and is never created through sign-up.
 */
class CreateSuperAdmin
{
    public function handle(string $name, string $email, string $password): User
    {
        // organization_id stays null and role is not mass assignable, so the role is set explicitly.
        $admin = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $admin->role = UserRole::SUPER_ADMIN;
        $admin->save();

        return $admin;
    }
}
