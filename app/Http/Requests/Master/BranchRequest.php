<?php

namespace App\Http\Requests\Master;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Region;
use App\Models\SubRegion;
use App\Models\User;
use App\Rules\ActiveOrUnchanged;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * @extends CodedRecordRequest<Branch>
 */
class BranchRequest extends CodedRecordRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $branch = $this->record();

        return [
            ...$rules,
            'code' => [...$rules['code'], 'regex:/^[A-Z0-9]+$/'],
            'region_id' => ['bail', 'required', 'integer', new ActiveOrUnchanged(Region::query(), $branch?->region_id)],
            'sub_region_id' => ['bail', 'required', 'integer', new ActiveOrUnchanged(SubRegion::query(), $branch?->sub_region_id)],
            'owner_id' => ['bail', 'required', 'integer', new ActiveOrUnchanged(User::query()->where('role', UserRole::Owner), $branch?->owner_id)],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'region_id' => __('Region'),
            'sub_region_id' => __('Sub-region'),
            'owner_id' => __('Owner'),
            'latitude' => __('Latitude'),
            'longitude' => __('Longitude'),
        ];
    }

    protected function modelClass(): string
    {
        return Branch::class;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        foreach (['latitude', 'longitude'] as $coordinate) {
            $value = $this->input($coordinate);

            if (is_string($value)) {
                $this->merge([$coordinate => str_replace(',', '.', $value)]);
            }
        }
    }
}
