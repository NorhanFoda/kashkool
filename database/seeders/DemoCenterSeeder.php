<?php

namespace Database\Seeders;

use App\Actions\Groups\SaveGroup;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DemoCenterSeeder extends Seeder
{
    public const OWNER_EMAIL = 'owner@kashkool.test';

    public function run(SaveGroup $saveGroup): void
    {
        if (User::query()->where('email', self::OWNER_EMAIL)->exists()) {
            return;
        }

        $organization = Organization::factory()->create([
            'name' => 'مركز النور التعليمي',
            'phone' => '01012345678',
        ]);

        $owner = User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'صاحب المركز',
            'email' => self::OWNER_EMAIL,
            'phone' => '01012345678',
        ]);

        User::factory()->assistant()->create([
            'organization_id' => $organization->id,
            'name' => 'مساعد المركز',
            'email' => 'assistant@kashkool.test',
            'phone' => '01112345678',
        ]);

        // Rows created through the models take their organization from the signed-in user.
        Auth::setUser($owner);

        $saveGroup->handle(new Group, [
            'name' => 'رياضيات - الصف الخامس',
            'subject' => 'رياضيات',
            'level' => 'الصف الخامس',
            'fee_type' => 'monthly',
            'fee_amount' => '300',
            'due_day' => 5,
            'starts_on' => Carbon::today()->toDateString(),
            'term_months' => 3,
            'schedules' => [
                ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
                ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:30'],
            ],
        ]);

        $saveGroup->handle(new Group, [
            'name' => 'علوم - الصف السادس',
            'subject' => 'علوم',
            'level' => 'الصف السادس',
            'fee_type' => 'per_session',
            'fee_amount' => '50',
            'due_day' => null,
            'starts_on' => Carbon::today()->toDateString(),
            'term_months' => 3,
            'schedules' => [
                ['weekday' => 0, 'start_time' => '18:00', 'end_time' => '19:00'],
                ['weekday' => 2, 'start_time' => '18:00', 'end_time' => '19:00'],
            ],
        ]);

        Auth::forgetGuards();
    }
}
