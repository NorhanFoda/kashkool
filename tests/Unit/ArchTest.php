<?php

use App\Concerns\BelongsToOrganization;
use App\Concerns\HasFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\Finder\Finder;

/*
|--------------------------------------------------------------------------
| Architecture rules for the whole project
|--------------------------------------------------------------------------
|
| Controller  -> receives the request, calls ONE Action or Query, returns the response.
| Request     -> validates the input only (database checks live in app/Rules).
| Action      -> one business use case (the service layer), knows nothing about HTTP.
| Query       -> one read use case for a screen, final and invokable.
| Resource    -> shapes the response.
| Model       -> relations, casts, scopes; knows nothing about the layers above it.
| Filters     -> a model that filters lists uses HasFilter, names its filters in $filters and writes one scope
|                called filter<Name> per name (shared ones in a trait). Queries call ->filter($filters); no ad hoc ->when() filters.
|
| A new kind of file (Policies, Jobs, ...) gets its rule added here in the same task.
|
*/

arch('controllers only receive the request and return the response')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller')
    ->not->toUse([
        'Illuminate\Support\Facades\DB',
        'Illuminate\Database\Eloquent\Builder',
        'Illuminate\Database\Query\Builder',
    ]);

arch('form requests only validate the input')
    ->expect('App\Http\Requests')
    ->toHaveSuffix('Request')
    ->toExtend(FormRequest::class)
    ->not->toUse([
        'Illuminate\Support\Facades\DB',
        'App\Actions',
        'App\Queries',
    ]);

arch('resources only shape the response')
    ->expect('App\Http\Resources')
    ->toHaveSuffix('Resource')
    ->toExtend(JsonResource::class)
    ->not->toUse([
        'Illuminate\Support\Facades\DB',
        'App\Actions',
        'App\Queries',
    ]);

arch('validation rules stay independent from the HTTP layer')
    ->expect('App\Rules')
    ->toImplement(ValidationRule::class)
    ->not->toUse([
        'App\Http',
        'App\Actions',
        'App\Queries',
    ]);

// Fortify actions implement the package's contracts (create, reset, ...), so they are exempt.
arch('actions expose a handle method')
    ->expect('App\Actions')
    ->toHaveMethod('handle')
    ->ignoring('App\Actions\Fortify');

arch('actions know nothing about HTTP')
    ->expect('App\Actions')
    ->not->toUse([
        'App\Http',
        'Illuminate\Http',
        'Inertia',
    ])
    ->ignoring('App\Actions\Fortify');

arch('queries are final, invokable and free of HTTP code')
    ->expect('App\Queries')
    ->toBeFinal()
    ->toBeInvokable()
    ->not->toUse([
        'App\Http',
        'Illuminate\Http',
        'Inertia',
        'App\Actions',
    ]);

arch('models extend Eloquent')
    ->expect('App\Models')
    ->toExtend(Model::class)
    ->ignoring('App\Models\Scopes');

arch('models do not depend on the layers above them')
    ->expect('App\Models')
    ->not->toUse([
        'App\Http',
        'App\Actions',
        'App\Queries',
        'App\Rules',
    ]);

arch('global scopes implement the Scope contract')
    ->expect('App\Models\Scopes\Global')
    ->toImplement(Scope::class);

// Organization is the tenant itself, User is not a scoped tenant row and Plan is global product data, so all are exempt.
arch('every tenant model is isolated by organization')
    ->expect('App\Models')
    ->toUseTrait(BelongsToOrganization::class)
    ->ignoring([
        'App\Models\Organization',
        'App\Models\User',
        'App\Models\Plan',
        'App\Models\Scopes',
    ]);

arch('only models use the filter trait')
    ->expect(HasFilter::class)
    ->toOnlyBeUsedIn('App\Models');

arch('enums stay free of models and the layers above')
    ->expect('App\Enums')
    ->toBeEnums()
    ->not->toUse([
        'App\Models',
        'App\Http',
        'App\Actions',
        'App\Queries',
    ]);

