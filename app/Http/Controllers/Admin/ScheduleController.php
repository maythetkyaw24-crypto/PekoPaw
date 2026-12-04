<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\SpaPackage;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Read-only availability views that replace the old spa_slots / hotel_slots screens.
 * Everything is computed from the intervals stored on bookings.
 */
class ScheduleController extends Controller
{
    /** One spa day: appointments, stations in use every 30 minutes, and free start times per package. */
    public function spa(Request $request, BookingService $service)
    {
        $date = $request->date ? Carbon::parse($request->date)->startOfDay() : today();
        $cfg = config('shop.spa');

        $appointments = Booking::with('pet', 'user', 'items')->active()->where('booking_type', 'spa')
            ->whereDate('spa_date', $date)->orderBy('spa_start_time')->get();
        $intervals = $appointments->map(fn ($b) => [Booking::time($b->spa_start_time), Booking::time($b->spa_end_time)]);

        $rows = [];
        $open = Carbon::parse($date->toDateString().' '.$cfg['open']);
        $close = Carbon::parse($date->toDateString().' '.$cfg['close']);
        for ($t = $open->copy(); $t->lt($close); $t->addMinutes($cfg['step_minutes'])) {
            $s = $t->format('H:i:s');
            $e = $t->copy()->addMinutes($cfg['step_minutes'])->format('H:i:s');
            $rows[] = ['time' => $t->copy(), 'busy' => $service->spaConcurrent($intervals, $s, $e)];
        }

        $packages = SpaPackage::where('is_active', true)->orderBy('price')->get()
            ->map(fn ($p) => ['package' => $p, 'starts' => $service->spaStartTimes($date, $p->duration_minutes)]);

        $span = max(1, $open->diffInMinutes($close));
        $laneEnds = array_fill(0, max(1, $cfg['stations']), -1);
        $blocks = [];
        foreach ($appointments as $b) {
            $start = (int) $open->diffInMinutes(Carbon::parse($date->toDateString().' '.$b->spa_start_time), false);
            $end = (int) $open->diffInMinutes(Carbon::parse($date->toDateString().' '.$b->spa_end_time), false);
            $lane = collect($laneEnds)->search(fn ($e) => $e <= $start);
            if ($lane === false) {
                $lane = count($laneEnds);
            }
            $laneEnds[$lane] = $end;
            $blocks[] = [
                'booking' => $b,
                'lane' => $lane,
                'left' => max(0, $start / $span * 100),
                'width' => max(2, ($end - $start) / $span * 100),
            ];
        }
        $lanes = count($laneEnds);

        $hours = [];
        for ($t = $open->copy()->startOfHour(); $t->lte($close); $t->addHour()) {
            if ($t->gte($open)) {
                $hours[] = ['label' => $t->format('g A'), 'left' => $open->diffInMinutes($t) / $span * 100];
            }
        }

        $now = $date->isToday() && now()->between($open, $close) ? $open->diffInMinutes(now()) / $span * 100 : null;
        $bookedMinutes = $appointments->sum(fn ($b) => $b->durationMinutes());
        $busiest = collect($rows)->sortByDesc('busy')->first();
        $nextFree = $packages->first()['starts'][0] ?? null;

        $stats = [
            'count' => $appointments->count(),
            'pending' => $appointments->where('booking_status', 'pending')->count(),
            'utilization' => (int) round($bookedMinutes / ($span * max(1, $cfg['stations'])) * 100),
            'bookedMinutes' => $bookedMinutes,
            'busiest' => $busiest && $busiest['busy'] > 0 ? $busiest : null,
            'nextFree' => $nextFree,
        ];

        return view('admin.schedule.spa', compact('date', 'cfg', 'appointments', 'rows', 'packages', 'blocks', 'lanes', 'hours', 'now', 'stats'));
    }

    /** Free rooms per room type for 14 nights (rooms in service − overlapping stays). */
    public function hotel(Request $request, BookingService $service)
    {
        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : today();
        $to = $from->copy()->addDays(14);

        $types = RoomType::withCount(['rooms', 'rooms as maintenance_count' => fn ($q) => $q->where('status', 'maintenance')])
            ->orderBy('price_per_night')->get()
            ->map(fn ($t) => ['type' => $t, 'inService' => $service->roomsInService($t), 'nights' => $service->freeRoomsByNight($t, $from, $to)]);

        $stays = Booking::with('pets', 'user', 'roomType', 'room')->active()->where('booking_type', 'hotel')
            ->whereDate('hotel_checkin_date', '<', $to)->whereDate('hotel_checkout_date', '>', $from)
            ->orderBy('hotel_checkin_date')->get();

        return view('admin.schedule.hotel', compact('from', 'to', 'types', 'stays'));
    }
}
