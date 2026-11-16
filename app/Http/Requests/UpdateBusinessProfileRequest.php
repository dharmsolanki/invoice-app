<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ValidGstin;

class UpdateBusinessProfileRequest extends FormRequest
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

        $upi = $this->input('upi_id');
        if ($upi !== null) {
            $upi = strtolower(trim($upi));
        }

        $this->merge([
            'business_name' => trim((string) $this->input('business_name')),
            'phone'         => $phone,
            'gstin'         => $gstin,
            'upi_id'        => $upi,
        ]);
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'min:2', 'max:255'],
            'gstin' => ['nullable', new ValidGstin],
            'address'       => ['nullable', 'string', 'max:1000'],
            'phone'         => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'email'         => ['nullable', 'email', 'max:255'],
            'upi_id'        => ['nullable', 'max:100', 'regex:/^[a-z0-9._-]{2,64}@[a-z][a-z0-9]{1,63}$/'],
            'declaration' => $this->user()->hasAcceptedDeclaration() ? ['nullable'] : ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'business_name.required' => 'Enter your business name.',
            'business_name.min'      => 'Business name must be at least 2 characters.',
            'gstin.regex'            => 'Enter a valid 15-character GSTIN, for example 24ABCDE1234F1Z5.',
            'phone.regex'            => 'Enter a valid 10-digit mobile number.',
            'email.email'            => 'Enter a valid email address.',
            'upi_id.regex'           => 'Enter a valid UPI ID, for example name@bank.',
            'declaration.accepted' => 'Accept the declaration to save your profile.',
        ];
    }
}
