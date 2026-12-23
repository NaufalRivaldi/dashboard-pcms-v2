<?php

namespace App\Http\Requests\Reports;

use App\Enums\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ReportPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('report'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string|Enum>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PaymentType::class)],
            'payer_name' => ['required', 'string', 'max:255'],
            'amount' => ['bail', 'required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('Type'),
            'payer_name' => __('Payer'),
            'amount' => __('Amount'),
        ];
    }
}
