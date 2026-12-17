<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Page;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

/**
 * The owner's setup checklist. Every step is computed from real data, so progress is always true
 * and the owner can stop and resume at any time.
 */
class Onboarding
{
    public function __construct(private TenantContext $tenant)
    {
    }

    /** @return array{steps: array<int, array{key: string, done: bool, optional: bool, route: string}>, done: int, total: int, next: ?array} */
    public function for(Business $business, User $user): array
    {
        $page = $this->tenant->forBusiness($business->id, fn () => Page::with('draft.links')->where('business_id', $business->id)->first());
        $settings = $page?->draft?->settings ?? [];

        $steps = [
            ['key' => 'account', 'done' => ! $user->must_set_password, 'optional' => false, 'route' => route('account.security')],
            ['key' => 'contact', 'done' => filled($business->contact_phone) || filled($business->contact_email), 'optional' => false, 'route' => route('dashboard.profile.edit')],
            ['key' => 'logo', 'done' => filled($settings['logo'] ?? null), 'optional' => false, 'route' => route('dashboard.page.edit').'#look'],
            ['key' => 'links', 'done' => ($page?->draft?->links->count() ?? 0) > 0, 'optional' => false, 'route' => route('dashboard.page.edit').'#links'],
            ['key' => 'publish', 'done' => $page?->published_version_id !== null, 'optional' => false, 'route' => route('dashboard.page.edit').'#publish'],
            ['key' => 'two_factor', 'done' => $user->two_factor_confirmed_at !== null, 'optional' => true, 'route' => route('account.security')],
        ];

        $required = array_filter($steps, fn ($s) => ! $s['optional']);

        return [
            'steps' => $steps,
            'done' => count(array_filter($required, fn ($s) => $s['done'])),
            'total' => count($required),
            'next' => collect($steps)->first(fn ($s) => ! $s['done']),
        ];
    }
}
