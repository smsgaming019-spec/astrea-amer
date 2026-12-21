<?php

namespace App\Http\Requests\Admin;

use App\Models\Business;
use App\Models\Price;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        $fromRequest = $this->route('activationRequest') !== null;

        return [
            'business_id' => [$fromRequest ? 'prohibited' : 'required', 'integer', 'exists:businesses,id'],
            // Only plans are recorded now (owner decision 2026-12-20); retired bundles stay in history.
            'bundle_id' => [$fromRequest ? 'prohibited' : 'required', 'integer', Rule::exists('bundles', 'id')->whereNotNull('tier')->where('is_active', true)],
            'price_id' => ['nullable', 'integer', 'exists:prices,id'],
            'amount' => ['required_without:price_id', 'nullable', 'numeric', 'min:0', 'max:9999999'],
            'currency' => ['required_without:price_id', 'nullable', 'string', 'size:3', 'alpha'],
            'period' => ['required', Rule::in(['monthly', 'yearly', 'one_time'])],
            'starts_at' => ['required', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'decision_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Dates are entered as days in the business's own timezone. */
    public function subscriptionData(Business $business): array
    {
        $v = $this->validated();
        $tz = $business->timezone;
        $price = isset($v['price_id']) ? Price::find($v['price_id']) : null;

        return [
            'price_id' => $price?->id,
            'amount' => $v['amount'] ?? $price?->amount,
            'currency' => strtoupper($v['currency'] ?? $price?->currency),
            'period' => $v['period'],
            'starts_at' => CarbonImmutable::parse($v['starts_at'], $tz)->startOfDay()->utc(),
            'expires_at' => isset($v['expires_at']) ? CarbonImmutable::parse($v['expires_at'], $tz)->endOfDay()->utc() : null,
            'grace_days' => (int) ($v['grace_days'] ?? config('astrea.default_grace_days')),
            'notes' => $v['notes'] ?? null,
        ];
    }
}
