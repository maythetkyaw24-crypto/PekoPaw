<?php

/*
| v2.2 real-time sync (customer website ⇄ admin panel) – see app/Support/Realtime.php and public/js/realtime.js.
|
| driver
|   poll – (default) the browser asks /realtime/poll every few seconds. Only ONE tab per browser asks
|          (the other tabs get the events from it), polling slows down in background tabs, and an idle poll
|          is answered from the cache without a database query. Works everywhere, including `php artisan serve`.
|   sse  – Server-Sent Events: one open /realtime/stream connection per browser pushes events instantly.
|          Use it on Apache / Nginx + PHP-FPM (several PHP workers). Do NOT use it with plain
|          `php artisan serve`, which handles one request at a time.
*/

return [
    'enabled' => (bool) env('REALTIME_ENABLED', true),
    'driver' => env('REALTIME_DRIVER', 'poll'),
    'poll_seconds' => (int) env('REALTIME_POLL_SECONDS', 4),
    'stream_seconds' => 25,     // one SSE connection lives this long, then the browser reconnects (Last-Event-ID)
    'keep_days' => 3,
];
