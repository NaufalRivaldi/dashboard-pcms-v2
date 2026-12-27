<?php

namespace App\Http\Requests;

use App\Rules\KeepsOwnAccountActive;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * Changes only the status of the record in the route.
 */
class RecordStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->record());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['bail', 'required', 'boolean', new KeepsOwnAccountActive($this->user(), $this->record())],
        ];
    }

    private function record(): ?Model
    {
        return Arr::first($this->route()->parameters(), fn (mixed $parameter): bool => $parameter instanceof Model);
    }
}
