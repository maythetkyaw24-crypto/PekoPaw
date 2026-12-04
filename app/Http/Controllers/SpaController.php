<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Pet;
use App\Models\Service;
use App\Models\SpaPackage;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Flowchart "Spa booking":
 * Select your pet → Choose a package → Add more services? → Choose available date and time → Create spa booking
 * → Deposit 30% (Account\BookingController). The wizard choices are kept in the session (spa.*).
 *
 * "?modify={booking}" reopens the wizard for the customer's own unpaid pending booking: the new booking
 * replaces it when it is created (stepper "go back and change").
 */
class SpaController extends Controller
{
    /** Step 1 – which pet is this booking for? */
    /** v2.2 public spa page – packages and add-on services for everyone (booking needs an account). */
    public function index()
    {
        return view('spa.index', [
            'packages' => \App\Models\SpaPackage::where('is_active', true)->orderBy('price')->get(),
            'addons' => \App\Models\Service::where('is_active', true)->orderBy('price')->get(),
        ]);
    }

    public function pet(Request $request)
    {
        // "Book this package" on the public spa page pre-selects the package for step 2.
        if ($request->filled('package') && \App\Models\SpaPackage::where('is_active', true)->whereKey((int) $request->package)->exists()) {
            session(['spa.package_id' => (int) $request->package]);
        }
        // Opening step 1 without ?modify starts a brand-new booking (nothing gets replaced).
        $request->filled('modify') ? $this->startModify($request) : session()->forget('spa.replace');

        return view('spa.pet', [
            'pets' => $request->user()->pets()->with('animalCategory')->orderBy('name')->get(),
            'summary' => $this->summary($request),
        ]);
    }

    public function savePet(Request $request)
    {
        $data = $request->validate(['pet_id' => ['required', 'integer']], ['pet_id.required' => 'Please choose a pet.']);
        Pet::where('user_id', $request->user()->user_id)->findOrFail($data['pet_id']);

        session(['spa.pet_id' => (int) $data['pet_id']]);

        return redirect()->route('spa.services');
    }

    /** Step 2 – one package, then optional stand-alone add-on services. */
    public function services(Request $request)
    {
        $this->startModify($request);
        if (! session('spa.pet_id')) {
            return redirect()->route('spa.pet')->with('error', 'Please choose your pet first.');
        }

        return view('spa.services', [
            'packages' => SpaPackage::where('is_active', true)->orderBy('price')->get(),
            'addons' => Service::where('is_active', true)->orderBy('price')->get(),
            'summary' => $this->summary($request),
        ]);
    }

