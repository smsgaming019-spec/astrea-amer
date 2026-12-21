<?php

namespace App\Services\Admin;

use App\Enums\BusinessStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\PageVisit;
use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementService;
use App\Support\AdminAttention;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Super Admin Overview (unified brief part 5). Every figure comes straight from the database; demo
 * businesses are always left out. Money is shown per currency — amounts in different currencies are
 * never added together.
 */
class OverviewService
{
    public const EXPIRING_DAYS = 7;

    public const EXPIRED_LOOKBACK_DAYS = 30;

    /** Audit actions behind each "Recent activity" tab. */
    public const ACTIVITY = [
        'businesses' => ['business.created'],
        'payments' => ['invoice.paid', 'subscription.renewed', 'activation.payment_verified', 'activation.approved'],
        'subscriptions' => ['subscription.created', 'subscription.started', 'subscription.replaced', 'subscription.expired', 'subscription.cancelled', 'bundle.unlocked'],
        'websites' => ['page.published'],
        'admin' => null, // everything done by a Super Admin
    ];

    public function __construct(private EntitlementService $entitlements, private AdminAttention $attention)
    {
    }

    /** Section 1: the headline numbers. */
    public function kpis(): array
    {
        $real = $this->realIds();
        $byStatus = Business::where('is_demo', false)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $total = (int) $byStatus->sum();
        $active = (int) ($byStatus[BusinessStatus::Active->value] ?? 0);
        $now = CarbonImmutable::now();

        $sources = PageVisit::whereIn('business_id', $real)->whereIn('source', ['nfc', 'qr'])->selectRaw('source, count(*) n')->groupBy('source')->pluck('n', 'source');

        return [
            'businesses' => $total,
            'active' => $active,
            'inactive' => $total - $active,
            'websites' => Page::whereIn('business_id', $real)->whereNotNull('published_version_id')->count(),
            'revenue_month' => $this->revenue($now->startOfMonth(), $now),
            'revenue_year' => $this->revenue($now->startOfYear(), $now),
            'subscriptions' => Subscription::whereIn('business_id', $real)->where('status', 'active')->whereNotNull('bundle_id')->whereIn('bundle_id', Bundle::whereNotNull('tier')->select('id'))->count(),
            'nfc' => (int) ($sources['nfc'] ?? 0),
            'qr' => (int) ($sources['qr'] ?? 0),
        ];
    }

