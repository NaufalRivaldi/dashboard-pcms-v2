<?php

namespace App\Http\Requests\Master;

use App\Models\Subject;
use App\Support\NameNormalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends MasterDataRequest<Subject>
 */
class SubjectRequest extends MasterDataRequest
{
    private const int MAX_ALIASES = 50;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, Closure|ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100', $this->belongsToNoOtherSubject(...)],
            'aliases' => ['present', 'array', 'max:'.self::MAX_ALIASES],
            'aliases.*' => ['bail', 'string', 'max:100', $this->belongsToNoOtherSubject(...)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'aliases' => __('Other spellings'),
            'aliases.*' => __('Other spellings'),
        ];
    }

    protected function modelClass(): string
    {
        return Subject::class;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->clean($this->input('name'));
        $aliases = $this->input('aliases');

        $this->merge(['name' => $name]);

        if (is_array($aliases)) {
            $aliases = array_map($this->clean(...), $aliases);

            $this->merge(['aliases' => collect($aliases)->reject(fn (mixed $alias): bool => in_array($alias, [null, '', $name], true))
                ->uniqueStrict()
                ->values()
                ->all()]);
        }
    }

    private function clean(mixed $name): mixed
    {
        return is_string($name) ? NameNormalizer::normalize($name) : $name;
    }

    private function belongsToNoOtherSubject(string $attribute, string $name, Closure $fail): void
    {
        $otherSubject = Subject::query()
            ->whereKeyNot($this->record()?->id)
            ->where(fn (Builder $query) => $query
                ->where('name', $name)
                ->orWhereHas('aliases', fn (Builder $query) => $query->where('name', $name)))
            ->value('name');

        if ($otherSubject !== null) {
            $fail(__('":name" already belongs to the subject :subject.', ['name' => $name, 'subject' => $otherSubject]));
        }
    }
}
