<?php

return [
    'open' => 'Loyalty card design',
    'title' => 'Loyalty card: :name',
    'purpose' => 'Choose how this business\'s loyalty card looks on the customer\'s phone.',
    'locked' => 'The loyalty card is not in this business\'s plan yet. You can prepare the design now; customers see it when the plan is on.',
    'which' => 'Which card do customers see?', 'mode_ready' => 'Ready card', 'mode_custom' => 'My HTML design',
    'no_file' => 'Upload your HTML or ZIP file first.',
    'logo' => 'Logo', 'logo_site' => 'Website logo', 'logo_own' => 'Another logo', 'logo_none' => 'Name only', 'logo_file' => 'Another logo for the card (PNG, JPG or WebP)',
    'logo_missing' => 'Choose a logo image first.', 'no_site_logo' => 'The published website has no logo yet, so the card shows the name only.',
    'colors' => 'Colours', 'preset' => ['noir' => 'Black and gold', 'emerald' => 'Green', 'ocean' => 'Navy', 'rose' => 'Rose', 'ruby' => 'Burgundy', 'ivory' => 'White'],
    'color' => ['background' => 'Card', 'text' => 'Text', 'accent' => 'Name and frame', 'stamp' => 'Stamp', 'mark' => 'Symbol on the stamp'],
    'contrast_text' => 'The text is hard to read on this card colour. Choose a lighter or darker one.',
    'contrast_accent' => 'The name and frame are hard to see on this card colour.',
    'contrast_mark' => 'The symbol is hard to see on this stamp colour.',
    'stamp' => 'Stamp', 'shape' => ['square' => 'Square', 'round' => 'Round'], 'frame' => 'Thin frame around the card',
    'icon' => ['tick' => 'Tick', 'cup' => 'Coffee', 'fork' => 'Restaurant', 'scissors' => 'Barber', 'flower' => 'Beauty', 'car' => 'Car', 'bed' => 'Hotel', 'bag' => 'Shop', 'heart' => 'Heart', 'star' => 'Star'],
    'texts' => 'Texts', 'name' => 'Name on the card', 'subtitle' => 'Small line under the name (optional)',
    'save' => 'Save card', 'saved' => 'Card saved. Customers see it now.',
    'own' => 'My own design', 'own_text' => 'Make the card yourself, with your own background and animation, and upload it. ASTREA fills in the customer\'s visits.',
    'drop' => 'Drop an HTML or ZIP file here, or press to choose', 'drop_types' => 'HTML up to 2 MB, ZIP up to 25 MB', 'current_file' => 'Current file: :file',
    'file_type' => 'Choose an .html or .zip file.',
    'upload' => 'Upload', 'uploaded' => 'File uploaded. Check it here, then press "Save card" to show it to customers.',
    'download' => 'Download this card as HTML', 'how' => 'How does ASTREA read my file?',
    'how_list' => [
        'The easiest way: download this card, change what you like and upload it again.',
        'Give each day box the mark data-astrea-day="1" to data-astrea-day="7". A collected day gets the class is-on, and the newest one also gets is-new.',
        'For texts use data-astrea="count", "left", "name", "business" or "message". On an image, data-astrea="logo" shows the logo.',
        'Without marks, ASTREA looks for boxes that say Day 1 to Day 7, or for seven stamps in a row.',
        'In a ZIP, the main file must be index.html.',
    ],
    'read' => ['marks' => 'ASTREA read your file: :n of 7 days.', 'words' => 'ASTREA found Day 1 to Day 7 in your file.', 'row' => 'ASTREA found seven stamps in a row in your file.', 'none' => 'ASTREA did not find the seven days in this file, so visits will not show on it. See "How does ASTREA read my file?".'],
    'missing' => 'These files are missing or were not accepted: :files',
    'add_visit' => 'Add a visit', 'empty_card' => 'Empty card', 'preview_note' => 'Preview only. It does not change any customer\'s points.', 'sample_name' => 'Rana',
    'file_help' => 'ASTREA loyalty card. Change anything you like and upload this file again.
data-astrea-day="1" to "7": the day boxes. A collected day gets the class is-on, the newest one also is-new.
data-astrea="count", "left", "name", "business", "message": texts filled by ASTREA. data-astrea="logo": the logo image.',
];
