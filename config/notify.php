<?php

return [
    // Which channels to use, comma separated: telegram, email, whatsapp. Leave empty to turn all alerts off.
    'channels' => array_values(array_filter(array_map('trim', explode(',', (string) env('NOTIFY_CHANNELS', ''))))),

    'telegram' => [
        'token'   => env('TELEGRAM_BOT_TOKEN', ''),
        'chat_id' => env('TELEGRAM_CHAT_ID', ''),   // one or more, comma separated (a group id starts with -)
    ],

    'email' => [
        'to' => env('NOTIFY_EMAIL_TO', ''),         // one or more, comma separated
    ],

    'whatsapp' => [
        'token'           => env('WHATSAPP_TOKEN', ''),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        // People who get the alert. Comma separated. 0123456789 or 60123456789 both work.
        'to'              => env('WHATSAPP_TO', ''),
        // Name of the approved template. Empty = plain text (only works inside WhatsApp's 24-hour window).
        'template'        => env('WHATSAPP_TEMPLATE', ''),
        'language'        => env('WHATSAPP_TEMPLATE_LANG', 'en'),
        'version'         => env('WHATSAPP_API_VERSION', 'v23.0'),
    ],
];
