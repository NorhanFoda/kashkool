<?php

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->exam = Exam::factory()->create(['organization_id' => $this->owner->organization_id, 'group_id' => $this->group->id, 'title' => 'Month test', 'max_score' => 20]);
});

function gradesTestSave(array $scores, array $extra = []): TestResponse
{
    return test()->put(route('exams.grades.update', test()->exam), ['grades' => $scores, ...$extra]);
}

test('grades are saved with their decimals and an empty score keeps no grade', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');
    $sara = examsTestStudent($this->group, 'Sara');

    gradesTestSave([$omar->id => '17.5', $laila->id => '20', $sara->id => ''])->assertRedirect()->assertSessionHasNoErrors();

    expect(Grade::query()->count())->toBe(2)
        ->and(Grade::query()->where('student_id', $omar->id)->sole()->score)->toBe('17.50')
        ->and(Grade::query()->where('student_id', $laila->id)->sole()->score)->toBe('20.00')
        ->and(Grade::query()->where('student_id', $sara->id)->exists())->toBeFalse()
        ->and(Grade::query()->first()->organization_id)->toBe($this->owner->organization_id);
});

test('saving again changes a grade, removes a cleared one and leaves students that were not sent', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');
    $sara = examsTestStudent($this->group, 'Sara');
    examsTestGrade($this->exam, $omar, 10);
    examsTestGrade($this->exam, $laila, 12);
    examsTestGrade($this->exam, $sara, 14);

    gradesTestSave([$omar->id => '11', $laila->id => '']);

    expect(Grade::query()->where('student_id', $omar->id)->sole()->score)->toBe('11.00')
        ->and(Grade::query()->where('student_id', $laila->id)->exists())->toBeFalse()
        ->and(Grade::query()->where('student_id', $sara->id)->sole()->score)->toBe('14.00')
        ->and(Grade::query()->count())->toBe(2);
});

test('a grade must fit the exam and nothing is saved when one is wrong', function (string $score) {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');

    gradesTestSave([$omar->id => '15', $laila->id => $score])->assertSessionHasErrors("grades.{$laila->id}");

    expect(Grade::query()->count())->toBe(0);
})->with([
    'above the maximum' => ['21'],
    'negative' => ['-1'],
    'text' => ['abc'],
    'three decimals' => ['10.125'],
]);

test('a grade equal to the maximum or zero is accepted', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');

    gradesTestSave([$omar->id => '20', $laila->id => '0'])->assertSessionHasNoErrors();

    expect(Grade::query()->where('student_id', $laila->id)->sole()->score)->toBe('0.00');
});

test('only students of the exam can be graded', function () {
    $outsider = examsTestStudent(Group::factory()->create(['organization_id' => $this->owner->organization_id]), 'Outsider');
    $foreign = Student::factory()->create();

    gradesTestSave([$outsider->id => '10'])->assertSessionHasErrors('grades');
    gradesTestSave([$foreign->id => '10'])->assertSessionHasErrors('grades');
    gradesTestSave(['abc' => '10'])->assertSessionHasErrors('grades');
    gradesTestSave([])->assertSessionHasErrors('grades');

    expect(Grade::query()->count())->toBe(0);
});

test('every guardian of a graded student gets one message with only that student grade', function () {
    $omar = examsTestStudent($this->group, 'Omar', guardians: 2);
    $laila = examsTestStudent($this->group, 'Laila');

    gradesTestSave([$omar->id => '17.5', $laila->id => '13'])->assertSessionHasNoErrors();

    $messages = Message::query()->where('type', MessageType::GRADE)->get();
    $omarMessages = $messages->where('student_id', $omar->id);

    expect($messages)->toHaveCount(3)
        ->and($omarMessages)->toHaveCount(2)
        ->and($omarMessages->pluck('guardian_id')->unique())->toHaveCount(2)
        ->and($messages->every(fn (Message $message) => $message->status === MessageStatus::PREPARED && $message->exam_id === $this->exam->id))->toBeTrue();

    $body = $omarMessages->first()->body;

    expect($body)->toContain('Omar')
        ->and($body)->toContain('Month test')
        ->and($body)->toContain('17.5')
        ->and($body)->toContain('20')
        ->and($body)->not->toContain('Laila')
        ->and($body)->not->toContain('13 من');
});

test('a whole number grade is written without decimals', function () {
    $omar = examsTestStudent($this->group, 'Omar');

    gradesTestSave([$omar->id => '18.00']);

    expect(Message::query()->sole()->body)->toContain('18 من 20')
        ->and(Message::query()->sole()->body)->not->toContain('18.');
});

test('a student without a grade gets no message', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    examsTestStudent($this->group, 'Absent');

    gradesTestSave([$omar->id => '15']);

    expect(Message::query()->count())->toBe(1);
});

