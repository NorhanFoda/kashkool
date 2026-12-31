<?php

use App\Concerns\HasFilter;
use App\Enums\StudentStatus;
use App\Models\Exam;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

function filterTestStudent(User $owner, string $name, StudentStatus $status = StudentStatus::ACTIVE): Student
{
    return Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name, 'status' => $status]);
}

test('a listed filter runs its scope', function () {
    filterTestStudent($this->owner, 'Omar');
    filterTestStudent($this->owner, 'Salma', StudentStatus::INACTIVE);

    expect(Student::query()->filter(['status' => 'inactive'])->pluck('name')->all())->toBe(['Salma'])
        ->and(Student::query()->filter(['status' => StudentStatus::ACTIVE, 'search' => 'Om'])->pluck('name')->all())->toBe(['Omar']);
});

test('a filter that is not in the filters array is ignored even when a scope with that name exists', function () {
    filterTestStudent($this->owner, 'Omar');

    expect(Student::allowedFilters())->not->toContain('onRosterOfExam')
        ->and(Student::query()->filter(['onRosterOfExam' => new Exam])->count())->toBe(1);
});

test('a filter needs a scope with the filter prefix, other scopes are not reachable', function () {
    filterTestStudent($this->owner, 'Omar');
    filterTestStudent($this->owner, 'Salma', StudentStatus::INACTIVE);

    expect(Student::filterScopeName('status'))->toBe('filterStatus')
        ->and(Student::query()->filter(['filterStatus' => 'inactive', 'ofStatus' => 'inactive'])->count())->toBe(2);
});

test('search looks in the model and in the relations, and finds a phone by its digits', function () {
    $omar = filterTestStudent($this->owner, 'Omar');
    filterTestStudent($this->owner, 'Salma');
    $guardian = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Hassan', 'phone' => '+201012345678']);
    $omar->guardians()->attach($guardian->id, ['is_primary' => true]);

    foreach (['Omar', 'Hassan', '0101234'] as $term) {
        expect(Student::query()->filter(['search' => $term])->pluck('name')->all())->toBe(['Omar']);
    }

    expect(Student::query()->filter(['search' => 'abc'])->count())->toBe(0);
});

test('an unknown filter name is ignored', function () {
    filterTestStudent($this->owner, 'Omar');

    expect(Student::query()->filter(['nothing' => 'x', 'delete' => 1])->count())->toBe(1);
});

test('a listed filter without a scope is ignored', function () {
    $model = new class extends Model
    {
        use HasFilter;

        protected $table = 'students';

        /** @var list<string> */
        protected array $filters = ['ghost'];

        // Written without the prefix, so it is not a filter scope.
        protected function ghost(): void {}
    };

    expect($model::allowedFilters())->toBe(['ghost'])
        ->and($model::query()->filter(['ghost' => 'x'])->getQuery()->wheres)->toBe([]);
});

test('empty values do not filter', function () {
    filterTestStudent($this->owner, 'Omar');
    filterTestStudent($this->owner, 'Salma', StudentStatus::INACTIVE);

    expect(Student::query()->filter(['search' => '', 'status' => null])->count())->toBe(2);
});

test('an unknown status value leaves the list unfiltered', function () {
    filterTestStudent($this->owner, 'Omar');
    filterTestStudent($this->owner, 'Salma', StudentStatus::INACTIVE);

    expect(Student::query()->filter(['status' => 'all'])->count())->toBe(2);
});

test('search treats percent and underscore literally', function () {
    filterTestStudent($this->owner, 'Omar');
    filterTestStudent($this->owner, '100% Omar');

    expect(Student::query()->filter(['search' => '%'])->pluck('name')->all())->toBe(['100% Omar']);
});

test('a model that uses the trait without declaring filters fails loudly', function () {
    $model = new class extends Model
    {
        use HasFilter;

        protected $table = 'students';
    };

    $model::allowedFilters();
})->throws(LogicException::class);
