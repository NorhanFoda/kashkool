<?php

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Group;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

function examQuestionsTestMake(Exam $exam, int $position, string $text = 'Q', string $points = '2.00'): ExamQuestion
{
    return ExamQuestion::factory()->create([
        'organization_id' => $exam->organization_id,
        'exam_id' => $exam->id,
        'position' => $position,
        'question' => "<p>{$text}</p>",
        'points' => $points,
    ]);
}

/**
 * @param  array<string, mixed>  $data
 */
function examQuestionsTestAdd(Exam $exam, array $data = []): TestResponse
{
    return test()->post(route('exams.questions.store', $exam), [
        'question' => '<p>What is 2 + 2?</p>',
        'answer' => '<ol><li>3</li><li>4</li></ol>',
        'points' => '2.5',
        ...$data,
    ]);
}

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    $this->exam = examsTestExam($this->group, ['max_score' => 10]);
});

test('the questions page lists the questions in their order', function () {
    examQuestionsTestMake($this->exam, 2, 'Second');
    examQuestionsTestMake($this->exam, 1, 'First');

    $this->get(route('exams.questions.index', $this->exam))->assertInertia(fn (Assert $page) => $page
        ->component('exams/Questions')
        ->where('exam.id', $this->exam->id)
        ->where('exam.has_paper', false)
        ->has('questions', 2)
        ->where('questions.0.question', '<p>First</p>')
        ->where('questions.1.question', '<p>Second</p>')
        ->where('questions.0.points', 2));
});

test('a question is added at the end with its answer and points', function () {
    examQuestionsTestAdd($this->exam)->assertSessionHasNoErrors();
    examQuestionsTestAdd($this->exam, ['question' => '<p>Second</p>', 'answer' => '', 'points' => '5'])->assertSessionHasNoErrors();

    $questions = ExamQuestion::query()->where('exam_id', $this->exam->id)->orderBy('position')->get();

    expect($questions)->toHaveCount(2)
        ->and($questions[0]->position)->toBe(1)
        ->and($questions[0]->question)->toBe('<p>What is 2 + 2?</p>')
        ->and($questions[0]->answer)->toBe('<ol><li>3</li><li>4</li></ol>')
        ->and($questions[0]->points)->toBe('2.50')
        ->and($questions[1]->position)->toBe(2)
        ->and($questions[1]->answer)->toBeNull()
        ->and($questions[1]->points)->toBe('5.00')
        ->and($questions[1]->organization_id)->toBe($this->owner->organization_id);
});

test('the texts are cleaned before they are stored', function () {
    examQuestionsTestAdd($this->exam, [
        'question' => '<p onclick="alert(1)">Hi <strong>there</strong></p><script>alert(1)</script><img src=x onerror=alert(1)>',
        'answer' => '<ul><li><a href="javascript:alert(1)">one</a></li></ul><iframe src="https://evil.test"></iframe>',
    ])->assertSessionHasNoErrors();

    $question = ExamQuestion::query()->sole();

    expect($question->question)->toBe('<p>Hi <strong>there</strong></p>')
        ->and($question->answer)->toBe('<ul><li>one</li></ul>');
});

test('an answer with nothing visible left is not kept', function () {
    examQuestionsTestAdd($this->exam, ['answer' => '<script>alert(1)</script><p></p>'])->assertSessionHasNoErrors();

    expect(ExamQuestion::query()->sole()->answer)->toBeNull();
});

test('a question with nothing visible left is refused', function (string $text) {
    examQuestionsTestAdd($this->exam, ['question' => $text])->assertSessionHasErrors('question');

    expect(ExamQuestion::query()->count())->toBe(0);
})->with([
    'empty paragraph' => ['<p></p>'],
    'only a script' => ['<script>alert(1)</script>'],
    'only spaces' => ['<p>&nbsp; </p>'],
]);

test('the question, the points and the lengths are validated', function (array $data, string $field) {
    examQuestionsTestAdd($this->exam, $data)->assertSessionHasErrors($field);

    expect(ExamQuestion::query()->count())->toBe(0);
})->with([
    'no question' => [['question' => ''], 'question'],
    'question too long' => [['question' => '<p>'.str_repeat('a', 10000).'</p>'], 'question'],
    'answer too long' => [['answer' => str_repeat('a', 10001)], 'answer'],
    'no points' => [['points' => ''], 'points'],
    'zero points' => [['points' => '0'], 'points'],
    'negative points' => [['points' => '-1'], 'points'],
    'text points' => [['points' => 'abc'], 'points'],
    'three decimals' => [['points' => '1.234'], 'points'],
    'too many points' => [['points' => '1001'], 'points'],
]);