arch('no debugging calls are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

/*
|--------------------------------------------------------------------------
| Source scan
|--------------------------------------------------------------------------
|
| Architecture expectations see which classes are used, not what is done with them, so a query chain
| inside a controller or a request passes them. These checks read the files and fail on any query or
| write in the HTTP layer; it belongs in an Action, a Query or a Rule.
|
*/

dataset('http layer files', function (): array {
    $root = dirname(__DIR__, 2);

    // Starter-kit controllers written before these rules. Move them to Actions when they are next touched,
    // then remove them from this list.
    $legacy = [
        'app/Http/Controllers/Settings/ProfileController.php',
        'app/Http/Controllers/Settings/SecurityController.php',
    ];

    $files = (new Finder)->files()->name('*.php')->in([
        $root.'/app/Http/Controllers',
        $root.'/app/Http/Requests',
        $root.'/app/Http/Resources',
    ]);

    $datasets = [];

    foreach ($files as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

        if (! in_array($relative, $legacy, true)) {
            $datasets[$relative] = [$file->getPathname()];
        }
    }

    return $datasets;
});

test('controllers, requests and resources contain no queries or writes', function (string $path) {
    $forbidden = ['::query(', '->where(', '->whereHas(', '->orderBy(', '->exists(', '->create(', '->save(', '->update(', '->delete(', 'DB::'];

    $source = (string) file_get_contents($path);

    $found = array_values(array_filter($forbidden, fn (string $needle): bool => str_contains($source, $needle)));

    expect($found)->toBe([]);
})->with('http layer files');

test('configuration is read only inside the config folder', function () {
    $files = (new Finder)->files()->name('*.php')->in(dirname(__DIR__, 2).'/app');

    $offenders = [];

    foreach ($files as $file) {
        if (preg_match('/\benv\(/', (string) file_get_contents($file->getPathname())) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

dataset('filterable models', function (): array {
    $datasets = [];

    foreach ((new Finder)->files()->name('*.php')->in(dirname(__DIR__, 2).'/app/Models')->depth(0) as $file) {
        $class = 'App\\Models\\'.$file->getBasename('.php');

        if (in_array(HasFilter::class, class_uses_recursive($class), true)) {
            $datasets[$class] = [$class];
        }
    }

    return $datasets;
});

test('every filter a model lists has a filter scope on that model', function (string $class) {
    $model = new $class;

    $withoutScope = array_values(array_filter(
        $class::allowedFilters(),
        fn (string $filter): bool => ! $model->hasNamedScope($class::filterScopeName($filter)),
    ));

    expect($class::allowedFilters())->not->toBe([])
        ->and($withoutScope)->toBe([]);
})->with('filterable models');

test('a model with the search filter declares the columns to search', function (string $class) {
    if (in_array('search', $class::allowedFilters(), true)) {
        expect($class::searchableColumns())->not->toBe([]);
    } else {
        expect(true)->toBeTrue();
    }
})->with('filterable models');

test('queries do not build their own text search, filters live in the model', function () {
    // Legacy searches written before HasFilter. Move each into its model's scopes when that model is converted,
    // then remove it from this list.
    $legacy = [
        'Admin/ListOrganizationsQuery.php',
        'Guardians/ListGuardiansQuery.php',
        'Guardians/SearchGuardiansQuery.php',
        'Messages/MessagesQuery.php',
    ];

    $offenders = [];

    foreach ((new Finder)->files()->name('*.php')->in(dirname(__DIR__, 2).'/app/Queries') as $file) {
        $relative = str_replace('\\', '/', $file->getRelativePathname());

        if (str_contains((string) file_get_contents($file->getPathname()), 'addcslashes(') && ! in_array($relative, $legacy, true)) {
            $offenders[] = $relative;
        }
    }

    expect($offenders)->toBe([]);
});
