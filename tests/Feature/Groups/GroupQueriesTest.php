<?php

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use App\Queries\Groups\ListGroupsQuery;
use App\Queries\Groups\UpcomingSessionsQuery;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Saturday.
    Carbon::setTestNow('2026-12-19 10:00:00');
});

function sessionOnDate(Group $group, string $date, SessionStatus $status = SessionStatus::SCHEDULED, string $start = '16:00:00'): ClassSession
{
    return ClassSession::query()->forceCreate([
        'organization_id' => $group->organization_id,
        'group_id' => $group->id,
        'date' => $date,
        'start_time' => $start,
        'end_time' => '17:00:00',
        'status' => $status,
    ]);
}

test('the groups list query orders groups by name and adds the students count and the next planned session', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $second = Group::factory()->create(['organization_id' => $owner->organization_id, 'name' => 'B group']);
    $first = Group::factory()->create(['organization_id' => $owner->organization_id, 'name' => 'A group']);

    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $second->id, 'started_at' => '2026-12-19']);

    sessionOnDate($second, '2026-12-10');
    sessionOnDate($second, '2026-12-20', SessionStatus::CANCELLED);
    sessionOnDate($second, '2026-12-26');
    sessionOnDate($second, '2026-12-22');

    $groups = app(ListGroupsQuery::class)();

    expect($groups->pluck('name')->all())->toBe(['A group', 'B group'])
        ->and($groups[0]->enrollments_count)->toBe(0)
        ->and($groups[0]->next_session_date)->toBeNull()
        ->and($groups[1]->enrollments_count)->toBe(1)
        ->and(Carbon::parse($groups[1]->next_session_date)->toDateString())->toBe('2026-12-22');
});

test('the groups list query returns only the groups of the user organization', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    Group::factory()->count(2)->create(['organization_id' => $owner->organization_id]);
    Group::factory()->count(3)->create();

    expect(app(ListGroupsQuery::class)())->toHaveCount(2);
});

test('the upcoming sessions query returns the next planned sessions of the group in order', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);
    $other = Group::factory()->create(['organization_id' => $owner->organization_id]);

    sessionOnDate($group, '2026-12-10');
    sessionOnDate($group, '2026-12-21', SessionStatus::CANCELLED);
    sessionOnDate($group, '2026-12-28');
    sessionOnDate($group, '2026-12-22', start: '18:00:00');
    sessionOnDate($group, '2026-12-22', start: '09:00:00');
    sessionOnDate($other, '2026-12-21');

    $sessions = app(UpcomingSessionsQuery::class)($group);

    expect($sessions->map(fn (ClassSession $session): string => $session->date->toDateString().' '.$session->start_time)->all())
        ->toBe(['2026-12-22 09:00:00', '2026-12-22 18:00:00', '2026-12-28 16:00:00']);
});

test('the upcoming sessions query honors the limit', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);

    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);

    foreach (range(21, 30) as $day) {
        sessionOnDate($group, "2026-12-{$day}");
    }

    expect(app(UpcomingSessionsQuery::class)($group))->toHaveCount(8)
        ->and(app(UpcomingSessionsQuery::class)($group, 3))->toHaveCount(3);
});
