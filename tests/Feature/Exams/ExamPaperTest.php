<?php

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/helpers.php';

function examPaperTestUpload(Exam $exam, ?UploadedFile $file = null): TestResponse
{
    return test()->post(route('exams.paper.store', $exam), [
        'paper' => $file ?? UploadedFile::fake()->create('Midterm exam.pdf', 100, 'application/pdf'),
    ]);
}

beforeEach(function () {
    Storage::fake(Exam::PAPER_DISK);

    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->exam = examsTestExam($this->group, ['title' => 'Midterm']);
});

test('a PDF is attached, stored privately under a random name and shown on the page', function () {
    // A fake file made with create() has no bytes, so this one gets real content to measure.
    $content = '%PDF-1.4 a small exam';

    examPaperTestUpload($this->exam, UploadedFile::fake()->createWithContent('Midterm exam.pdf', $content))->assertSessionHasNoErrors();

    $this->exam->refresh();

    expect($this->exam->paper_path)->toStartWith('exam-papers/'.$this->exam->organization_id.'/')
        ->and($this->exam->paper_path)->toEndWith('.pdf')
        ->and($this->exam->paper_path)->not->toContain('Midterm')
        ->and($this->exam->paper_name)->toBe('Midterm exam.pdf')
        ->and($this->exam->paper_size)->toBe(strlen($content));

    Storage::disk(Exam::PAPER_DISK)->assertExists($this->exam->paper_path);

    $this->get(route('exams.questions.index', $this->exam))->assertInertia(fn (Assert $page) => $page
        ->where('exam.has_paper', true)
        ->where('exam.paper_name', 'Midterm exam.pdf')
        ->where('exam.paper_size', strlen($content)));
});

test('a new PDF replaces the old one and the old file is removed', function () {
    examPaperTestUpload($this->exam);
    $old = $this->exam->fresh()->paper_path;

    examPaperTestUpload($this->exam, UploadedFile::fake()->create('Second.pdf', 50, 'application/pdf'))->assertSessionHasNoErrors();

    $new = $this->exam->fresh();

    expect($new->paper_path)->not->toBe($old)
        ->and($new->paper_name)->toBe('Second.pdf');

    Storage::disk(Exam::PAPER_DISK)->assertMissing($old);
    Storage::disk(Exam::PAPER_DISK)->assertExists($new->paper_path);
});

test('only a PDF of 5 MB or less is accepted', function (string $name, int $kilobytes, string $mime, bool $accepted) {
    $response = examPaperTestUpload($this->exam, UploadedFile::fake()->create($name, $kilobytes, $mime));

    if ($accepted) {
        $response->assertSessionHasNoErrors();
        expect($this->exam->fresh()->paper_path)->not->toBeNull();

        return;
    }

    $response->assertSessionHasErrors('paper');
    expect($this->exam->fresh()->paper_path)->toBeNull()
        ->and(Storage::disk(Exam::PAPER_DISK)->allFiles())->toBe([]);
})->with([
    'exactly 5 MB' => ['exam.pdf', 5120, 'application/pdf', true],
    'over 5 MB' => ['exam.pdf', 5121, 'application/pdf', false],
    'a Word file' => ['exam.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', false],
    'a text file renamed to pdf' => ['exam.pdf', 10, 'text/plain', false],
    'a picture' => ['exam.png', 10, 'image/png', false],
    'a script' => ['exam.php', 10, 'application/x-httpd-php', false],
]);

test('a PDF is required', function () {
    $this->post(route('exams.paper.store', $this->exam), [])->assertSessionHasErrors('paper');
});

test('the attached PDF opens in the browser', function () {
    examPaperTestUpload($this->exam);

    $response = $this->get(route('exams.paper.show', $this->exam))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

test('there is nothing to open without a PDF, or when the file is gone', function () {
    $this->get(route('exams.paper.show', $this->exam))->assertNotFound();

    examPaperTestUpload($this->exam);
    Storage::disk(Exam::PAPER_DISK)->delete($this->exam->fresh()->paper_path);

    $this->get(route('exams.paper.show', $this->exam))->assertNotFound();
});

test('removing the PDF deletes the file and its details', function () {
    examPaperTestUpload($this->exam);
    $path = $this->exam->fresh()->paper_path;

    $this->delete(route('exams.paper.destroy', $this->exam))->assertSessionHasNoErrors();

    $this->exam->refresh();

    expect($this->exam->paper_path)->toBeNull()
        ->and($this->exam->paper_name)->toBeNull()
        ->and($this->exam->paper_size)->toBeNull();

    Storage::disk(Exam::PAPER_DISK)->assertMissing($path);
});

test('removing a PDF that is not there does nothing', function () {
    $this->delete(route('exams.paper.destroy', $this->exam))->assertSessionHasNoErrors();

    expect($this->exam->fresh()->paper_path)->toBeNull();
});

test('deleting the exam deletes its PDF', function () {
    examPaperTestUpload($this->exam);
    $path = $this->exam->fresh()->paper_path;

    $this->delete(route('exams.destroy', $this->exam));

    Storage::disk(Exam::PAPER_DISK)->assertMissing($path);
});

test('another center cannot open, replace or remove the PDF', function () {
    examPaperTestUpload($this->exam);
    $path = $this->exam->fresh()->paper_path;

    $this->actingAs(User::factory()->create());

    $this->get(route('exams.paper.show', $this->exam))->assertNotFound();
    examPaperTestUpload($this->exam)->assertNotFound();
    $this->delete(route('exams.paper.destroy', $this->exam))->assertNotFound();

    Storage::disk(Exam::PAPER_DISK)->assertExists($path);
});

test('the print page has the center, the group, the date and the questions in order', function () {
    ExamQuestion::factory()->create(['organization_id' => $this->exam->organization_id, 'exam_id' => $this->exam->id, 'position' => 2, 'question' => '<p>Second</p>', 'answer' => '<ul><li>x</li></ul>', 'points' => '3.50']);
    ExamQuestion::factory()->create(['organization_id' => $this->exam->organization_id, 'exam_id' => $this->exam->id, 'position' => 1, 'question' => '<p>First</p>', 'points' => '1.00']);

    Organization::query()->whereKey($this->owner->organization_id)->update(['name' => 'Nour Center']);

    $this->get(route('exams.paper.print', $this->exam))->assertInertia(fn (Assert $page) => $page
        ->component('exams/Print')
        ->where('exam.center_name', 'Nour Center')
        ->where('exam.group_name', 'Math')
        ->where('exam.title', 'Midterm')
        ->where('exam.date', $this->exam->date->toDateString())
        ->has('questions', 2)
        ->where('questions.0.question', '<p>First</p>')
        ->where('questions.0.answer', null)
        ->where('questions.1.answer', '<ul><li>x</li></ul>')
        ->where('questions.1.points', 3.5));
});

test('the print page of another center is not found, and guests go to the login page', function () {
    $this->actingAs(User::factory()->create());
    $this->get(route('exams.paper.print', $this->exam))->assertNotFound();

    app('auth')->forgetGuards();
    $this->get(route('exams.paper.print', $this->exam))->assertRedirect(route('login'));
    $this->get(route('exams.paper.show', $this->exam))->assertRedirect(route('login'));
});
