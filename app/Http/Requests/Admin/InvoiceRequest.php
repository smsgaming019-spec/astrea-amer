<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        // Ignore completely empty item rows from the form.
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => filled($i['description'] ?? null) || filled($i['unit_price'] ?? null))
            ->values()->all();
        $this->merge(['items' => $items, 'currency' => strtoupper((string) $this->input('currency'))]);
    }

    public function rules(): array
    {
        return [
            'business_id' => [$this->route('invoice') ? 'prohibited' : 'required', 'integer', 'exists:businesses,id'],
            'subscription_id' => ['nullable', 'integer', 'exists:subscriptions,id'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'due_date' => ['nullable', 'date'],
            'tax' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }
}