    /** Section 2: what needs the Super Admin now. */
    public function actions(User $admin): array
    {
        $real = $this->realIds();

        return [
            'requests' => $this->attention->pendingRequests(),
            'expiring' => Subscription::whereIn('business_id', $real)->where('status', 'active')->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(self::EXPIRING_DAYS)])->orderBy('expires_at')->get(),
            'expired' => Subscription::whereIn('business_id', $real)->where('status', 'expired')
                ->where('expires_at', '>=', now()->subDays(self::EXPIRED_LOOKBACK_DAYS))->orderByDesc('expires_at')->get(),
            'overdue' => Invoice::whereIn('business_id', $real)->where('status', 'issued')->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->orderBy('due_date')->get(),
            'grace' => $this->attention->inGrace(),
            'suspended' => $this->attention->suspended(),
            'legacy' => $this->attention->legacyReview(),
            'notifications' => $admin->unreadNotifications()->latest()->limit(5)->get(),
            'unread' => $admin->unreadNotifications()->count(),
        ];
    }

    /**
     * Section 3: trends between two dates (inclusive), with the same-length period just before for comparison.
     * Up to 62 days → one bar per day; longer → one bar per month.
     */
    public function analytics(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $from = $from->startOfDay();
        $to = $to->endOfDay();
        $days = (int) $from->diffInDays($to) + 1;
        $prevTo = $from->subSecond();
        $prevFrom = $from->subDays($days)->startOfDay();
        $monthly = $days > 62;
        $real = $this->realIds();
        $currency = $this->mainCurrency();

        $buckets = [];
        for ($d = $monthly ? $from->startOfMonth() : $from; $d <= $to; $d = $monthly ? $d->addMonth() : $d->addDay()) {
            $buckets[$d->format($monthly ? 'Y-m' : 'Y-m-d')] = ['label' => $d, 'revenue' => 0.0, 'businesses' => 0, 'nfc' => 0, 'qr' => 0];
        }
        $key = fn ($date) => CarbonImmutable::parse($date)->format($monthly ? 'Y-m' : 'Y-m-d');

        foreach (Invoice::whereIn('business_id', $real)->where('status', 'paid')->where('currency', $currency)->whereBetween('paid_at', [$from, $to])->get(['paid_at', 'total']) as $i) {
            if (isset($buckets[$k = $key($i->paid_at)])) {
                $buckets[$k]['revenue'] += (float) $i->total;
            }
        }
        foreach (Business::where('is_demo', false)->whereBetween('created_at', [$from, $to])->pluck('created_at') as $c) {
            if (isset($buckets[$k = $key($c)])) {
                $buckets[$k]['businesses']++;
            }
        }
        $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';
        $visits = PageVisit::whereIn('business_id', $real)->whereIn('source', ['nfc', 'qr'])->whereBetween('visited_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(visited_at, '$fmt') b, source, count(*) n")->groupBy('b', 'source')->get();
        foreach ($visits as $v) {
            if (isset($buckets[$v->b])) {
                $buckets[$v->b][$v->source] = (int) $v->n;
            }
        }

        $sum = fn (string $field) => array_sum(array_column($buckets, $field));
        $previous = [
            'revenue' => (float) Invoice::whereIn('business_id', $real)->where('status', 'paid')->where('currency', $currency)->whereBetween('paid_at', [$prevFrom, $prevTo])->sum('total'),
            'businesses' => Business::where('is_demo', false)->whereBetween('created_at', [$prevFrom, $prevTo])->count(),
            'nfc' => PageVisit::whereIn('business_id', $real)->where('source', 'nfc')->whereBetween('visited_at', [$prevFrom, $prevTo])->count(),
            'qr' => PageVisit::whereIn('business_id', $real)->where('source', 'qr')->whereBetween('visited_at', [$prevFrom, $prevTo])->count(),
        ];
        $totals = [];
        foreach (['revenue', 'businesses', 'nfc', 'qr'] as $f) {
            $now = $sum($f);
            $totals[$f] = ['now' => $now, 'before' => $previous[$f], 'change' => self::change($now, $previous[$f])];
        }

        return [
            'from' => $from, 'to' => $to, 'prev_from' => $prevFrom, 'prev_to' => $prevTo, 'monthly' => $monthly,
            'currency' => $currency, 'buckets' => array_values($buckets), 'totals' => $totals,
            'other_currencies' => Invoice::whereIn('business_id', $real)->where('status', 'paid')->where('currency', '!=', $currency)->whereBetween('paid_at', [$from, $to])
                ->selectRaw('currency, SUM(total) total')->groupBy('currency')->pluck('total', 'currency'),
            'plans' => $this->planDistribution(),
        ];
    }

    /** Businesses per current plan (today). Businesses without a plan are counted as "No plan". */
    public function planDistribution(): array
    {
        $rows = [];
        foreach (Bundle::whereNotNull('tier')->orderBy('tier')->get() as $plan) {
            $rows[$plan->key] = ['label' => $plan->label, 'key' => $plan->key, 'id' => $plan->id, 'n' => 0];
        }
        $rows['none'] = ['label' => null, 'key' => 'none', 'id' => null, 'n' => 0];
        foreach (Business::where('is_demo', false)->where('status', '!=', BusinessStatus::Archived)->get() as $b) {
            $plan = $this->entitlements->currentPlan($b);
            $rows[$plan && isset($rows[$plan->key]) ? $plan->key : 'none']['n']++;
        }

        return array_values($rows);
    }

    /** Section 4: searchable, filterable business table with plan, payment and expiry. */
    public function businesses(?string $q, ?string $status, ?string $plan, int $perPage = 10): LengthAwarePaginator
    {
        $like = '%'.addcslashes((string) $q, '%_\\').'%';
        $planBundle = $plan && $plan !== 'none' ? Bundle::whereNotNull('tier')->where('key', $plan)->first() : null;
        $withPlan = Subscription::whereIn('status', ['active', 'grace'])->whereIn('bundle_id', Bundle::whereNotNull('tier')->select('id'))->select('business_id');

        $page = Business::query()->where('is_demo', false)
            ->when($q, fn ($b) => $b->where(fn ($w) => $w->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like)->orWhere('slug', 'like', $like)
                ->orWhereIn('id', User::select('business_id')->whereNotNull('business_id')->where('email', 'like', $like))))
            ->when(in_array($status, ['active', 'suspended', 'archived'], true), fn ($b) => $b->where('status', $status))
            ->when($planBundle, fn ($b) => $b->whereIn('id', Subscription::whereIn('status', ['active', 'grace'])->where('bundle_id', $planBundle->id)->select('business_id')))
            ->when($plan === 'none', fn ($b) => $b->whereNotIn('id', $withPlan))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($perPage, ['*'], 'bpage')->withQueryString();

        $ids = $page->getCollection()->pluck('id');
        $owners = User::whereIn('business_id', $ids)->where('role', Role::Owner)->orderBy('id')->get()->groupBy('business_id');
        $pages = Page::whereIn('business_id', $ids)->get()->keyBy('business_id');
        $versions = PageVersion::whereIn('id', $pages->pluck('published_version_id')->merge($pages->pluck('draft_version_id'))->filter())->get(['id', 'settings'])->keyBy('id');
        $invoices = Invoice::whereIn('business_id', $ids)->whereIn('status', ['issued', 'paid'])->orderByDesc('issue_date')->orderByDesc('id')->get()->groupBy('business_id');

        $page->setCollection($page->getCollection()->map(function (Business $b) use ($owners, $pages, $versions, $invoices) {
            $plan = $this->entitlements->currentPlan($b);
            $sub = $plan ? Subscription::where('business_id', $b->id)->where('bundle_id', $plan->id)->whereIn('status', ['active', 'grace'])->orderByDesc('expires_at')->first() : null;
            $p = $pages[$b->id] ?? null;
            $settings = $p ? ($versions[$p->published_version_id ?? $p->draft_version_id]?->settings ?? []) : [];
            $last = ($invoices[$b->id] ?? collect())->first();

            return [
                'business' => $b,
                'owner' => ($owners[$b->id] ?? collect())->first(),
                'logo' => $settings['logo'] ?? null,
                'plan' => $plan,
                'subscription' => $sub,
                'ends' => $sub?->status === 'grace' ? $sub->grace_ends_at : $sub?->expires_at,
                'days_left' => $sub ? (int) ceil(now()->diffInDays($sub->status === 'grace' ? $sub->grace_ends_at : $sub->expires_at, false)) : null,
                'payment' => match (true) {
                    ! $last => 'none',
                    $last->status === 'paid' => 'paid',
                    $last->due_date && $last->due_date->isPast() => 'overdue',
                    default => 'unpaid',
                },
                'live' => (bool) $p?->published_version_id,
            ];
        }));

        return $page;
    }

    /** Section 5: latest audit entries for one tab. */
    public function activity(string $tab, int $limit = 10): Collection
    {
        $actions = self::ACTIVITY[$tab] ?? null;

        return AuditLog::query()
            ->when($actions, fn ($q) => $q->whereIn('action', $actions))
            ->when($tab === 'admin', fn ($q) => $q->where('actor_role', Role::SuperAdmin->value))
            ->where(fn ($q) => $q->whereNull('business_id')->orWhereIn('business_id', $this->realIds()))
            ->latest('id')->limit($limit)->get();
    }

    /** Percentage change, or null when there is nothing to compare with. */
    public static function change(float|int $now, float|int $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }

    /** @return array<string, float> paid amounts per currency between two moments */
    private function revenue($from, $to): array
    {
        return Invoice::whereIn('business_id', $this->realIds())->where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->selectRaw('currency, SUM(total) total')->groupBy('currency')->orderByDesc('total')->pluck('total', 'currency')->map(fn ($v) => (float) $v)->all();
    }

    /** The currency most money was collected in (charts use one currency; others are listed beside them). */
    public function mainCurrency(): string
    {
        return (string) (Invoice::where('status', 'paid')->selectRaw('currency, SUM(total) t')->groupBy('currency')->orderByDesc('t')->value('currency') ?? 'USD');
    }

    private function realIds()
    {
        return Business::where('is_demo', false)->select('id');
    }
}
