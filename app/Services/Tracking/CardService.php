<?php

namespace App\Services\Tracking;

use App\Models\Business;
use App\Models\NfcCard;
use App\Models\QrCode;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * NFC and QR center: card stock, assignment, status, destinations and QR codes.
 * Every change is audited. Only the Super Admin calls the card methods; owners only read.
 */
class CardService
{
    public const MAX_BATCH = 500;

    public function __construct(
        private TenantContext $tenant,
        private AuditLogger $audit,
        private CodeGenerator $codes,
        private EntitlementService $entitlements,
    ) {
    }

    /** Create a batch of card IDs, unassigned or assigned straight to one business. */
    public function createBatch(int $count, array $attributes, ?Business $business, User $actor): Collection
    {
        $count = max(1, min(self::MAX_BATCH, $count));
        if ($business) {
            $this->assertPurposeAllowed($business, $attributes['purpose']);
        }

        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($count, $attributes, $business, $actor) {
            $cards = collect();
            for ($i = 0; $i < $count; $i++) {
                $card = new NfcCard;
                $card->forceFill([
                    'uid' => $this->codes->unique(),
                    'purpose' => $attributes['purpose'],
                    'chip_type' => $attributes['chip_type'],
                    'card_color' => $attributes['card_color'],
                    'form' => $attributes['form'],
                    'label' => $attributes['label'] ?? null,
                    'business_id' => $business?->id,
                    'status' => $business ? 'active' : 'unassigned',
                    'assigned_at' => $business ? now() : null,
                    'created_by' => $actor->id,
                ])->save();
                $cards->push($card);
            }
            $this->audit->log('nfc.batch_created', $business, after: [
                'count' => $count, 'uids' => $cards->pluck('uid')->all(), 'purpose' => $attributes['purpose'], 'chip_type' => $attributes['chip_type'],
            ], actor: $actor, businessId: $business?->id);

            return $cards;
        }));
    }

    public function assign(NfcCard $card, Business $business, string $purpose, User $actor): void
    {
        $this->assertPurposeAllowed($business, $purpose);

        $this->tenant->asPlatform(fn () => DB::transaction(function () use ($card, $business, $purpose, $actor) {
            $card = NfcCard::whereKey($card->id)->lockForUpdate()->firstOrFail();
            $before = $card->only(['business_id', 'purpose', 'status']);
            $card->forceFill([
                'business_id' => $business->id, 'purpose' => $purpose, 'status' => 'active', 'assigned_at' => now(),
                // A card moving to another business starts on that business's page.
                'destination_url' => $before['business_id'] === $business->id ? $card->destination_url : null,
            ])->save();
            $this->audit->log('nfc.assigned', $card, before: $before, after: $card->only(['business_id', 'purpose', 'status']), actor: $actor, businessId: $business->id);
        }));
    }

    public function unassign(NfcCard $card, User $actor, string $reason): void
    {
        $this->tenant->asPlatform(fn () => DB::transaction(function () use ($card, $actor, $reason) {
            $card = NfcCard::whereKey($card->id)->lockForUpdate()->firstOrFail();
            $before = $card->only(['business_id', 'purpose', 'status', 'destination_url']);
            $card->forceFill(['business_id' => null, 'status' => 'unassigned', 'destination_url' => null, 'assigned_at' => null])->save();
            $this->audit->log('nfc.unassigned', $card, before: $before, after: ['reason' => $reason], actor: $actor, businessId: $before['business_id']);
        }));
    }

    public function setStatus(NfcCard $card, string $status, User $actor, ?string $reason = null): void
    {
        if (! in_array($status, ['active', 'inactive', 'lost'], true) || ! $card->business_id) {
            throw ValidationException::withMessages(['status' => __('nfc.status_needs_business')]);
        }

        $this->tenant->asPlatform(function () use ($card, $status, $actor, $reason) {
            $before = $card->status;
            $card->forceFill(['status' => $status])->save();
            $this->audit->log('nfc.status_changed', $card, before: ['status' => $before], after: ['status' => $status, 'reason' => $reason], actor: $actor, businessId: $card->business_id);
        });
    }

    public function update(NfcCard $card, array $data, User $actor): void
    {
        $this->tenant->asPlatform(function () use ($card, $data, $actor) {
            $before = $card->only(['label', 'destination_url', 'notes']);
            $card->forceFill([
                'label' => $data['label'] ?? null,
                'destination_url' => ($data['destination_url'] ?? null) ?: null,
                'notes' => $data['notes'] ?? null,
            ])->save();
            $after = $card->only(['label', 'destination_url', 'notes']);
            if ($before !== $after) {
                $this->audit->log($before['destination_url'] !== $after['destination_url'] ? 'nfc.destination_changed' : 'nfc.updated', $card, before: $before, after: $after, actor: $actor, businessId: $card->business_id);
            }
        });
    }

    public function createQr(Business $business, array $data, User $actor): QrCode
    {
        return $this->tenant->asPlatform(function () use ($business, $data, $actor) {
            $qr = new QrCode;
            $qr->forceFill([
                'code' => $this->codes->unique(), 'business_id' => $business->id, 'purpose' => 'main_page',
                'label' => $data['label'] ?? null, 'destination_url' => ($data['destination_url'] ?? null) ?: null,
                'status' => 'active', 'created_by' => $actor->id,
            ])->save();
            $this->audit->log('qr.created', $qr, after: $qr->only(['code', 'label', 'destination_url']), actor: $actor, businessId: $business->id);

            return $qr;
        });
    }

    public function updateQr(QrCode $qr, array $data, User $actor): void
    {
        $this->tenant->asPlatform(function () use ($qr, $data, $actor) {
            $before = $qr->only(['label', 'destination_url', 'status']);
            $qr->forceFill([
                'label' => $data['label'] ?? null,
                'destination_url' => ($data['destination_url'] ?? null) ?: null,
                'status' => $data['status'] ?? $qr->status,
            ])->save();
            $after = $qr->only(['label', 'destination_url', 'status']);
            if ($before !== $after) {
                $this->audit->log('qr.updated', $qr, before: $before, after: $after, actor: $actor, businessId: $qr->business_id);
            }
        });
    }

    /** Every business has one main QR code, made the first time it is needed. */
    public function ensureMainQr(Business $business): QrCode
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($business) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            $qr = QrCode::where('business_id', $business->id)->whereNull('label')->where('purpose', 'main_page')->orderBy('id')->first();
            if ($qr) {
                return $qr;
            }
            $qr = new QrCode;
            $qr->forceFill(['code' => $this->codes->unique(), 'business_id' => $business->id, 'purpose' => 'main_page', 'status' => 'active'])->save();
            $this->audit->log('qr.created', $qr, after: ['code' => $qr->code, 'main' => true], actor: null, businessId: $business->id);

            return $qr;
        }));
    }

    /**
     * Every website gets, automatically and once: a permanent NFC link (DOMAIN/t/{uid}, ready to program onto
     * a card) and the main QR code (DOMAIN/q/{code}). Both resolve the business at every tap/scan, so they keep
     * working after a new design, a new slug or a new destination. Existing cards and codes are never touched.
     *
     * @return array{nfc: NfcCard, qr: QrCode}
     */
    public function ensureWebsiteLinks(Business $business): array
    {
        $qr = $this->ensureMainQr($business);

        $nfc = $this->tenant->asPlatform(fn () => DB::transaction(function () use ($business) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            $card = NfcCard::where('business_id', $business->id)->where('is_website_link', true)->orderBy('id')->first();
            if ($card) {
                return $card;
            }
            $card = new NfcCard;
            $card->forceFill([
                'uid' => $this->codes->unique(), 'business_id' => $business->id, 'purpose' => 'main_page', 'is_website_link' => true,
                'chip_type' => 'ntag215', 'card_color' => 'black', 'form' => 'card', 'status' => 'active', 'assigned_at' => now(),
            ])->save();
            $this->audit->log('nfc.website_link_created', $card, after: ['uid' => $card->uid], actor: null, businessId: $business->id);

            return $card;
        }));

        return ['nfc' => $nfc, 'qr' => $qr];
    }

    /**
     * The business card's own permanent NFC link and QR code, made once (owner request 2026-12-24).
     *
     * @return array{nfc: NfcCard, qr: QrCode}
     */
    public function ensureBusinessCardLinks(Business $business): array
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($business) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            $card = NfcCard::where('business_id', $business->id)->where('is_business_card_link', true)->orderBy('id')->first();
            if (! $card) {
                $card = new NfcCard;
                $card->forceFill([
                    'uid' => $this->codes->unique(), 'business_id' => $business->id, 'purpose' => 'business_card', 'is_business_card_link' => true,
                    'chip_type' => 'ntag215', 'card_color' => 'black', 'form' => 'card', 'status' => 'active', 'assigned_at' => now(),
                ])->save();
                $this->audit->log('nfc.business_card_link_created', $card, after: ['uid' => $card->uid], actor: null, businessId: $business->id);
            }
            $qr = QrCode::where('business_id', $business->id)->where('purpose', 'business_card')->orderBy('id')->first();
            if (! $qr) {
                $qr = new QrCode;
                $qr->forceFill(['code' => $this->codes->unique(), 'business_id' => $business->id, 'purpose' => 'business_card', 'status' => 'active'])->save();
                $this->audit->log('qr.created', $qr, after: ['code' => $qr->code, 'purpose' => 'business_card'], actor: null, businessId: $business->id);
            }

            return ['nfc' => $card, 'qr' => $qr];
        }));
    }

    /** Taps and scans of the business card link and QR code only. */
    public function businessCardCounts(Business $business, array $links, int $days = 30): array
    {
        $visits = fn () => \App\Models\PageVisit::where('business_id', $business->id)->where('visited_at', '>=', now()->subDays($days));

        return $this->tenant->forBusiness($business->id, fn () => [
            'nfc' => $visits()->where('nfc_card_id', $links['nfc']->id)->count(),
            'qr' => $visits()->where('qr_code_id', $links['qr']->id)->count(),
            'days' => $days,
        ]);
    }

    /** Taps and scans of a business in the last N days, by source (real counted visits only). */
    public function sourceCounts(Business $business, int $days = 30): array
    {
        $rows = $this->tenant->forBusiness($business->id, fn () => \App\Models\PageVisit::where('business_id', $business->id)
            ->where('visited_at', '>=', now()->subDays($days))->whereIn('source', ['nfc', 'qr'])
            ->selectRaw('source, count(*) as n')->groupBy('source')->pluck('n', 'source'));

        return ['nfc' => (int) ($rows['nfc'] ?? 0), 'qr' => (int) ($rows['qr'] ?? 0), 'days' => $days];
    }

    /** Where a website link leads right now (for "Test destination"; nothing is counted). */
    public function destination(Business $business, string $kind): string
    {
        $links = $this->ensureWebsiteLinks($business);
        $row = $kind === 'qr' ? $links['qr'] : $links['nfc'];

        return $row->destination_url ?: route('page.show', ['slug' => $business->slug, 'src' => 'test']);
    }
    /** Loyalty cards only for businesses whose loyalty card feature is unlocked. */
    private function assertPurposeAllowed(Business $business, string $purpose): void
    {
        if ($purpose === 'loyalty' && ! $this->entitlements->isEnabled($business, 'loyalty_card')) {
            throw ValidationException::withMessages(['purpose' => __('nfc.loyalty_locked')]);
        }
    }
}
