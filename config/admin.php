<?php

return [
    // These admins can never be removed from the admin list (by anyone). Comma separated emails.
    // To change it, add ADMIN_PROTECTED_EMAILS=a@x.com,b@y.com to .env
    'protected_emails' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('ADMIN_PROTECTED_EMAILS', 'alvindiit@gmail.com'))
    ))),
];
