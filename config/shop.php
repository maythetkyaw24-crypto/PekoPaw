<?php

return [
    'brand' => 'Peko Paw',
    'tagline' => 'Pet Care & Pet Hotel',
    'address' => 'No. 12, Pyay Road, Kamayut, Yangon',
    'phone' => '09 777 123 456',
    'email' => 'hello@pekopaw.com',
    'hours' => 'Open daily 8:00 AM – 8:00 PM',

    // Flat delivery fee for every product order (Ks). No free delivery, no discounts.
    'delivery_fee' => (int) env('SHOP_DELIVERY_FEE', 3000),

    // Payment methods (KBZPay, WavePay, bank transfer, … and their QR codes) are managed by admins in
    // Admin → Payment methods (table `payment_methods`), not here.

    // Spa operating hours and capacity. Availability is computed from overlapping bookings (no slot table):
    // a start time is offered when, at every moment of [start, start + package + add-ons), fewer than
    // `stations` spa bookings are running at the same time.
    'spa' => [
        'open' => env('SPA_OPEN', '09:00'),        // first appointment can start at
        'close' => env('SPA_CLOSE', '18:00'),      // every appointment must end by
        'step_minutes' => 30,                      // start times offered every 30 minutes
        'stations' => (int) env('SPA_STATIONS', 2), // grooming tables working at the same time
        'lead_minutes' => (int) env('SPA_LEAD_MINUTES', 60), // same-day: times earlier than now + this are disabled ("Passed")
        'days_ahead' => 60,                        // how far ahead customers can book
    ],

    // Hotel: check-in from 12:00, check-out by 11:00; stays can be booked this many days ahead.
    'hotel' => [
        'days_ahead' => 180,
        'max_nights' => 30,
    ],

    // An unpaid (no deposit) pending booking holds its time / room for this many minutes, then it is released.
    'unpaid_hold_minutes' => 30,

    // v2.2 delivery handover (Admin → Orders): suggestions for the "Delivery provider" field (any name can be typed).
    'delivery_providers' => ['Peko Paw Rider', 'Royal Express', 'Ninja Van', 'Grab Express', 'Food Panda Courier'],
    // Delivered orders with no return request are completed automatically after this many days (closes the return window).
    'auto_complete_days' => (int) env('ORDER_AUTO_COMPLETE_DAYS', 7),

    // Booking cancellation: free (deposit refunded) up to this many hours before the service, after that the deposit is kept.
    'free_cancel_hours' => 48,

    'currency' => 'Ks',

    // v3 sign-in security: after `max_attempts` wrong passwords in a row the account is locked for a short time.
    // The lock only stops NEW devices: a browser that signed in to the account before ("known device") can still
    // sign in with the right password, so a stranger cannot keep the owner (or the only admin) locked out.
    'security' => [
        'max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 3),
        'lock_minutes' => (int) env('LOGIN_LOCK_MINUTES', 15),
        'admin_lock_minutes' => (int) env('ADMIN_LOCK_MINUTES', 10),   // short – there is only one admin
        'known_device_days' => (int) env('KNOWN_DEVICE_DAYS', 180),    // how long a browser stays "known" after sign-in

        // v3 two-step sign-in (2FA) for admin accounts: after the right password a 6-digit code is e-mailed.
        'admin_two_factor' => (bool) env('ADMIN_TWO_FACTOR', true),     // false = switch 2FA off for every admin
        'two_factor_minutes' => 10,           // a code works for 10 minutes, once
        'two_factor_max_attempts' => 5,       // 5 wrong codes → the code is cancelled, sign in again
        'two_factor_resend_seconds' => 60,    // "Send a new code" at most once a minute
        'two_factor_remember_days' => 30,     // "Remember this device" skips the code on that browser for 30 days

        // v3 forgot password: the e-mail has a reset button (works 60 min) AND a 6-digit code to type on the site.
        'reset_code_minutes' => 15,           // the code works for 15 minutes, once
        'reset_code_max_attempts' => 5,       // 5 wrong codes → the code is cancelled, ask for a new one
    ],
];
