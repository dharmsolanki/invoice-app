<?php

namespace App\Http\Requests;

use App\Services\PaymentRecorder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $ref = $this->input('reference');

        $ifsc = $this->input('cheque_ifsc');

        $this->merge([
            'reference'   => $ref === null ? null : (strtoupper(trim($ref)) ?: null),
            'cheque_ifsc' => $ifsc === null ? null : (strtoupper(trim($ifsc)) ?: null),
        ]);
    }

    public function rules(): array
    {
        return [
            'amount'       => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'paid_on'      => ['required', 'date', 'before_or_equal:today'],
            'method'       => ['required', Rule::in(PaymentRecorder::METHODS)],
            'reference'    => [
                Rule::requiredIf(fn() => in_array($this->input('method'), ['upi', 'bank_transfer', 'cheque'], true)),
                'nullable',
                'regex:/^[A-Z0-9\-\/]{4,40}$/',
            ],
            'notes'        => ['nullable', 'string', 'max:500'],
            'client_token' => ['required', 'string', 'max:40', 'alpha_dash'],
            'confirm_shared_reference' => ['nullable', 'boolean'],
            'cheque_ifsc' => ['nullable', 'string', 'max:11'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required'         => 'Enter the amount received.',
            'amount.numeric'          => 'Enter the amount as a number.',
            'amount.decimal'          => 'Amount can have up to 2 decimals.',
            'amount.min'              => 'Enter an amount above 0.',
            'paid_on.required'        => 'Choose the payment date.',
            'paid_on.before_or_equal' => 'Payment date cannot be in the future.',
            'method.required'         => 'Choose how the payment was made.',
            'method.in'               => 'Choose a valid payment method.',
            'reference.required'      => 'Enter the UTR / reference number.',
            'reference.regex'         => 'Use letters, numbers, - and / only (4 to 40 characters).',
        ];
    }
}
