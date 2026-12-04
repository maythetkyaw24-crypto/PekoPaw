<?php

/*
 * Only the values Peko Paw changes – everything else comes from Laravel's default config/app.php.
 * Laravel 12's default timezone is a fixed 'UTC' (it does NOT read APP_TIMEZONE), so without this file
 * "now" was 6½ hours behind Myanmar time and already-passed spa times were still offered for today.
 */
return [
    'timezone' => env('APP_TIMEZONE', 'Asia/Yangon'),
];
