<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * v2.2 real-time sync – a tiny event log read by the browser (/realtime/poll or /realtime/stream).
 *
 *   Realtime::toAdmins('order.created', [...])      → every admin's open tabs
 *   Realtime::toUser($userId, 'order.updated', [...]) → that customer's open tabs
 *
 * Writing:
 *  - events are written after the surrounding DB transaction commits (never for rolled-back work);
 *  - the same event (channel + type + key) is written only once per request, so one action that touches
 *    several rows does not produce duplicate notifications;
 *  - the newest event id is kept in the cache, so an idle poll answers WITHOUT touching the database.
 * Reading: only "admin" (admins) and "user.{id}" (that user) channels are returned – see forUser().
 */
class Realtime
{
    const CACHE_KEY = 'realtime:last_id';

    private static array $sent = [];

    public static function toAdmins(string $type, array $payload = [], ?string $key = null): void
    {
        self::push('admin', $type, $payload, $key);
    }

    public static function toUser(?int $userId, string $type, array $payload = [], ?string $key = null): void
    {
        if ($userId) self::push('user.'.$userId, $type, $payload, $key);
    }

    private static function push(string $channel, string $type, array $payload, ?string $key): void
    {
        if (! config('realtime.enabled', true)) return;
        $dedupe = $channel.'|'.$type.'|'.($key ?? md5(json_encode($payload)));
        if (isset(self::$sent[$dedupe])) return;
        self::$sent[$dedupe] = true;

        DB::afterCommit(function () use ($channel, $type, $payload) {
            try {
                $id = DB::table('realtime_events')->insertGetId([
                    'channel' => $channel,
                    'type' => $type,
                    'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                ]);
                Cache::forever(self::CACHE_KEY, $id);
                if ($channel === 'admin') AdminAlerts::forget();   // sidebar / bell counters are stale now
                if (random_int(1, 50) === 1) self::prune();
            } catch (\Throwable $e) {
                report($e);   // sync must never break the action itself
            }
        });
    }

    /** Newest event id (cached – no query on idle polls). */
    public static function lastId(): int
    {
        return (int) Cache::rememberForever(self::CACHE_KEY, fn () => (int) DB::table('realtime_events')->max('id'));
    }

    /** Events after $after that this user may see (oldest first). */
    public static function forUser(User $user, int $after, int $limit = 50): array
    {
        $channels = ['user.'.$user->user_id];
        if ($user->isAdmin()) $channels[] = 'admin';

        return DB::table('realtime_events')
            ->where('id', '>', $after)->whereIn('channel', $channels)
            ->orderBy('id')->limit($limit)->get(['id', 'channel', 'type', 'payload'])
            ->map(fn ($e) => [
                'id' => (int) $e->id,
                'scope' => $e->channel === 'admin' ? 'admin' : 'user',
                'type' => $e->type,
                'data' => json_decode((string) $e->payload, true) ?: [],
            ])->all();
    }

    public static function prune(): void
    {
        DB::table('realtime_events')->where('created_at', '<', now()->subDays((int) config('realtime.keep_days', 3)))->delete();
    }

    /** Test helper: forget per-request de-duplication. */
    public static function flushRequestState(): void
    {
        self::$sent = [];
    }
}
