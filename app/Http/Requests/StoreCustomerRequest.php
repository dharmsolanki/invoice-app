<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\ValidGstin;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');
        if ($phone !== null) {
            $digits = preg_replace('/\D+/', '', $phone);
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            $phone = $digits === '' ? null : $digits;
        }

        $gstin = $this->input('gstin');
        if ($gstin !== null) {
            $gstin = strtoupper(trim($gstin));
        }

        $this->merge([
            'name'  => trim((string) $this->input('name')),
            'phone' => $phone,
            'gstin' => $gstin,
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;
        // Edit ke time customer ka apna id (naya banate waqt null). Apna phone/GSTIN duplicate na maane.
        $customerId = $this->route('customer');

        return [
            'name'    => ['required', 'string', 'min:2', 'max:255'],
            'phone'   => [
                'nullable',
                'regex:/^[6-9][0-9]{9}$/',
                Rule::unique('customers', 'phone')->where('user_id', $userId)->ignore($customerId),
            ],
            'email'   => ['nullable', 'email', 'max:255'],
            'gstin'   => [
                'nullable',
                new ValidGstin,
                // Supplier ka apna GSTIN customer me nahi chalega.
                function (string $attribute, mixed $value, \Closure $fail) {
                    $own = $this->user()->businessProfile?->gstin;

                    if ($own && strtoupper((string) $value) === strtoupper($own)) {
                        $fail('This is your own business GSTIN. You cannot add it as a customer.');
                    }
                },
                Rule::unique('customers', 'gstin')->where('user_id', $userId)->ignore($customerId),
            ],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Enter the customer name.',
            'name.min'       => 'Name must be at least 2 characters.',
            'phone.regex'    => 'Enter a valid 10-digit mobile number.',
            'phone.unique'   => 'A customer with this phone number already exists.',
            'email.email'    => 'Enter a valid email address.',
            'gstin.regex'    => 'Enter a valid 15-character GSTIN, for example 24ABCDE1234F1Z5.',
            'gstin.unique'   => 'A customer with this GSTIN already exists.',
            'address.max'    => 'Address can be up to 1000 characters.',
        ];
    }
}
