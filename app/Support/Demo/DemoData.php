<?php

namespace App\Support\Demo;

use Database\Seeders\ThemeSeeder;

/**
 * Sample data for the interactive bundle demos.
 *
 * Isolation by construction: the demos never query a business, never write a row and never call an
 * action endpoint. Everything below is fixed sample content, rendered once and then played entirely in
 * the visitor's browser. Refreshing the page starts over. The sample business is fictional.
 */
class DemoData
{
    public const BUNDLES = ['loyalty', 'marketing', 'engagement'];

    /** Bundle key (catalogue) => demo slug. */
    public const BUNDLE_KEYS = ['loyalty' => 'loyalty', 'marketing' => 'marketing', 'engagement' => 'engagement'];

    public static function forBundle(string $bundle): array
    {
        $ar = app()->getLocale() === 'ar';
        $t = fn (string $en, string $arText) => $ar ? $arText : $en;

        $base = [
            'business' => [
                'name' => $t('Lumière Studio', 'استوديو لوميير'),
                'tagline' => $t('Hair, nails and skin care in the old town.', 'شعر وأظافر وعناية بالبشرة في البلدة القديمة.'),
                'initial' => 'L',
                'currency' => 'USD',
            ],
            'colors' => ['background' => '#f4efe6', 'text' => '#231f20', 'accent' => '#8a6a32'],
            'links' => [$t('Book an appointment', 'احجز موعدًا'), 'Instagram', $t('Price list', 'قائمة الأسعار'), $t('Find us on the map', 'موقعنا على الخريطة')],
        ];

        return $base + match ($bundle) {
            'loyalty' => [
                'stamps' => 7,
                'start' => 4,
                'customer' => $t('Maya', 'مايا'),
                'prizes' => [
                    ['label' => $t('Free blow-dry', 'تصفيف مجاني'), 'weight' => 2],
                    ['label' => $t('10% off', 'خصم 10%'), 'weight' => 4],
                    ['label' => $t('Hand cream', 'كريم لليدين'), 'weight' => 3],
                    ['label' => $t('Thank you', 'شكرًا لك'), 'weight' => 3, 'none' => true],
                    ['label' => $t('Free manicure', 'مناكير مجاني'), 'weight' => 1],
                    ['label' => $t('15% off', 'خصم 15%'), 'weight' => 2],
                ],
            ],
            'marketing' => [
                'themes' => collect(ThemeSeeder::THEMES)->map(fn ($th, $key) => [
                    'key' => $key, 'name' => $ar ? $th[1] : $th[0], 'colors' => $th[2], 'font' => $th[3], 'links' => $th[4],
                ])->values()->all(),
                'offers' => [
                    ['name' => $t('Blow-dry & treatment', 'تصفيف مع علاج'), 'old' => 45, 'new' => 32, 'until' => $t('Until Sunday', 'حتى الأحد')],
                    ['name' => $t('Gel manicure', 'مناكير جل'), 'old' => 30, 'new' => 22, 'until' => null],
                    ['name' => $t('Express facial', 'تنظيف بشرة سريع'), 'old' => null, 'new' => 25, 'until' => $t('Weekdays only', 'أيام الأسبوع فقط')],
                ],
                'event' => [
                    'type' => $t('Happy Hour', 'ساعة السعادة'),
                    'name' => $t('Afternoon glow', 'إشراقة العصر'),
                    'banner' => $t('Every day from 3 to 5 pm.', 'كل يوم من الثالثة حتى الخامسة.'),
                    'deals' => [['-20%', $t('All nail services', 'كل خدمات الأظافر')], [$t('Free', 'مجانًا'), $t('Hand massage with any manicure', 'تدليك لليدين مع أي مناكير')]],
                    'seconds' => 2 * 3600 + 14 * 60 + 30,
                    'theme' => 'happy-hour',
                ],
                'campaign' => [
                    'name' => $t('Winter week', 'أسبوع الشتاء'),
                    'theme' => 'midnight',
                    'offer' => ['name' => $t('Keratin smoothing', 'تنعيم بالكيراتين'), 'old' => 120, 'new' => 89, 'until' => $t('This week only', 'هذا الأسبوع فقط')],
                ],
            ],
            'engagement' => [
                'questions' => [
                    ['type' => 'rating', 'text' => $t('How was your visit today?', 'كيف كانت زيارتك اليوم؟')],
                    ['type' => 'choice', 'text' => $t('How did you find us?', 'كيف عرفت عنا؟'), 'options' => [$t('Friends', 'أصدقاء'), 'Instagram', $t('Walking by', 'مررت من هنا')]],
                    ['type' => 'text', 'text' => $t('What could we do better?', 'ما الذي يمكننا تحسينه؟')],
                ],
                // Sample answers so the owner view is not empty: ratings 5,5,4,4,4,3 and choices.
                'seed_ratings' => [5, 5, 4, 4, 4, 3],
                'seed_choices' => [2, 3, 1],
                'seed_comments' => [$t('Lovely team, a bit of a wait.', 'فريق رائع، لكن الانتظار طال قليلًا.'), $t('Please open earlier on Saturdays.', 'افتحوا أبكر يوم السبت من فضلكم.')],
                'entries' => [
                    [$t('Rania K.', 'رانيا ك.'), '+961 70 ••• 214'], [$t('Omar S.', 'عمر س.'), '+961 71 ••• 908'], [$t('Lina H.', 'لينا ح.'), '+961 76 ••• 331'],
                    [$t('Karim A.', 'كريم ع.'), '+961 3 ••• 552'], [$t('Nour M.', 'نور م.'), '+961 81 ••• 117'], [$t('Hadi R.', 'هادي ر.'), '+961 70 ••• 640'],
                ],
                'prize' => $t('A free hair treatment', 'علاج مجاني للشعر'),
                'month' => now()->locale($ar ? 'ar' : 'en')->translatedFormat('F Y'),
            ],
            default => [],
        };
    }
}
