<?php

namespace App\Services;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class BusinessService
{
    public function __construct(
        private EntitlementService $entitlements,
        private AuditLogger $audit,
        private TenantContext $tenant,
    ) {
    }

    public function create(array $data, User $actor): Business
    {
        $data = self::oneName($data);
        $business = DB::transaction(function () use ($data, $actor) {
            $business = new Business($data);
            $business->forceFill(['status' => BusinessStatus::Active, 'is_demo' => false, 'created_by' => $actor->id])->save();

            $this->entitlements->syncLockedFeatures($business);
            $this->audit->log('business.created', $business, after: $business->only(['slug', 'name_en']), actor: $actor, businessId: $business->id);

            return $business;
        });

        // Every new website starts as a draft with each optional feature switched off, and gets its
        // permanent NFC link and QR code straight away.
        app(PageService::class)->ensure($business, $actor, ['widgets' => \App\Support\Widgets::allOff()]);
        app(\App\Services\Tracking\CardService::class)->ensureWebsiteLinks($business);

        return $business;
    }

    public function update(Business $business, array $data, User $actor): Business
    {
        $data = self::oneName($data);
        $before = $business->only(array_keys($data));
        $business->fill($data)->save();
        $this->audit->log('business.updated', $business, before: $before, after: $business->only(array_keys($data)), actor: $actor, businessId: $business->id);

        return $business;
    }

    /**
     * One business name (owner decision 2026-12-23): the forms send a single name, kept in name_en and shown
     * in both languages. A separate Arabic name is cleared when a form saves the name without one.
     */
    private static function oneName(array $data): array
    {
        if (array_key_exists('name_en', $data) && ! array_key_exists('name_ar', $data)) {
            $data['name_ar'] = null;
        }
        // One short description too (owner decision 2026-12-23): kept in description_en for both languages.
        if (array_key_exists('description_en', $data) && ! array_key_exists('description_ar', $data)) {
            $data['description_ar'] = null;
        }

        return $data;
    }

    public function changeStatus(Business $business, BusinessStatus $status, User $actor, ?string $reason = null): Business
    {
        $before = $business->status->value;
        $business->forceFill([
            'status' => $status,
            'suspension_cause' => $status === BusinessStatus::Suspended ? 'manual' : null,
        ])->save();

        $this->audit->log('business.status_changed', $business, before: ['status' => $before], after: ['status' => $status->value, 'reason' => $reason], actor: $actor, businessId: $business->id);

        return $business;
    }
}
