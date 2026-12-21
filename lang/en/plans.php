<?php

// The plan catalog (owner decision 2026-12-20). Benefit numbers match App\Support\PlanCatalog::BENEFITS.
return [
    'groups' => [
        'presence' => 'Digital presence',
        'marketing' => 'Offers & marketing',
        'loyalty' => 'Loyalty & rewards',
    ],
    'b' => [
        1 => 'A custom website using your brand and logo.',
        2 => 'Website hosting, maintenance and technical support.',
        3 => 'A digital menu that opens from your NFC card or QR code.',
        4 => 'Social media links and a direct Google review link.',
        5 => 'WhatsApp chat and an optional WhatsApp group link.',
        6 => 'Happy Hour with scheduled days, start and end times, and a live countdown.',
        7 => 'Holiday and special-event campaigns that start and stop automatically.',
        8 => 'An offer slider with images, prices and links to the menu items.',
        9 => 'An offers dashboard to create, edit, reorder, preview and publish offers.',
        10 => 'Customer polls about menu items and preferred offer times.',
        11 => 'A feedback and suggestions form with a private inbox for you.',
        12 => 'Analytics for real views, clicks and votes (previews and demos excluded).',
        13 => 'A digital loyalty card and a separate points history for each customer.',
        14 => 'Customer sign-in with a phone number and a private PIN.',
        15 => 'One point per customer per day, only after the cashier confirms a purchase.',
        16 => 'One game credit for every seven points: Spin the Wheel or Scratch & Win.',
        17 => 'You set the prizes, their quantities and winning chances.',
        18 => 'A cashier screen to confirm purchases, check points and hand over prizes once.',
        19 => 'A monthly prize draw for your customers.',
    ],
    'tagline' => [
        'essential' => 'Your business online: website, menu and contact in one tap.',
        'growth' => 'Everything in Essential, plus offers, campaigns and customer feedback.',
        'premium' => 'Everything in Growth, plus loyalty points, reward games and a monthly draw.',
    ],
    'benefits_count' => '{1} 1 benefit|[2,*] :count benefits',
    'per_month' => '/ month',
    'per_year' => 'for 12 months',
    'year_total' => ':amount for 12 months',
    'period' => ['monthly' => 'Monthly', 'yearly' => '12 months'],
    'price_on_request' => 'Price on request',
    'extras_note' => 'NFC cards and table stands are sold separately. You cover the cost of your own offers and prizes.',
    'no_discount_note' => 'The 12-month price is 12 × the monthly price. No discount.',
    'name' => [
        'essential' => 'Essential',
        'growth' => 'Growth',
        'premium' => 'Premium',
    ],
    'illus' => [
        'essential' => 'A phone comes near the ASTREA stand and the business menu opens on its screen.',
        'growth' => 'A Happy Hour countdown starts and an offer slides in.',
        'premium' => 'The seventh loyalty point fills in and the reward wheel turns.',
    ],
];
