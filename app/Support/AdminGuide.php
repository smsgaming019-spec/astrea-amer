<?php

namespace App\Support;

/**
 * The Super Admin's guide (owner request 2026-12-24): how to do every job, step by step, with one small drawing a step.
 * Words live in lang/{ar,en}/guide.php; one drawing per written step, in the same order.
 * Names of buttons are never typed here: they are translation keys of the real screens, so the guide follows a rename.
 */
final class AdminGuide
{
    /** group => guide => [icon, page the "Take me there" button opens, drawings] */
    public static function all(): array
    {
        $menu = fn (string $key, string $icon) => ['menu', $key, $icon];
        $sites = $menu('admin.nav_websites', 'globe');
        $businesses = $menu('admin.nav_businesses', 'building');
        $accounts = $menu('admin.nav_accounts', 'key');
        $subscriptions = $menu('admin.nav_subscriptions', 'refresh');
        $edit = ['card', 'website.index.edit'];
        $details = ['card', 'admin.details'];

        return [
            'start' => [
                'website' => ['globe', 'admin.websites.create', [
                    $sites,
                    ['top', 'website.index.title', 'website.index.add'],
                    ['form', ['website.info.name', 'website.info.slug', 'website.info.phone', 'website.info.address'], null],
                    ['form', ['website.info.owner_name', 'website.info.owner_email', 'website.info.owner_password'], null],
                    ['form', [], 'website.info.create'],
                    ['file', 2, 'website.design.upload_btn'],
                    ['links', 2, 'website.links.save'],
                    ['bar', 'website.bar.publish'],
                    ['link', 'website.main_link.copy'],
                    ['top', 'admin.subscriptions', 'admin.new_subscription'],
                    ['tap'],
                ]],
                'customer' => ['key', 'admin.accounts.create', [
                    $accounts,
                    ['top', 'admin.accounts', 'admin.new_account'],
                    ['form', ['admin.business', 'admin.role_label', 'admin.name', 'admin.email'], null],
                    ['form', [], 'admin.create_account'],
                    ['link', null],
                    ['signin'],
                    ['top', 'admin.subscriptions', 'admin.new_subscription'],
                ]],
            ],
            'clients' => [
                'edit-site' => ['palette', 'admin.websites.index', [
                    $sites, $edit,
                    ['form', ['website.info.name', 'website.info.phone', 'website.info.address'], null],
                    ['file', 2, 'website.design.upload_btn'],
                    ['bar', 'website.bar.save'],
                    ['bar', 'website.bar.publish'],
                ]],
                'staff' => ['users', 'admin.accounts.create', [
                    $accounts,
                    ['top', 'admin.accounts', 'admin.new_account'],
                    ['form', ['admin.business', 'admin.role_label', 'admin.name', 'admin.email'], null],
                    ['checks', 'admin.staff_permissions'],
                    ['form', [], 'admin.create_account'],
                    ['link', null],
                ]],
                'password' => ['lock', 'admin.accounts.index', [
                    $accounts, $details,
                    ['section', 'admin.access', 'admin.send_setup_link'],
                    ['link', null],
                ]],
                'see-dashboard' => ['grid', 'admin.businesses.index', [
                    $businesses, $details,
                    ['section', 'admin.dashboard_preview', 'admin.dashboard_preview_open'],
                ]],
                'suspend' => ['building', 'admin.businesses.index', [
                    $businesses, $details,
                    ['section', 'admin.status_actions', 'admin.suspend_business'],
                    ['section', 'admin.status_actions', 'admin.reactivate_business'],
                ]],
            ],
            'cards' => [
                'nfc-link' => ['qr', 'admin.websites.index', [
                    $sites, $edit,
                    ['link', 'website.main_link.copy'],
                    ['tap'],
                    ['qr', 'website.links_card.download_png'],
                ]],
                'business-card' => ['receipt', 'admin.websites.index', [
                    $sites, $edit,
                    ['section', 'website.bcard.title', 'website.links_card.copy_nfc'],
                    ['file', 1, 'website.bcard.upload'],
                    ['link', 'website.links_card.test'],
                ]],
                'loyalty-card' => ['star', 'admin.websites.index', [
                    $sites, $edit,
                    ['section', 'website.ntag424.title', 'card.open'],
                    ['form', ['card.logo', 'card.colors', 'card.texts'], null],
                    ['form', [], 'card.save'],
                ]],
            ],
            'money' => [
                'plan' => ['layers', 'admin.subscriptions.create', [
                    $subscriptions,
                    ['top', 'admin.subscriptions', 'admin.new_subscription'],
                    ['form', ['admin.business', 'admin.plan', 'admin.price', 'admin.expires'], null],
                    ['form', [], 'admin.create_subscription'],
                ]],
                'request' => ['inbox', 'admin.requests.index', [
                    $menu('admin.nav_requests', 'inbox'),
                    ['card', 'admin.review'],
                    ['section', 'admin.pay_step_verified', 'admin.mark_payment_verified'],
                    ['section', 'admin.pay_step_enabled', 'admin.approve_and_unlock'],
                ]],
                'renew' => ['refresh', 'admin.subscriptions.index', [
                    $subscriptions,
                    ['card', 'admin.open'],
                    ['form', ['admin.new_expiry'], 'admin.renew'],
                ]],
                'invoice' => ['receipt', 'admin.invoices.create', [
                    $menu('admin.nav_invoices', 'receipt'),
                    ['top', 'admin.invoices', 'admin.new_invoice'],
                    ['form', ['admin.business', 'admin.description', 'admin.unit_price'], 'admin.save_draft'],
                    ['section', 'admin.invoices', 'admin.issue'],
                    ['section', 'admin.confirm_payment', 'admin.mark_paid'],
                ]],
                'prices' => ['coin', 'admin.prices.index', [
                    $menu('admin.nav_prices', 'coin'),
                    ['form', ['admin.plan', 'admin.period_label', 'admin.amount'], null],
                    ['form', [], 'admin.add_price'],
                ]],
            ],
            'system' => [
                'contact' => ['phone', 'admin.contact.edit', [
                    $menu('admin.nav_contact', 'phone'),
                    ['form', ['admin.contact.email', 'admin.contact.phone'], 'admin.contact.save'],
                ]],
                'backup' => ['archive', 'admin.system.backups', [
                    $menu('admin.nav_backups', 'archive'),
                    ['top', 'admin.backups_title', 'admin.backup_run_db'],
                    ['top', 'admin.backups_title', 'admin.backup_run_files'],
                ]],
                'activity' => ['activity', 'admin.activity.index', [
                    $menu('admin.nav_activity', 'activity'),
                    ['form', ['admin.action', 'admin.business', 'admin.from'], 'admin.filter'],
                ]],
            ],
        ];
    }

    /** @return array{icon: string, route: string, scenes: list<array>}|null */
    public static function find(string $key): ?array
    {
        foreach (self::all() as $guides) {
            if (isset($guides[$key])) {
                return array_combine(['icon', 'route', 'scenes'], $guides[$key]);
            }
        }

        return null;
    }

    /** A written step as safe HTML: {admin.save} becomes the real name of that button, in bold. */
    public static function html(string $text): string
    {
        return preg_replace_callback('/\{([a-z0-9_.]+)\}/', fn ($m) => '<b>'.e(__($m[1])).'</b>', e($text));
    }
}
