<?php

return [

    // ... တခြား mailgun, postmark, ses, resend စတာတွေ ...

    'gmail_webhook' => [
        'url' => env('GMAIL_WEBHOOK_URL'),
        'secret' => env('GMAIL_WEBHOOK_SECRET'),
    ],

];