<?php

namespace App\Http\Controllers;

use App\Support\Realtime;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * v2.2 real-time sync endpoints (signed-in users only; each user only receives their own channel,
 * admins also receive the "admin" channel – see Realtime::forUser()).
 *
 *   GET /realtime/poll?after=ID   → 204 when nothing is new (answered from the cache, no DB query)
 *                                   200 {cursor, events:[…]} otherwise
 *   GET /realtime/stream?after=ID → text/event-stream (REALTIME_DRIVER=sse); resumes from Last-Event-ID
 */
class RealtimeController extends Controller
{
    public function poll(Request $request)
    {
        $after = max(0, (int) $request->query('after', 0));
        $last = Realtime::lastId();

        if ($after === 0) {
            return response()->json(['cursor' => $last, 'events' => []]);
        }
        if ($last <= $after) {
            return response()->noContent()->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'cursor' => $last,
            'events' => $this->events($request, $after, $last),
        ])->header('Cache-Control', 'no-store');
    }

    public function stream(Request $request): StreamedResponse
    {
        $user = $request->user();
        $after = max(0, (int) ($request->header('Last-Event-ID') ?: $request->query('after', 0)));
        $seconds = (int) config('realtime.stream_seconds', 25);
        $request->session()->save();   // nothing in the session changes while streaming

        return response()->stream(function () use ($request, $after, $seconds) {
            @ini_set('zlib.output_compression', '0');
            while (ob_get_level() > 0) @ob_end_flush();
            @set_time_limit($seconds + 10);

            $cursor = $after ?: Realtime::lastId();
            $end = time() + $seconds;
            $ping = time();
            echo "retry: 3000\n";
            echo "event: cursor\nid: {$cursor}\ndata: {$cursor}\n\n";
            flush();

            while (time() < $end && ! connection_aborted()) {
                $last = (int) \Illuminate\Support\Facades\Cache::get(Realtime::CACHE_KEY, 0);
                if ($last > $cursor) {
                    foreach ($this->events($request, $cursor, $last) as $e) {
                        echo 'id: '.$e['id']."\ndata: ".json_encode($e, JSON_UNESCAPED_UNICODE)."\n\n";
                    }
                    $cursor = $last;
                    echo "event: cursor\nid: {$cursor}\ndata: {$cursor}\n\n";
                    flush();
                } elseif (time() - $ping >= 10) {
                    echo ": ping\n\n";
                    flush();
                    $ping = time();
                }
                usleep(1_200_000);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /** Events for this user; customer notification events carry the notice title / message for the toast. */
    private function events(Request $request, int $after, int $upTo): array
    {
        $user = $request->user();
        $events = array_values(array_filter(Realtime::forUser($user, $after), fn ($e) => $e['id'] <= $upTo));

        $ids = collect($events)->where('type', 'notification')->pluck('data.notification_id')->filter()->all();
        $notices = $ids ? $user->notifications()->whereIn('id', $ids)->get()->keyBy('id') : collect();

        foreach ($events as &$e) {
            if ($e['type'] === 'notification' && ($n = $notices->get($e['data']['notification_id'] ?? ''))) {
                $e['data']['title'] = (string) ($n->data['title'] ?? 'Notice');
                $e['data']['message'] = (string) ($n->data['message'] ?? '');
                $e['data']['url'] = $n->data['url'] ?? route('account.notifications', [], false);
            }
        }

        return $events;
    }
}
