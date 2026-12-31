<?php

namespace App\Actions\Fortify;

use App\Actions\Notifications\NotifyTrialStarted;
use App\Actions\Subscriptions\StartTrial;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\OrganizationType;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly StartTrial $startTrial,
        private readonly NotifyTrialStarted $notifyTrialStarted,
    ) {}

    /**
     * Validate the registration data, then create the organization, its owner and its trial on the chosen plan together, and tell the super admin.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'organization_name' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', Rule::enum(OrganizationType::class)],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            ...$this->profileRules(),
            'phone' => ['required', 'string', 'regex:/^01[0125]\d{8}$/'],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $organization = Organization::create([
                'name' => $input['organization_name'],
                'type' => $input['organization_type'],
                'phone' => $input['phone'],
            ]);

            // organization_id and role are not mass assignable, so they are set explicitly.
            $owner = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => $input['password'],
            ]);
            $owner->organization()->associate($organization);
            $owner->role = UserRole::OWNER;
            $owner->save();

            $trial = $this->startTrial->handle($organization, isset($input['plan_id']) ? (int) $input['plan_id'] : null);

            if ($trial !== null) {
                $this->notifyTrialStarted->handle($organization, $trial);
            }

            return $owner;
        });
    }
}
