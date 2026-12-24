<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/**
 * Searches, filters, sorts and pages a list from the URL. Anything the list did not declare is ignored.
 *
 * @template TModel of Model
 */
final class TableQuery
{
    private const array PAGE_SIZES = [10, 25, 50, 100];

    /** @var list<literal-string> */
    private array $searchable = [];

    /** @var array<string, list<literal-string>> */
    private array $searchableRelations = [];

    /** @var list<literal-string> */
    private array $sortable = [];

    private string $defaultSort = 'id';

    /** @var array<string, list<string>> */
    private array $filterable = [];

    /** @var array<string, array<string, Closure(Builder<TModel>): mixed>> */
    private array $conditions = [];

    /**
     * @param  Builder<TModel>  $query
     */
    private function __construct(
        private readonly Builder $query,
        private readonly Request $request,
    ) {}

    /**
     * @template TQueryModel of Model
     *
     * @param  Builder<TQueryModel>  $query
     * @return self<TQueryModel>
     */
    public static function for(Builder $query, Request $request): self
    {
        return new self($query, $request);
    }

    /**
     * @param  literal-string  ...$columns
     * @return $this
     */
    public function searchable(string ...$columns): self
    {
        $this->searchable = array_values($columns);

        return $this;
    }

    /**
     * Also search columns of related records.
     *
     * @param  literal-string  ...$columns
     * @return $this
     */
    public function searchableRelation(string $relation, string ...$columns): self
    {
        $this->searchableRelations[$relation] = array_values($columns);

        return $this;
    }

    /**
     * @param  list<literal-string>  $columns
     * @param  string  $default  A column, prefixed with "-" for descending order.
     * @return $this
     */
    public function sortable(array $columns, string $default): self
    {
        $this->sortable = $columns;
        $this->defaultSort = $default;

        return $this;
    }

    /**
     * @param  array<string, list<string>>  $filters  Accepted values per column.
     * @return $this
     */
    public function filterable(array $filters): self
    {
        $this->filterable = $filters;

        return $this;
    }

    /**
     * Also accept a filter value that stands for more than one column.
     *
     * @param  Closure(Builder<TModel>): mixed  $condition
     * @return $this
     */
    public function filterableAs(string $filter, string $value, Closure $condition): self
    {
        $this->conditions[$filter][$value] = $condition;

        return $this;
    }

    /**
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(): LengthAwarePaginator
    {
        $query = $this->query->clone();

        $this->applySearch($query);
        $this->applyFilters($query);
        $this->applySort($query);

        $total = $query->toBase()->getCountForPagination();
        $lastPage = max(1, (int) ceil($total / $this->perPage()));
        $page = min(Paginator::resolveCurrentPage(), $lastPage);

        return $query->paginate($this->perPage(), page: $page, total: $total)->withQueryString();
    }

    /**
     * @return array{search: string, sort: string, filter: array<string, string>, per_page: int}
     */
    public function state(): array
    {
        return [
            'search' => $this->search(),
            'sort' => $this->sort(),
            'filter' => $this->filters(),
            'per_page' => $this->perPage(),
        ];
    }

    /**
     * @param  Builder<TModel>  $query
     */
    private function applySearch(Builder $query): void
    {
        if ($this->search() === '' || ($this->searchable === [] && $this->searchableRelations === [])) {
            return;
        }

        // Postgres compares letter case and SQLite has no default escape character, so the query handles both itself.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($this->search())).'%';

        $query->where(function (Builder $query) use ($pattern): void {
            $this->orWhereAnyContains($query, $this->searchable, $pattern);

            foreach ($this->searchableRelations as $relation => $columns) {
                $query->orWhereHas($relation, fn (Builder $query) => $query->where(
                    fn (Builder $query) => $this->orWhereAnyContains($query, $columns, $pattern),
                ));
            }
        });
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  list<literal-string>  $columns
     */
    private function orWhereAnyContains(Builder $query, array $columns, string $pattern): void
    {
        foreach ($columns as $column) {
            $query->orWhereRaw("lower({$column}) like ? escape '!'", [$pattern]);
        }
    }

    /**
     * @param  Builder<TModel>  $query
     */
    private function applyFilters(Builder $query): void
    {
        foreach ($this->filters() as $column => $value) {
            $condition = $this->conditions[$column][$value] ?? null;

            if ($condition !== null) {
                $condition($query);
            } else {
                $query->where($query->qualifyColumn($column), $value);
            }
        }
    }

    /**
     * @param  Builder<TModel>  $query
     */
    private function applySort(Builder $query): void
    {
        $sort = $this->sort();
        $column = array_find($this->sortable, fn (string $column): bool => $column === $this->columnOf($sort)) ?? 'id';

        // Databases disagree on where empty values belong, so they always go last.
        $query
            ->orderByRaw("{$column} is null")
            ->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy($query->getModel()->getQualifiedKeyName());
    }

    private function search(): string
    {
        $search = $this->request->query('search');

        return is_string($search) && mb_check_encoding($search, 'UTF-8') ? trim($search) : '';
    }

    private function sort(): string
    {
        $sort = $this->request->query('sort');

        return is_string($sort) && in_array($this->columnOf($sort), $this->sortable, true)
            ? $sort
            : $this->defaultSort;
    }

    private function columnOf(string $sort): string
    {
        return str_starts_with($sort, '-') ? substr($sort, 1) : $sort;
    }

    /**
     * @return array<string, string>
     */
    private function filters(): array
    {
        $requested = $this->request->query('filter');

        if (! is_array($requested)) {
            return [];
        }

        $filters = [];

        foreach ([...$this->filterable, ...array_map(array_keys(...), $this->conditions)] as $column => $acceptedValues) {
            $value = $requested[$column] ?? null;

            if (is_string($value) && in_array($value, $acceptedValues, true)) {
                $filters[$column] = $value;
            }
        }

        return $filters;
    }

    private function perPage(): int
    {
        $perPage = filter_var($this->request->query('per_page'), FILTER_VALIDATE_INT);

        return in_array($perPage, self::PAGE_SIZES, true) ? $perPage : self::PAGE_SIZES[0];
    }
}
