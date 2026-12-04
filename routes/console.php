<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Expire booking tokens whose service date has passed without check-in.
Artisan::command('bookings:expire-tokens', function () {
    $count = Booking::where('token_status', 'active')
        ->whereIn('booking_status', ['pending', 'confirmed'])
        ->where(function ($q) {
            $q->whereDate('spa_date', '<', today())
              ->orWhereDate('hotel_checkin_date', '<', today());
        })
        ->update(['token_status' => 'expired']);

    $this->info("Expired {$count} booking token(s).");
})->purpose('Expire unused booking tokens after the service date');

Schedule::command('bookings:expire-tokens')->dailyAt('23:55');

// v2.2 – delivered orders with no return request become Completed after ORDER_AUTO_COMPLETE_DAYS (default 7).
// (Also runs automatically when an admin opens Orders, so it works without a cron job.)
Artisan::command('orders:auto-complete', function (\App\Services\OrderWorkflow $workflow) {
    $this->info('Completed '.$workflow->autoComplete().' order(s).');
})->purpose('Complete delivered orders after the return window');

// v2.3 – all order automation (Admin → Orders → Automation): receipt reminders, optional auto-delivered, auto-complete.
Artisan::command('orders:automate', function (\App\Services\OrderWorkflow $workflow) {
    $r = $workflow->sweep();
    $this->info("Reminded {$r['reminded']}, delivered {$r['delivered']}, completed {$r['completed']} order(s).");
})->purpose('Run the order automation rules');

// v2.2 – remove real-time events older than 3 days (also done automatically now and then while events are written).
Artisan::command('realtime:prune', function () {
    \App\Support\Realtime::prune();
    $this->info('Old real-time events removed.');
})->purpose('Delete old real-time sync events');

Schedule::command('orders:automate')->hourly();
Schedule::command('realtime:prune')->daily();

// Download the website photos (home page, dashboard, spa, hotel, sign-in) into public/images/photos
// so the site no longer loads them from the Unsplash CDN. Safe to run again; existing files are skipped
// unless --force is given.
Artisan::command('peko:photos {--force : Download again even if the file exists}', function () {
    $dir = public_path('images/photos');
    if (! is_dir($dir)) mkdir($dir, 0775, true);

    foreach (pp_photos() as $key => $id) {
        $path = $dir.DIRECTORY_SEPARATOR.$key.'.jpg';
        if (is_file($path) && ! $this->option('force')) { $this->line("skip  {$key}"); continue; }
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(40)
                ->get("https://images.unsplash.com/{$id}", ['auto' => 'format', 'fm' => 'jpg', 'fit' => 'crop', 'q' => 80, 'w' => 1400]);
            if (! $res->successful()) { $this->error("fail  {$key} (HTTP {$res->status()})"); continue; }
            file_put_contents($path, $res->body());
            $this->info("saved {$key}.jpg (".round(strlen($res->body()) / 1024).' KB)');
        } catch (\Throwable $e) {
            $this->error("fail  {$key}: ".$e->getMessage());
        }
    }
})->purpose('Download the Peko Paw website photos into public/images/photos');

// v3 emergency: unlock an account from the server (e.g. the only admin locked himself out).
//   php artisan peko:unlock admin@pekopaw.test
Artisan::command('peko:unlock {login : email or phone of the account}', function (string $login) {
    $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
    $value = $field === 'phone' ? \App\Support\Rules::cleanPhone($login) : strtolower(trim($login));
    $user = \App\Models\User::where($field, $value)->first();
    if (! $user) { $this->error('No account with that '.$field.'.'); return 1; }
    $user->clearLock();
    \App\Support\AdminAlerts::forget();
    $this->info($user->name.' ('.$user->email.') is unlocked.');
})->purpose('Unlock an account that was locked after wrong passwords');

// v3 2FA emergency (e.g. the e-mail settings broke and the admin cannot get a code):
//   php artisan peko:2fa-off admin@pekopaw.test   → that admin signs in with the password only
//   php artisan peko:2fa-on  admin@pekopaw.test   → the code is asked again
foreach (['off' => false, 'on' => true] as $word => $enabled) {
    Artisan::command("peko:2fa-{$word} {login : email or phone of the admin}", function (string $login) use ($enabled, $word) {
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $value = $field === 'phone' ? \App\Support\Rules::cleanPhone($login) : strtolower(trim($login));
        $user = \App\Models\User::where($field, $value)->first();
        if (! $user) { $this->error('No account with that '.$field.'.'); return 1; }
        $user->forceFill(['two_factor_enabled' => $enabled])->save();
        $user->clearTwoFactorCode();
        $this->info('Two-step sign-in is now '.strtoupper($word).' for '.$user->name.' ('.$user->email.').');
    })->purpose($enabled ? 'Turn the e-mailed sign-in code (2FA) back on for an admin' : 'Turn the e-mailed sign-in code (2FA) off for an admin (emergency)');
}
