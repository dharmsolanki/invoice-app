<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (is_array($items)) {
            // Bilkul khali rows hatao. Keys wahi rakho, taaki error sahi row par dikhe.
            $items = array_filter($items, function ($row) {
                return is_array($row) && (
                    filled($row['description'] ?? null) ||
                    filled($row['quantity'] ?? null) ||
                    filled($row['rate'] ?? null)
                );
            });

            $items = array_map(function ($row) {
                $row['description'] = trim((string) ($row['description'] ?? ''));
                return $row;
            }, $items);

            $this->merge(['items' => $items]);
        }
    }

    public function rules(): array
    {
        $userId  = $this->user()->id;
        $invoice = $this->user()->invoices()->find($this->route('invoice'));

        // Payment wale invoice me sirf due date aur notes badal sakte hain.
        if ($invoice && $invoice->hasActivePayments()) {
            return [
                'due_date' => ['nullable', 'date', 'after_or_equal:' . $invoice->invoice_date->toDateString()],
                'notes'    => ['nullable', 'string', 'max:1000'],
            ];
        }

        $hasGstin   = filled($this->user()->businessProfile?->gstin);
        $allowedGst = $hasGstin ? ['0', '0.25', '3', '5', '18', '40'] : ['0'];

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('user_id', $userId),
            ],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date'     => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'notes'        => ['nullable', 'string', 'max:1000'],

            'items'               => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.hsn_code'    => ['nullable', 'regex:/^(\d{4}|\d{6}|\d{8})$/'],
            'items.*.quantity'    => ['required', 'numeric', 'min:0.01', 'max:99999.99', 'decimal:0,2'],
            'items.*.rate'        => ['required', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'items.*.gst_rate'    => ['required', Rule::in($allowedGst)],
        ];
    }

    public function attributes(): array
    {
        $attrs = [
            'customer_id'  => 'customer',
            'invoice_date' => 'invoice date',
            'due_date'     => 'due date',
            'items'        => 'items',
        ];

        foreach (range(0, 49) as $i) {
            $n = $i + 1;
            $attrs["items.$i.description"] = "item $n description";
            $attrs["items.$i.hsn_code"]    = "item $n HSN code";
            $attrs["items.$i.quantity"]    = "item $n quantity";
            $attrs["items.$i.rate"]        = "item $n rate";
            $attrs["items.$i.gst_rate"]    = "item $n GST rate";
        }

        return $attrs;
    }

    public function messages(): array
    {
        return [
            'items.required'               => 'Add at least one item.',
            'items.min'                    => 'Add at least one item.',
            'items.max'                    => 'An invoice can have up to 50 items.',
            'customer_id.required'         => 'Choose a customer.',
            'customer_id.exists'           => 'Choose a customer from your list.',
            'invoice_date.before_or_equal' => 'Invoice date cannot be in the future.',
            'due_date.after_or_equal'      => 'Due date cannot be before the invoice date.',
            'items.*.hsn_code.regex'       => 'HSN code must be 4, 6 or 8 digits.',
            'items.*.gst_rate.in'          => filled($this->user()->businessProfile?->gstin)
                ? 'Choose a valid GST rate (0, 5, 18 or 40%).'
                : 'Add your GSTIN in Business profile to charge GST.',
        ];
    }
}