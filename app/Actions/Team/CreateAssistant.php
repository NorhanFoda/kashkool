<?php

namespace App\Actions\Team;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Adds an assistant to the owner's center. The assistant records attendance and payments and sends the prepared
 * messages, but sees no money figures, no monthly reports, no settings and no team.
 */
class CreateAssistant
{
    public function handle(User $owner, string $name, string $email, string $phone, string $password): User
    {
        // organization_id and role are not mass assignable, so they are set explicitly.
        $assistant = new User(['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password]);
        $assistant->organization_id = $owner->organization_id;
        $assistant->role = UserRole::ASSISTANT;
        $assistant->save();

        return $assistant;
    }
}
