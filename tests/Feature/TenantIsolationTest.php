<?php

use App\Models\Guardian;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('users only see records of their own organization', function () {
    $owner = User::factory()->create();
    Student::factory()->count(2)->create(['organization_id' => $owner->organization_id]);
    Student::factory()->count(3)->create();

    $this->actingAs($owner);

    expect(Student::count())->toBe(2)
        ->and(Student::pluck('organization_id')->unique()->all())->toBe([$owner->organization_id]);
});

test('a user without an organization sees nothing', function () {
    Student::factory()->count(2)->create();
    $orphan = User::factory()->create(['organization_id' => null]);

    $this->actingAs($orphan);

    expect(Student::count())->toBe(0);
});

test('new records are stamped with the organization of the authenticated user', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $student = Student::create(['name' => 'Ali']);

    expect($student->organization_id)->toBe($owner->organization_id);
});

test('a guardian is stored once and linked to several students', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $guardian = Guardian::create(['name' => 'Mona', 'phone' => '+201000000001']);
    $first = Student::create(['name' => 'Ali']);
    $second = Student::create(['name' => 'Sara']);

    $first->guardians()->attach($guardian, ['is_primary' => true]);
    $second->guardians()->attach($guardian);

    expect(Guardian::count())->toBe(1)
        ->and($guardian->students()->count())->toBe(2)
        ->and(DB::table('guardian_student')->pluck('organization_id')->unique()->all())
        ->toEqual([$owner->organization_id]);
});

test('a student can have both parents as guardians', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $student = Student::create(['name' => 'Ali']);
    $father = Guardian::create(['name' => 'Hassan', 'phone' => '+201000000002']);
    $mother = Guardian::create(['name' => 'Mona', 'phone' => '+201000000003']);

    $student->guardians()->attach([
        $father->id => ['is_primary' => true],
        $mother->id => ['is_primary' => false],
    ]);

    expect($student->guardians()->count())->toBe(2);
});

test('a guardian phone is unique per organization only', function () {
    $organization = Organization::factory()->create();

    Guardian::factory()->create(['organization_id' => $organization->id, 'phone' => '+201000000001']);
    Guardian::factory()->create(['phone' => '+201000000001']);

    expect(fn () => Guardian::factory()->create([
        'organization_id' => $organization->id,
        'phone' => '+201000000001',
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('opted-out guardians are excluded from the reachable scope', function () {
    $owner = User::factory()->create();
    Guardian::factory()->create(['organization_id' => $owner->organization_id]);
    Guardian::factory()->optedOut()->create(['organization_id' => $owner->organization_id]);

    $this->actingAs($owner);

    expect(Guardian::count())->toBe(2)
        ->and(Guardian::reachable()->count())->toBe(1);
});