test('a question can be changed and keeps its place', function () {
    examQuestionsTestMake($this->exam, 1, 'First');
    $second = examQuestionsTestMake($this->exam, 2, 'Second');

    $this->put(route('exams.questions.update', [$this->exam, $second]), [
        'question' => '<p>Changed <u>text</u></p><script>x</script>',
        'answer' => '<p>New</p>',
        'points' => '4',
    ])->assertSessionHasNoErrors();

    $second->refresh();

    expect($second->question)->toBe('<p>Changed <u>text</u></p>')
        ->and($second->answer)->toBe('<p>New</p>')
        ->and($second->points)->toBe('4.00')
        ->and($second->position)->toBe(2);
});

test('a question moves up and down by swapping with its neighbour, and stops at the ends', function () {
    $first = examQuestionsTestMake($this->exam, 1, 'First');
    $second = examQuestionsTestMake($this->exam, 2, 'Second');
    $third = examQuestionsTestMake($this->exam, 3, 'Third');

    $order = fn () => ExamQuestion::query()->orderBy('position')->pluck('id')->all();

    $this->patch(route('exams.questions.move', [$this->exam, $third]), ['direction' => 'up'])->assertSessionHasNoErrors();
    expect($order())->toBe([$first->id, $third->id, $second->id]);

    $this->patch(route('exams.questions.move', [$this->exam, $first]), ['direction' => 'down']);
    expect($order())->toBe([$third->id, $first->id, $second->id]);

    $this->patch(route('exams.questions.move', [$this->exam, $third]), ['direction' => 'up']);
    $this->patch(route('exams.questions.move', [$this->exam, $second]), ['direction' => 'down']);
    expect($order())->toBe([$third->id, $first->id, $second->id])
        ->and(ExamQuestion::query()->orderBy('position')->pluck('position')->all())->toBe([1, 2, 3]);
});

test('a move needs a known direction', function () {
    $question = examQuestionsTestMake($this->exam, 1);

    $this->patch(route('exams.questions.move', [$this->exam, $question]), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
    $this->patch(route('exams.questions.move', [$this->exam, $question]))->assertSessionHasErrors('direction');
});

test('deleting a question closes the gap in the numbering', function () {
    $first = examQuestionsTestMake($this->exam, 1, 'First');
    $second = examQuestionsTestMake($this->exam, 2, 'Second');
    $third = examQuestionsTestMake($this->exam, 3, 'Third');

    $this->delete(route('exams.questions.destroy', [$this->exam, $second]))->assertSessionHasNoErrors();

    expect(ExamQuestion::query()->orderBy('position')->pluck('position', 'id')->all())
        ->toBe([$first->id => 1, $third->id => 2]);
});

test('deleting the exam deletes its questions', function () {
    examQuestionsTestMake($this->exam, 1);
    examQuestionsTestMake($this->exam, 2);

    $this->delete(route('exams.destroy', $this->exam))->assertRedirect(route('exams.index'));

    expect(ExamQuestion::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('a question cannot be reached through another exam', function () {
    $other = examsTestExam($this->group);
    $question = examQuestionsTestMake($other, 1);

    $this->put(route('exams.questions.update', [$this->exam, $question]), ['question' => '<p>x</p>', 'points' => '1'])->assertNotFound();
    $this->patch(route('exams.questions.move', [$this->exam, $question]), ['direction' => 'up'])->assertNotFound();
    $this->delete(route('exams.questions.destroy', [$this->exam, $question]))->assertNotFound();

    expect($question->fresh()->question)->toBe('<p>Q</p>');
});

test('another center cannot see or change the questions of this center', function () {
    $question = examQuestionsTestMake($this->exam, 1);

    $this->actingAs(User::factory()->create());

    $this->get(route('exams.questions.index', $this->exam))->assertNotFound();
    examQuestionsTestAdd($this->exam)->assertNotFound();
    $this->put(route('exams.questions.update', [$this->exam, $question]), ['question' => '<p>x</p>', 'points' => '1'])->assertNotFound();
    $this->delete(route('exams.questions.destroy', [$this->exam, $question]))->assertNotFound();

    expect(ExamQuestion::query()->withoutGlobalScopes()->count())->toBe(1);
});

test('guests are sent to the login page', function () {
    app('auth')->forgetGuards();

    $this->get(route('exams.questions.index', $this->exam))->assertRedirect(route('login'));
    examQuestionsTestAdd($this->exam)->assertRedirect(route('login'));
});
