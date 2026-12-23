<?php

return [
    'customer' => [
        'ask' => 'Do you want offers from :business on your phone?', 'ask_text' => 'You can stop them at any time from this page.',
        'yes' => 'Yes', 'no' => 'No, thanks',
        'iphone' => 'To get offers from :business on an iPhone:', 'iphone_steps' => ['Press the Share button in Safari.', 'Choose "Add to Home Screen".', 'Open your card from the new icon and press Yes.'],
        'wait' => 'One moment…',
        'on' => 'Offers are on for this phone.', 'stop' => 'Stop them', 'turn_on' => 'Get offers on this phone',
        'blocked' => 'Notifications are blocked in your phone\'s browser settings. Allow them there to get offers.',
        'failed' => 'This did not work on your phone. Try again in a moment.',
        'my_card' => 'My loyalty card', 'stop_hint' => 'To stop these offers, open your loyalty card and press "Stop them".',
    ],
    'owner' => [
        'title' => 'Notifications', 'purpose' => 'Write an offer, choose how it looks and when it reaches your customers\' phones.',
        'not_ready' => 'Notifications are not switched on for this platform yet. Contact ASTREA.',
        'words' => 'What do you want to send?', 'headline' => 'Title', 'text' => 'Message', 'sample_title' => 'Fresh from the oven at 3', 'sample_body' => 'Cinnamon rolls, only today until they run out.',
        'look' => 'How should it look?', 'font' => 'Font', 'fonts' => ['clean' => 'Clean', 'soft' => 'Soft', 'classic' => 'Classic', 'poster' => 'Poster'],
        'colors' => 'Colours', 'background' => 'Background', 'text_color' => 'Text', 'contrast' => 'The text is hard to read on this background. Choose a lighter or darker colour.',
        'picture' => 'Picture', 'pictures' => ['design' => 'My title as a picture', 'photo' => 'A photo', 'none' => 'No picture'], 'photo_file' => 'Photo (PNG, JPG or WebP)', 'image_missing' => 'Choose a photo, or choose "No picture".',
        'font_note' => 'The phone writes the notification\'s title and message in its own font. Your font and colours show in the picture (Android) and on the page that opens when the customer presses it. iPhones do not show the picture in the notification.',
        'who' => 'Who gets it?', 'audience' => ['all' => 'Everyone', 'regular' => 'Came 2 times or more', 'near' => 'Close to a prize'],
        'reach' => 'It goes to :n phones that said yes.', 'nobody' => 'No customer has said yes yet. Customers are asked on their loyalty card.',
        'when' => 'When?', 'at_time' => 'At a time I choose', 'now' => 'Now', 'date' => 'Date', 'time' => 'Time', 'time_wrong' => 'Choose a time from now up to 60 days ahead.',
        'limit' => 'Up to :n notifications a day, so customers do not switch them off.', 'too_many' => 'You already have :n notifications on this day.',
        'send_now' => 'Send now', 'schedule' => 'Schedule', 'scheduled' => 'Scheduled for :when.', 'sending' => 'Sending now.',
        'preview' => 'Preview', 'on_phone' => 'On the phone (each phone looks a little different)', 'opened' => 'After pressing it',
        'list' => 'Your notifications', 'empty' => 'No notifications yet.', 'empty_text' => 'The ones you send or schedule appear here.',
        'status' => 'Status', 'state' => ['scheduled' => 'Scheduled', 'sending' => 'Sending', 'sent' => 'Sent', 'cancelled' => 'Cancelled', 'missed' => 'Not sent'],
        'sent_to' => 'Phones', 'opened_by' => 'Opened', 'sent_note' => '"Phones" counts notifications accepted by Google or Apple. We cannot see whether a phone displayed them.',
        'cancel' => 'Cancel', 'cancel_confirm' => 'Cancel this notification? It will not be sent.', 'cancelled' => 'Notification cancelled.', 'too_late' => 'It is too late to cancel: this notification has already gone out.',
    ],
];
