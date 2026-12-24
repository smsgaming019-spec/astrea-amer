<?php

return [
    // Single shared public domain for business pages (DOMAIN/slug). Never hardcode it.
    'public_domain' => env('ASTREA_PUBLIC_DOMAIN', 'localhost'),

    // Optional separate origin for custom HTML pages (e.g. https://sandbox.example.com). Strongly
    // recommended in production. Empty = same host, still isolated by the CSP sandbox.
    'sandbox_url' => env('ASTREA_SANDBOX_URL'),

    // Customer notifications (Web Push, free). Made once per server with: php artisan astrea:push:keys
    'push' => ['public_key' => env('ASTREA_PUSH_PUBLIC_KEY'), 'private_key' => env('ASTREA_PUSH_PRIVATE_KEY')],

    // Public contact details shown on the marketing website. Empty = not shown.
    'contact_email' => env('ASTREA_CONTACT_EMAIL'),
    'contact_phone' => env('ASTREA_CONTACT_PHONE'),
    // Where privacy and data requests go (privacy policy, terms). Falls back to contact_email.
    'privacy_email' => env('ASTREA_PRIVACY_EMAIL'),

    // Minutes a one-time initial password link stays valid.
    'initial_password_ttl' => [
        'super_admin' => (int) env('ASTREA_SUPER_ADMIN_SETUP_TTL', 60),
        'default' => (int) env('ASTREA_SETUP_TTL', 4320),
    ],

    // Default grace period (days) after a subscription ends, before its bundle locks.
    // Owner decision 2026-12-17: 3 days. Can still be changed per subscription.
    'default_grace_days' => 3,

    // Every business is in Lebanon (owner decision 2026-12-23): no time zone field, this one is used.
    'default_timezone' => env('ASTREA_DEFAULT_TIMEZONE', 'Asia/Beirut'),

    // The only currencies a business can use (owner decision 2026-12-23).
    'currencies' => ['USD', 'LBP'],

    // Paths a business slug may never use.
    'reserved_slugs' => [
        'admin', 'dashboard', 'login', 'logout', 'register', 'forgot-password', 'reset-password',
        'setup-password', 'two-factor-challenge', 'user', 'account', 'locale', 'home', 'api', 'up',
        'about', 'products', 'nfc', 'nfc-technology', 'how-it-works', 'features', 'bundles', 'pricing',
        'demos', 'demo', 'contact', 'faq', 'loyalty', 'sign-in', 'signin', 'storage', 'build', 'assets', 'media',
        'c', 'q', 't', 'l', 'r', 'loyalty', 'draw', 'survey', 'menu', 'poll', 'staff', 'o', 'n', 'astrea', 'support', 'help', 'privacy', 'terms',
    ],

    // Business staff permissions (owners always have all of them).
    'permissions' => [
        ['key' => 'customers.view', 'group' => 'loyalty', 'en' => 'View customers', 'ar' => 'عرض العملاء'],
        ['key' => 'customers.reset_pin', 'group' => 'loyalty', 'en' => 'Reset customer PIN', 'ar' => 'إعادة تعيين رمز العميل'],
        ['key' => 'redemptions.redeem', 'group' => 'loyalty', 'en' => 'Cashier: confirm purchases and hand over prizes', 'ar' => 'الكاشير: تأكيد المشتريات وتسليم الجوائز'],
        ['key' => 'prizes.manage', 'group' => 'loyalty', 'en' => 'Manage prizes', 'ar' => 'إدارة الجوائز'],
        ['key' => 'fraud.review', 'group' => 'loyalty', 'en' => 'Review suspicious activity', 'ar' => 'مراجعة النشاط المشبوه'],
        ['key' => 'offers.manage', 'group' => 'marketing', 'en' => 'Manage offers and events', 'ar' => 'إدارة العروض والمناسبات'],
        ['key' => 'campaigns.manage', 'group' => 'marketing', 'en' => 'Manage campaigns', 'ar' => 'إدارة الحملات'],
        ['key' => 'page.edit', 'group' => 'page', 'en' => 'Edit public page', 'ar' => 'تعديل الصفحة العامة'],
        ['key' => 'draw.manage', 'group' => 'engagement', 'en' => 'Manage monthly draw', 'ar' => 'إدارة السحب الشهري'],
        ['key' => 'survey.view', 'group' => 'engagement', 'en' => 'View survey results', 'ar' => 'عرض نتائج الاستبيان'],
        ['key' => 'analytics.view', 'group' => 'analytics', 'en' => 'View analytics', 'ar' => 'عرض الإحصاءات'],
        ['key' => 'billing.view', 'group' => 'billing', 'en' => 'View subscriptions and invoices', 'ar' => 'عرض الاشتراكات والفواتير'],
    ],

    // Data retention (owner decision 2026-12-24): null = every record is kept, nothing is deleted
    // automatically. A number of months would let astrea:retention:prune delete older visits, clicks,
    // survey answers and draw entries, but only when someone runs it: it is not scheduled.
    'retention_months' => null,

    // Backups (Phase 7). Stored outside the web root; copy them off the server regularly (see DEPLOYMENT.md).
    'backups' => [
        'path' => env('ASTREA_BACKUP_PATH') ?: storage_path('app/backups'),
        'keep_days' => (int) env('ASTREA_BACKUP_KEEP_DAYS', 14),
        'keep_min' => 3, // always keep at least this many successful backups of each type
        'mysqldump' => env('ASTREA_MYSQLDUMP_PATH', 'mysqldump'),
        'mysql' => env('ASTREA_MYSQL_PATH', 'mysql'),
        // Folders included in a files backup (uploads), relative to files_root.
        'files_root' => storage_path('app'),
        'folders' => ['private', 'public'],
        'stale_hours' => 26, // System health warns when the newest database backup is older than this
    ],
];