    public function saveServices(Request $request)
    {
        if (! session('spa.pet_id')) {
            return redirect()->route('spa.pet')->with('error', 'Please choose your pet first.');
        }
        $data = $request->validate([
            'spa_package_id' => ['required', 'integer'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
        ], ['spa_package_id.required' => 'Please choose one package.']);

        SpaPackage::where('is_active', true)->findOrFail($data['spa_package_id']);
        $addonIds = Service::where('is_active', true)->whereIn('service_id', $data['addon_ids'] ?? [])->pluck('service_id')->all();

        session(['spa.package_id' => (int) $data['spa_package_id'], 'spa.addon_ids' => $addonIds]);

        return redirect()->route('spa.datetime');
    }

    /** Step 3 – days that still have room for the whole appointment, then its free start times. */
    public function datetime(Request $request, BookingService $bookings)
    {
        $this->startModify($request);
        $summary = $this->summary($request);
        if (! $summary['pet']) {
            return redirect()->route('spa.pet')->with('error', 'Please choose your pet first.');
        }
        if (! $summary['package']) {
            return redirect()->route('spa.services')->with('error', 'Please choose a package first.');
        }

        $ignore = $this->replaceable($request)?->booking_id;   // the booking being changed does not block itself
        $month = $request->month ? Carbon::parse($request->month.'-01') : (session('spa.date') ? Carbon::parse(session('spa.date'))->startOfMonth() : today()->startOfMonth());
        if ($month->lt(today()->startOfMonth())) $month = today()->startOfMonth();

        $freeDays = $bookings->spaFreeDays($month, $summary['minutes'], $ignore);
        $date = $request->date && isset($freeDays[$request->date]) ? $request->date
            : (session('spa.date') && isset($freeDays[session('spa.date')]) ? session('spa.date') : array_key_first($freeDays));
        $grid = $date ? $bookings->spaTimeGrid(Carbon::parse($date), $summary['minutes'], $ignore) : [];
        $times = array_values(array_map(fn ($s) => $s['time'], array_filter($grid, fn ($s) => $s['status'] === 'ok')));

        return view('spa.datetime', [
            'summary' => $summary,
            'month' => $month,
            'freeDays' => $freeDays,
            'date' => $date,
            'times' => $times,
            'grid' => $grid,
            'isToday' => $date === today()->toDateString(),
            'chosenTime' => old('spa_start_time', $date === session('spa.date') ? session('spa.time') : null),
            'hours' => config('shop.spa'),
        ]);
    }

    /** Create spa booking → Deposit 30% bill. */
    public function book(Request $request, BookingService $bookings)
    {
        $data = $request->validate([
            'spa_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'spa_start_time' => ['required', 'date_format:H:i'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ], ['spa_start_time.required' => 'Please choose a start time.']);

        $summary = $this->summary($request);
        if (! $summary['pet'] || ! $summary['package']) {
            return redirect()->route('spa.pet')->with('error', 'Please start your spa booking again.');
        }
        session(['spa.date' => $data['spa_date'], 'spa.time' => $data['spa_start_time']]);

        $booking = $bookings->bookSpa($request->user(), $summary['pet'], $summary['package'], $summary['addons'],
            Carbon::parse($data['spa_date']), $data['spa_start_time'], $data['customer_note'] ?? null, $this->replaceable($request));

        session()->forget('spa');

        return redirect()->route('bookings.deposit', $booking);
    }

    /** "Your spa booking" side panel + wizard state. */
    private function summary(Request $request): array
    {
        $pet = session('spa.pet_id') ? Pet::with('animalCategory')->where('user_id', $request->user()->user_id)->find(session('spa.pet_id')) : null;
        $package = session('spa.package_id') ? SpaPackage::where('is_active', true)->find(session('spa.package_id')) : null;
        $addons = Service::whereIn('service_id', session('spa.addon_ids', []))->get();
        $total = ($package ? (float) $package->price : 0) + (float) $addons->sum('price');
        $minutes = ($package->duration_minutes ?? 0) + (int) $addons->sum('duration_minutes');
        $modifying = $this->replaceable($request);

        return compact('pet', 'package', 'addons', 'total', 'minutes', 'modifying');
    }

    /** ?modify={id} → load that unpaid pending booking into the wizard (once). */
    private function startModify(Request $request): void
    {
        if (! $request->filled('modify')) return;

        $booking = Booking::with('items', 'payments')->where('user_id', $request->user()->user_id)
            ->where('booking_type', 'spa')->find($request->integer('modify'));
        if (! $booking || ! $booking->isEditableByCustomer()) {
            session()->forget('spa.replace');
            return;
        }
        if ((int) session('spa.replace') === (int) $booking->booking_id) return;   // already loaded – keep newer choices

        session(['spa' => [
            'replace' => $booking->booking_id,
            'pet_id' => $booking->pet_id,
            'package_id' => $booking->items->firstWhere('item_type', 'package')?->spa_package_id,
            'addon_ids' => $booking->items->where('item_type', 'service')->pluck('service_id')->filter()->values()->all(),
            'date' => $booking->spa_date->toDateString(),
            'time' => substr($booking->spa_start_time, 0, 5),
        ]]);
    }

    private function replaceable(Request $request): ?Booking
    {
        $id = session('spa.replace');
        if (! $id) return null;

        $booking = Booking::with('payments')->where('user_id', $request->user()->user_id)->find($id);

        return $booking && $booking->isEditableByCustomer() ? $booking : null;
    }
}
