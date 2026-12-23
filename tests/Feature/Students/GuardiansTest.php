<?php

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

function guardianOf(User $owner, string $name, array $students = [], ?string $phone = null): Guardian
{
    $guardian = Guardian::factory()->create(array_filter([
        'organization_id' => $owner->organization_id,
        'name' => $name,
        'phone' => $phone,
    ]));

    foreach ($students as $student) {
        $student->guardians()->attach($guardian->id, ['is_primary' => false]);
    }

    return $guardian;
}

function studentOf(User $owner, string $name = 'Student'): Student
{
    return Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name]);
}

test('the list shows each guardian with the number of students and their names', function () {
    $omar = studentOf($this->owner, 'Omar');
    $salma = studentOf($this->owner, 'Salma');
    guardianOf($this->owner, 'Ali', [$omar, $salma]);
    guardianOf($this->owner, 'Mona', [$omar]);
    guardianOf($this->owner, 'Nobody');

    $this->get(route('guardians.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('guardians/Index')
            ->has('guardians.data', 3)
            ->where('guardians.data.0.name', 'Ali')
            ->where('guardians.data.0.students_count', 2)
            ->has('guardians.data.0.students', 2)
            ->where('guardians.data.1.students_count', 1)
            ->where('guardians.data.2.name', 'Nobody')
            ->where('guardians.data.2.students_count', 0));
});

test('the list only shows guardians of the organization', function () {
    guardianOf($this->owner, 'Mine');
    Guardian::factory()->create(['name' => 'Foreign']);

    $this->get(route('guardians.index'))
        ->assertInertia(fn (Assert $page) => $page->has('guardians.data', 1)->where('guardians.data.0.name', 'Mine'));
});

test('search matches the guardian name or phone', function () {
    guardianOf($this->owner, 'Ali', phone: '+201012345678');
    guardianOf($this->owner, 'Mona', phone: '+201112345678');

    foreach (['Ali', '0101234'] as $term) {
        $this->get(route('guardians.index', ['q' => $term]))
            ->assertInertia(fn (Assert $page) => $page->has('guardians.data', 1)->where('guardians.data.0.name', 'Ali'));
    }
});

test('a guardian without students is deleted', function () {
    $guardian = guardianOf($this->owner, 'Nobody');

    $this->delete(route('guardians.destroy', $guardian))->assertRedirect();

    expect(Guardian::count())->toBe(0);
});

test('deleting a guardian unlinks the students and keeps them', function () {
    $student = studentOf($this->owner);
    $father = guardianOf($this->owner, 'Father', [$student]);
    $mother = guardianOf($this->owner, 'Mother', [$student]);

    $this->delete(route('guardians.destroy', $father))->assertRedirect();

    expect(Guardian::whereKey($father->id)->exists())->toBeFalse()
        ->and(Student::whereKey($student->id)->exists())->toBeTrue()
        ->and($student->guardians()->pluck('guardians.id')->all())->toBe([$mother->id]);
});

test('the only guardian of a student cannot be deleted', function () {
    $student = studentOf($this->owner, 'Omar');
    $guardian = guardianOf($this->owner, 'Father', [$student]);

    $this->delete(route('guardians.destroy', $guardian))->assertRedirect();

    expect(Guardian::whereKey($guardian->id)->exists())->toBeTrue()
        ->and($student->guardians()->count())->toBe(1);
});

test('a guardian of another organization cannot be deleted', function () {
    $foreign = Guardian::factory()->create();

    $this->delete(route('guardians.destroy', $foreign))->assertNotFound();
});

test('guests cannot open the guardians list', function () {
    auth()->logout();

    $this->get(route('guardians.index'))->assertRedirect(route('login'));
});
