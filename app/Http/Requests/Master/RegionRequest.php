<?php

namespace App\Http\Requests\Master;

use App\Models\Region;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class RegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $region = $this->region();

        return $region === null
            ? $this->user()->can('create', Region::class)
            : $this->user()->can('update', $region);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, Unique|ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique(Region::class)->ignore($this->region())],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => Str::upper(trim($code))]);
        }
    }

    private function region(): ?Region
    {
        $region = $this->route('region');

        return $region instanceof Region ? $region : null;
    }
}
