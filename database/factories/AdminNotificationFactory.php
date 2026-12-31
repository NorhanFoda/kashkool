<?php

namespace Database\Factories;

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminNotification>
 */
class AdminNotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'organization_name' => fake()->company(),
            'type' => AdminNotificationType::TRIAL_STARTED,
            'data' => ['plan_name' => 'Basic', 'owner' => ['name' => 'Owner', 'email' => 'owner@example.com', 'phone' => '01012345678']],
            'read_at' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn (): array => ['read_at' => now()]);
    }

    public function ofType(AdminNotificationType $type): static
    {
        return $this->state(fn (): array => ['type' => $type]);
    }
}
