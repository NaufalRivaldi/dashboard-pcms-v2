<?php

namespace App\Http\Requests\Master;

use App\Models\EducationLevel;
use App\Support\NameNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * @extends MasterDataRequest<EducationLevel>
 */
class EducationLevelRequest extends MasterDataRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100', Rule::unique(EducationLevel::class)->ignore($this->record())],
            'color' => ['nullable', 'string', 'hex_color', 'size:7'],
            'sort_order' => ['required', 'integer', 'between:0,999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'color' => __('Color'),
            'sort_order' => __('Order'),
        ];
    }

    protected function modelClass(): string
    {
        return EducationLevel::class;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $color = $this->input('color');

        $this->merge([
            'name' => is_string($name) ? NameNormalizer::normalize($name) : $name,
            'color' => is_string($color) ? Str::lower($color) : $color,
        ]);
    }
}
