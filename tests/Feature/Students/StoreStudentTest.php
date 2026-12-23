<?php

use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newStudentPayload(array $overrides = []): array
{
    return [
        'name' => 'Omar Ali',
        'notes' => null,
        'guardians' => [
            ['name' => 'Ali Hassan', 'phone' => '01012345678', 'relation' => 'الأب'],
            ['name' => 'Mona Said', 'phone' => '01112345678', 'relation' => 'الأم'],
        ],
        'primary_guardian' => 1,
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

test('guests cannot add students', function () {
    auth()->logout();

    $this->post(route('students.store'), newStudentPayload())->assertRedirect(route('login'));
});

test('a student is added with several guardians and one primary', function () {
    $this->post(route('students.store'), newStudentPayload())
        ->assertRedirect(route('students.index'))
        ->assertSessionHasNoErrors();

    $student = Student::with('guardians')->firstOrFail();

    expect($student->status)->toBe(StudentStatus::ACTIVE)
        ->and($student->organization_id)->toBe($this->owner->organization_id)
        ->and($student->guardians)->toHaveCount(2)
        ->and($student->guardians->firstWhere('phone', '+201012345678')->pivot->is_primary)->toBeFalse()
        ->and($student->guardians->firstWhere('phone', '+201112345678')->pivot->is_primary)->toBeTrue();
});

test('phones are normalized to E.164 from local and +20 forms', function () {
    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [
            ['name' => 'A', 'phone' => '01012345678', 'relation' => null],
            ['name' => 'B', 'phone' => '+20 111 234 5678', 'relation' => null],
        ],
        'primary_guardian' => 0,
    ]))->assertSessionHasNoErrors();

    expect(Guardian::pluck('phone')->sort()->values()->all())->toBe(['+201012345678', '+201112345678']);
});

test('arabic digits are rejected', function () {
    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [['name' => 'A', 'phone' => '٠١٠١٢٣٤٥٦٧٨', 'relation' => null]],
        'primary_guardian' => 0,
    ]))->assertSessionHasErrors('guardians.0.phone');

    expect(Student::count())->toBe(0);
});

test('an existing guardian is reused when the phone already exists in the organization', function () {
    $existing = Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);

    $this->post(route('students.store'), newStudentPayload())->assertSessionHasNoErrors();

    expect(Guardian::count())->toBe(2)
        ->and(Student::firstOrFail()->guardians->pluck('id'))->toContain($existing->id);
});

test('siblings share one guardian record', function () {
    $this->post(route('students.store'), newStudentPayload(['name' => 'Omar']))->assertSessionHasNoErrors();
    $this->post(route('students.store'), newStudentPayload(['name' => 'Salma']))->assertSessionHasNoErrors();

    $guardian = Guardian::where('phone', '+201012345678')->firstOrFail();

    expect(Student::count())->toBe(2)
        ->and(Guardian::count())->toBe(2)
        ->and($guardian->students)->toHaveCount(2);
});

test('the same phone in another organization is a separate guardian', function () {
    $other = Organization::factory()->create();
    Guardian::factory()->create(['organization_id' => $other->id, 'phone' => '+201012345678']);

    $this->post(route('students.store'), newStudentPayload())->assertSessionHasNoErrors();

    expect(Guardian::withoutGlobalScopes()->where('phone', '+201012345678')->count())->toBe(2)
        ->and(Guardian::count())->toBe(2);
});

test('the student can be enrolled in a group with a custom fee in piasters', function () {
    $group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->post(route('students.store'), newStudentPayload(['group_id' => $group->id, 'custom_fee' => '150.50']))
        ->assertSessionHasNoErrors();

    $enrollment = Enrollment::firstOrFail();

    expect($enrollment->group_id)->toBe($group->id)
        ->and($enrollment->custom_fee)->toBe(15050)
        ->and($enrollment->started_at->toDateString())->toBe(today()->toDateString());
});

test('an empty custom fee uses the group fee and zero is an exemption', function () {
    $group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->post(route('students.store'), newStudentPayload(['group_id' => $group->id, 'custom_fee' => null]));
    $this->post(route('students.store'), newStudentPayload([
        'name' => 'Exempt',
        'group_id' => $group->id,
        'custom_fee' => '0',
        'guardians' => [['name' => 'C', 'phone' => '01212345678', 'relation' => null]],
        'primary_guardian' => 0,
    ]));

    expect(Enrollment::orderBy('id')->pluck('custom_fee')->all())->toBe([null, 0]);
});