test('messages can be left out and prepared later from the same screen', function () {
    $omar = examsTestStudent($this->group, 'Omar');

    gradesTestSave([$omar->id => '15'], ['notify' => false]);

    expect(Grade::query()->count())->toBe(1)
        ->and(Message::query()->count())->toBe(0);

    gradesTestSave([$omar->id => '15'], ['notify' => true]);

    expect(Message::query()->count())->toBe(1);
});

test('saving the same grades again adds no second message', function () {
    $omar = examsTestStudent($this->group, 'Omar');

    gradesTestSave([$omar->id => '15']);
    gradesTestSave([$omar->id => '15']);

    expect(Message::query()->count())->toBe(1);
});

test('an unopened message follows a changed grade but an opened or rewritten one does not', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');
    $sara = examsTestStudent($this->group, 'Sara');

    gradesTestSave([$omar->id => '10', $laila->id => '10', $sara->id => '10']);

    Message::query()->where('student_id', $laila->id)->update(['status' => MessageStatus::OPENED->value]);
    Message::query()->where('student_id', $sara->id)->update(['body' => 'My own words', 'body_edited' => true]);

    gradesTestSave([$omar->id => '19', $laila->id => '19', $sara->id => '19']);

    expect(Message::query()->where('student_id', $omar->id)->sole()->body)->toContain('19 من 20')
        ->and(Message::query()->where('student_id', $laila->id)->sole()->body)->toContain('10 من 20')
        ->and(Message::query()->where('student_id', $sara->id)->sole()->body)->toBe('My own words')
        ->and(Message::query()->count())->toBe(3);
});

test('clearing a grade removes its unopened message but keeps one that was opened', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');

    gradesTestSave([$omar->id => '10', $laila->id => '10']);
    Message::query()->where('student_id', $laila->id)->update(['status' => MessageStatus::OPENED->value]);

    gradesTestSave([$omar->id => '', $laila->id => '']);

    expect(Message::query()->count())->toBe(1)
        ->and(Message::query()->sole()->student_id)->toBe($laila->id);
});

test('a guardian who opted out gets a skipped row and nothing to send', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $omar->guardians()->first()->update(['opted_out_at' => now()]);

    gradesTestSave([$omar->id => '15']);

    expect(Message::query()->sole()->status)->toBe(MessageStatus::SKIPPED);
});

test('a center that switched grade messages off gets none', function () {
    $this->owner->organization->update(['settings' => ['notifications' => ['grade' => false]]]);
    $omar = examsTestStudent($this->group, 'Omar');

    gradesTestSave([$omar->id => '15'])->assertSessionHasNoErrors();

    expect(Grade::query()->count())->toBe(1)
        ->and(Message::query()->count())->toBe(0);
});

test('a custom text of the center is used for grade messages', function () {
    $this->owner->organization->update(['settings' => ['notifications' => ['templates' => ['grade' => '{student}: {score}/{max} in {exam}']]]]);
    $omar = examsTestStudent($this->group, 'Omar');

    gradesTestSave([$omar->id => '15']);

    expect(Message::query()->sole()->body)->toBe('Omar: 15/20 in Month test');
});

test('changing the exam name updates the unopened messages', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    gradesTestSave([$omar->id => '15']);

    $this->put(route('exams.update', $this->exam), ['title' => 'Renamed', 'date' => today()->toDateString(), 'max_score' => 20]);

    expect(Message::query()->sole()->body)->toContain('Renamed');
});

test('a grade message can be rewritten and put back to the center text', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    gradesTestSave([$omar->id => '15']);
    $message = Message::query()->sole();
    $original = $message->body;

    $this->patch(route('messages.body.update', $message), ['body' => 'Special words'])->assertSessionHasNoErrors();
    expect($message->fresh()->body)->toBe('Special words');

    $this->delete(route('messages.body.destroy', $message))->assertRedirect();

    expect($message->fresh()->body)->toBe($original)
        ->and($message->fresh()->body_edited)->toBeFalse();
});

test('grade messages show in the messages list under their own type', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    gradesTestSave([$omar->id => '15']);

    $this->get(route('messages.index', ['type' => 'grade']))->assertInertia(fn ($page) => $page
        ->has('messages.data', 1)
        ->where('messages.data.0.type', 'grade'));
});

test('the same student is graded separately in two exams', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $second = Exam::factory()->create(['organization_id' => $this->owner->organization_id, 'group_id' => $this->group->id, 'max_score' => 10]);

    gradesTestSave([$omar->id => '15']);
    $this->put(route('exams.grades.update', $second), ['grades' => [$omar->id => '9']])->assertSessionHasNoErrors();

    expect(Grade::query()->count())->toBe(2)
        ->and(Message::query()->count())->toBe(2);
});

test('a grade above the maximum of one exam is fine in an exam with a higher maximum', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $big = Exam::factory()->create(['organization_id' => $this->owner->organization_id, 'group_id' => $this->group->id, 'max_score' => 100]);

    $this->put(route('exams.grades.update', $big), ['grades' => [$omar->id => '85']])->assertSessionHasNoErrors();
    gradesTestSave([$omar->id => '85'])->assertSessionHasErrors("grades.{$omar->id}");
});
