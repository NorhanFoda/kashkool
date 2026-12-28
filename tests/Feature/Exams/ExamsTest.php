<?php

use App\Enums\AttendanceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SessionStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Message;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
});

test('the list shows the exams of the center, newest first, with how many grades each has', function () {
    $old = examsTestExam($this->group, ['title' => 'Old', 'date' => today()->subDays(20)]);
    $new = examsTestExam($this->group, ['title' => 'New', 'date' => today()->subDays(2)]);
    examsTestGrade($new, examsTestStudent($this->group, 'Omar'), 15);
    Exam::factory()->create(['title' => 'Foreign']);

    $this->get(route('exams.index'))->assertInertia(fn (Assert $page) => $page
        ->has('exams.data', 2)
        ->where('exams.data.0.title', 'New')
        ->where('exams.data.0.graded_count', 1)
        ->where('exams.data.0.group_name', 'Math')
        ->where('exams.data.1.title', 'Old')
        ->where('exams.data.1.graded_count', 0)
        ->has('groups', 1));

    expect($old->id)->not->toBe($new->id);
});

test('the list can show the exams of one group', function () {
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    examsTestExam($this->group, ['title' => 'Math exam']);
    examsTestExam($other, ['title' => 'Other exam']);

    $this->get(route('exams.index', ['group_id' => $other->id]))->assertInertia(fn (Assert $page) => $page
        ->has('exams.data', 1)
        ->where('exams.data.0.title', 'Other exam')
        ->where('filters.group_id', $other->id));
});

test('the new exam page offers the groups and can preselect one', function () {
    $this->get(route('exams.create', ['group_id' => $this->group->id]))->assertInertia(fn (Assert $page) => $page
        ->has('groups', 1)
        ->where('group_id', $this->group->id));
});

test('an exam is added and the teacher lands on its grade list', function () {
    $response = $this->post(route('exams.store'), [
        'group_id' => $this->group->id,
        'title' => 'First month',
        'date' => '2026-12-20',
        'max_score' => 20,
    ]);

    $exam = Exam::query()->sole();

    $response->assertRedirect(route('exams.show', $exam));
    expect($exam->title)->toBe('First month')
        ->and($exam->max_score)->toBe(20)
        ->and($exam->date->toDateString())->toBe('2026-12-20')
        ->and($exam->group_id)->toBe($this->group->id)
        ->and($exam->organization_id)->toBe($this->owner->organization_id);
});

