<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use LogicException;

/**
 * One way to filter lists: the model names its filters in a `$filters` array, and every name has a scope
 * called `filter` + the name on the model (or on a shared trait the model uses).
 *
 *     protected array $filters = ['search', 'status'];   // needs filterSearch() and filterStatus()
 *
 *     Student::query()->filter(['search' => 'omar', 'status' => 'active'])
 *
 * The `filter` prefix keeps these scopes apart from every other scope and attribute of the model, so
 * input from the browser can only reach scopes written as filters. A name that is not in the array, has no
 * `filter...` scope, or has an empty value is ignored. Adding a filter = add its name and write its scope.
 *
 * `search` comes with this trait: list it in `$filters` and declare `$searchable`, the columns to look in.
 * A column of a relation is written `relation.column`; a column called `phone` is matched by its digits,
 * so a typed 010... finds a stored +20... number.
 *
 *     protected array $searchable = ['name', 'guardians.name', 'guardians.phone'];
 */
trait HasFilter
{
    /**
     * The filter names this model accepts.
     *
     * @return list<string>
     */
    public static function allowedFilters(): array
    {
        return static::declaredList('filters');
    }

    /**
     * The columns the search filter looks in.
     *
     * @return list<string>
     */
    public static function searchableColumns(): array
    {
        return static::declaredList('searchable');
    }

    /**
     * The scope that runs a filter name: "status" => "filterStatus".
     */
    public static function filterScopeName(string $filter): string
    {
        return 'filter'.Str::studly($filter);
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<array-key, mixed>  $filters  Filter name => value
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $allowed = static::allowedFilters();

        foreach ($filters as $name => $value) {
            if (! is_string($name) || ! in_array($name, $allowed, true) || $value === null || $value === '') {
                continue;
            }

            $scope = static::filterScopeName($name);

            if ($this->hasNamedScope($scope)) {
                $query->{$scope}($value);
            }
        }
    }

    /**
     * Rows where any searchable column contains the keyword.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function filterSearch(Builder $query, string $keyword): void
    {
        // "!" is the escape character, because "\\" is not an escape in SQLite and needs doubling in MySQL.
        $like = '%'.(string) preg_replace('/[!%_]/', '!$0', $keyword).'%';
        $phoneDigits = ltrim((string) preg_replace('/\D/', '', $keyword), '0');

        // Columns of one relation share one subquery: [relation => [column, ...]], '' is the model itself.
        $byRelation = [];

        foreach (static::searchableColumns() as $path) {
            $relation = str_contains($path, '.') ? Str::beforeLast($path, '.') : '';
            $byRelation[$relation][] = Str::afterLast($path, '.');
        }

        $query->where(function (Builder $search) use ($byRelation, $like, $phoneDigits): void {
            foreach ($byRelation as $relation => $columns) {
                $match = fn (Builder $target) => $target->where(function (Builder $group) use ($columns, $like, $phoneDigits): void {
                    foreach ($columns as $column) {
                        $pattern = $column === 'phone' ? ($phoneDigits === '' ? null : '%'.$phoneDigits.'%') : $like;

                        if ($pattern === null) {
                            continue;
                        }

                        // The column is wrapped by the grammar and comes from the model's own $searchable list, never from input.
                        $wrapped = $group->getQuery()->getGrammar()->wrap($group->getModel()->qualifyColumn($column));

                        // @phpstan-ignore argument.type
                        $group->orWhereRaw("{$wrapped} like ? escape '!'", [$pattern]);
                    }
                });

                if ($relation === '') {
                    $search->orWhere($match);
                } else {
                    $search->orWhereHas($relation, $match);
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    protected static function declaredList(string $property): array
    {
        if (! property_exists(static::class, $property)) {
            throw new LogicException(static::class." uses HasFilter, so it must declare a protected array \${$property}.");
        }

        /** @var list<string> */
        return (new self)->{$property};
    }
}