test('a student can be added without a group', function () {
    $this->post(route('students.store'), newStudentPayload())->assertSessionHasNoErrors();

    expect(Enrollment::count())->toBe(0);
});

test('a group of another organization is rejected', function () {
    $foreign = Group::factory()->create();

    $this->post(route('students.store'), newStudentPayload(['group_id' => $foreign->id]))
        ->assertSessionHasErrors('group_id');

    expect(Student::count())->toBe(0);
});

test('invalid data is rejected', function (array $overrides, string $errorKey) {
    $this->post(route('students.store'), newStudentPayload($overrides))->assertSessionHasErrors($errorKey);

    expect(Student::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'no guardians' => [['guardians' => []], 'guardians'],
    'missing guardian name' => [['guardians' => [['name' => '', 'phone' => '01012345678']], 'primary_guardian' => 0], 'guardians.0.name'],
    'bad phone' => [['guardians' => [['name' => 'A', 'phone' => '0212345678']], 'primary_guardian' => 0], 'guardians.0.phone'],
    'missing primary' => [['primary_guardian' => null], 'primary_guardian'],
    'primary out of range' => [['primary_guardian' => 5], 'primary_guardian'],
    'negative custom fee' => [['custom_fee' => -1], 'custom_fee'],
    'duplicate phone in the request' => [[
        'guardians' => [
            ['name' => 'A', 'phone' => '01012345678'],
            ['name' => 'B', 'phone' => '+201012345678'],
        ],
        'primary_guardian' => 0,
    ], 'guardians'],
]);

test('nothing is saved when a guardian is invalid', function () {
    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [
            ['name' => 'A', 'phone' => '01012345678'],
            ['name' => 'B', 'phone' => 'bad'],
        ],
        'primary_guardian' => 0,
    ]))->assertSessionHasErrors('guardians.1.phone');

    expect(Student::count())->toBe(0)->and(Guardian::count())->toBe(0);
});

test('a phone registered under another name asks the teacher before anything is saved', function () {
    Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);

    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [['name' => 'Someone Else', 'phone' => '01012345678', 'relation' => null]],
        'primary_guardian' => 0,
    ]))->assertSessionHasErrors('guardian_name_conflict');

    expect(Student::count())->toBe(0)
        ->and(Guardian::firstOrFail()->name)->toBe('Ali Hassan');
});

test('the conflict message names the registered guardian', function () {
    Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);

    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [['name' => 'Someone Else', 'phone' => '01012345678', 'relation' => null]],
        'primary_guardian' => 0,
    ]))->assertSessionHasErrors([
        'guardian_name_conflict' => __('students.name_conflict', ['phone' => '01012345678', 'name' => 'Ali Hassan']),
    ]);
});

test('keeping the registered name reuses the record without renaming it', function () {
    $existing = Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);

    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [['name' => 'Someone Else', 'phone' => '01012345678', 'relation' => null]],
        'primary_guardian' => 0,
        'guardian_name_conflict' => 'keep',
    ]))->assertSessionHasNoErrors();

    expect(Guardian::count())->toBe(1)
        ->and($existing->fresh()->name)->toBe('Ali Hassan')
        ->and(Student::firstOrFail()->guardians->first()->id)->toBe($existing->id);
});

test('renaming updates the shared guardian record', function () {
    $existing = Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);

    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [['name' => 'Ali H. Hassan', 'phone' => '01012345678', 'relation' => null]],
        'primary_guardian' => 0,
        'guardian_name_conflict' => 'rename',
    ]))->assertSessionHasNoErrors();

    expect(Guardian::count())->toBe(1)->and($existing->fresh()->name)->toBe('Ali H. Hassan');
});

test('a different spacing or letter case of the same name is not a conflict', function () {
    Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);

    $this->post(route('students.store'), newStudentPayload([
        'guardians' => [['name' => '  ali   hassan ', 'phone' => '01012345678', 'relation' => null]],
        'primary_guardian' => 0,
    ]))->assertSessionHasNoErrors();
});

test('an invalid conflict choice is rejected', function () {
    $this->post(route('students.store'), newStudentPayload(['guardian_name_conflict' => 'whatever']))
        ->assertSessionHasErrors('guardian_name_conflict');
});
