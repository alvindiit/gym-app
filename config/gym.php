<?php

return [
    'name'               => env('GYM_NAME', 'My Gym'),
    'contact_phone'      => env('GYM_CONTACT_PHONE', ''),
    'bank_name'          => env('GYM_BANK_NAME', ''),
    'bank_account_name'  => env('GYM_BANK_ACCOUNT_NAME', ''),
    'bank_account_no'    => env('GYM_BANK_ACCOUNT_NO', ''),
    'order_expiry_hours' => (int) env('GYM_ORDER_EXPIRY_HOURS', 24),
];