test('an exam needs valid details', function (array $changes, string $field) {
    $payload = ['group_id' => $this->group->id, 'title' => 'Quiz', 'date' => '2026-12-20', 'max_score' => 20, ...$changes];

    $this->post(route('exams.store'), $payload)->assertSessionHasErrors($field);

    expect(Exam::query()->count())->toBe(0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'long title' => [['title' => str_repeat('a', 121)], 'title'],
    'bad date' => [['date' => 'tomorrow'], 'date'],
    'no score' => [['max_score' => ''], 'max_score'],
    'zero score' => [['max_score' => 0], 'max_score'],
    'huge score' => [['max_score' => 1001], 'max_score'],
    'decimal score' => [['max_score' => 10.5], 'max_score'],
    'no group' => [['group_id' => ''], 'group_id'],
    'missing group' => [['group_id' => 999999], 'group_id'],
]);

test('a group of another center cannot be used', function () {
    $foreign = Group::factory()->create();

    $this->post(route('exams.store'), ['group_id' => $foreign->id, 'title' => 'Quiz', 'date' => '2026-12-20', 'max_score' => 20])
        ->assertSessionHasErrors('group_id');
});

test('an exam is changed but never moves to another group', function () {
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    $exam = examsTestExam($this->group, ['title' => 'Old name', 'max_score' => 20]);

    $this->put(route('exams.update', $exam), ['group_id' => $other->id, 'title' => 'New name', 'date' => '2026-12-01', 'max_score' => 50])
        ->assertRedirect(route('exams.show', $exam));

    $exam->refresh();

    expect($exam->title)->toBe('New name')
        ->and($exam->max_score)->toBe(50)
        ->and($exam->date->toDateString())->toBe('2026-12-01')
        ->and($exam->group_id)->toBe($this->group->id);
});

test('the maximum score cannot go below a grade that is already recorded', function () {
    $exam = examsTestExam($this->group, ['max_score' => 20]);
    examsTestGrade($exam, examsTestStudent($this->group, 'Omar'), 18);

    $this->put(route('exams.update', $exam), ['title' => $exam->title, 'date' => '2026-12-01', 'max_score' => 15])
        ->assertSessionHasErrors('max_score');

    $this->put(route('exams.update', $exam), ['title' => $exam->title, 'date' => '2026-12-01', 'max_score' => 18])
        ->assertSessionHasNoErrors();
});

test('the edit page shows the exam with its group', function () {
    $exam = examsTestExam($this->group, ['title' => 'Quiz']);

    $this->get(route('exams.edit', $exam))->assertInertia(fn (Assert $page) => $page
        ->where('exam.title', 'Quiz')
        ->where('exam.group_name', 'Math'));
});

test('deleting an exam removes its grades and unopened grade messages but keeps the ones already sent', function () {
    $exam = examsTestExam($this->group);
    $student = examsTestStudent($this->group, 'Omar', guardians: 2);
    examsTestGrade($exam, $student, 17);
    $this->put(route('exams.grades.update', $exam), ['grades' => [$student->id => '17']]);

    expect(Message::query()->where('exam_id', $exam->id)->count())->toBe(2);

    Message::query()->where('exam_id', $exam->id)->orderBy('id')->first()->update(['status' => MessageStatus::SENT_MARKED]);

    $this->delete(route('exams.destroy', $exam))->assertRedirect(route('exams.index'));

    expect(Exam::query()->count())->toBe(0)
        ->and(Grade::query()->count())->toBe(0)
        ->and(Message::query()->where('type', MessageType::GRADE)->count())->toBe(1)
        ->and(Message::query()->sole()->exam_id)->toBeNull();
});

test('the grade list has the students of the group on the exam date with their grades', function () {
    $exam = examsTestExam($this->group, ['date' => today()->subDays(3)]);
    $graded = examsTestStudent($this->group, 'Amr');
    examsTestStudent($this->group, 'Basma');
    examsTestStudent($this->group, 'Inactive', ['status' => StudentStatus::INACTIVE]);
    examsTestStudent(Group::factory()->create(['organization_id' => $this->owner->organization_id]), 'Elsewhere');

    $joinedLater = examsTestStudent($this->group, 'Joined later');
    Enrollment::query()->where('student_id', $joinedLater->id)->update(['started_at' => today()]);

    $left = examsTestStudent($this->group, 'Left before');
    Enrollment::query()->where('student_id', $left->id)->update(['ended_at' => today()->subDays(10)]);

    examsTestGrade($exam, $graded, 17.5);

    $this->get(route('exams.show', $exam))->assertInertia(fn (Assert $page) => $page
        ->where('exam.title', $exam->title)
        ->has('students', 2)
        ->where('students.0.name', 'Amr')
        ->where('students.0.score', 17.5)
        ->where('students.0.was_absent', false)
        ->where('students.1.name', 'Basma')
        ->where('students.1.score', null));
});

test('a student already graded stays on the list even if stopped later', function () {
    $exam = examsTestExam($this->group);
    $student = examsTestStudent($this->group, 'Omar');
    examsTestGrade($exam, $student, 12);
    $student->update(['status' => StudentStatus::INACTIVE]);

    $this->get(route('exams.show', $exam))->assertInertia(fn (Assert $page) => $page
        ->has('students', 1)
        ->where('students.0.score', 12));
});

test('the list tells who was marked absent from the group on the day of the exam', function () {
    $exam = examsTestExam($this->group, ['date' => today()->subDays(2)]);
    $absent = examsTestStudent($this->group, 'Absent one');
    examsTestStudent($this->group, 'Present one');

    $session = new ClassSession(['group_id' => $this->group->id, 'date' => today()->subDays(2), 'start_time' => '10:00', 'end_time' => '11:00', 'status' => SessionStatus::HELD]);
    $session->organization_id = $this->owner->organization_id;
    $session->save();

    $attendance = new Attendance(['class_session_id' => $session->id, 'student_id' => $absent->id, 'status' => AttendanceStatus::ABSENT]);
    $attendance->organization_id = $this->owner->organization_id;
    $attendance->save();

    $this->get(route('exams.show', $exam))->assertInertia(fn (Assert $page) => $page
        ->where('students.0.name', 'Absent one')
        ->where('students.0.was_absent', true)
        ->where('students.1.was_absent', false));
});

test('an exam of another center cannot be opened, changed or deleted', function () {
    $foreign = Exam::factory()->create();

    $this->get(route('exams.show', $foreign))->assertNotFound();
    $this->get(route('exams.edit', $foreign))->assertNotFound();
    $this->put(route('exams.update', $foreign), ['title' => 'x', 'date' => '2026-12-01', 'max_score' => 10])->assertNotFound();
    $this->delete(route('exams.destroy', $foreign))->assertNotFound();
    $this->put(route('exams.grades.update', $foreign), ['grades' => [1 => '5']])->assertNotFound();

    expect(Exam::query()->withoutGlobalScopes()->count())->toBe(1);
});

test('guests are sent to the login page', function () {
    $exam = examsTestExam($this->group);
    app('auth')->forgetGuards();

    $this->get(route('exams.index'))->assertRedirect(route('login'));
    $this->get(route('exams.show', $exam))->assertRedirect(route('login'));
    $this->put(route('exams.grades.update', $exam), [])->assertRedirect(route('login'));
});
