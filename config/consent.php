<?php

return [

    /*
    | What a visitor can agree to. "necessary" is always on, whatever you write
    | here. The keys are what you put in data-consent="...".
    */
    'categories' => [
        'necessary' => [
            'label' => 'Necessary',
            'description' => 'Needed for the site to work. Always on.',
        ],
        'analytics' => [
            'label' => 'Analytics',
            'description' => 'Helps us understand how the site is used.',
        ],
        'marketing' => [
            'label' => 'Marketing',
            'description' => 'Used to show and measure advertising.',
        ],
    ],

    // Raise this when your policy changes. Visitors are asked again.
    'policy_version' => 1,

    'cookie' => [
        'name' => 'consent',
        'days' => 180,
    ],

    // Consent requests allowed per minute, per IP address.
    'rate_limit' => 10,

    // Store a keyed hash (HMAC with APP_KEY) of the visitor's IP. The raw
    // address is never stored.
    'store_ip_hash' => false,

];
