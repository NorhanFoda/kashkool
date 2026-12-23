<?php

use App\Actions\Groups\DeleteGroup;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;

test('a group without students is deleted', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);

    expect(app(DeleteGroup::class)->handle($group))->toBeTrue()
        ->and(Group::count())->toBe(0);
});

test('a group with students is left untouched', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);
    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $group->id, 'started_at' => '2026-12-19']);

    expect(app(DeleteGroup::class)->handle($group))->toBeFalse()
        ->and(Group::count())->toBe(1);
});
