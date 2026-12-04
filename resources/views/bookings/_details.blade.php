{{-- Booking details grid (spa or hotel) --}}
<div class="meta">
    <div><span>{{ $booking->pets->count() > 1 ? 'Pets' : 'Pet' }}</span><b>{{ $booking->petNames() }}</b></div>
    @if ($booking->booking_type === 'spa')
        <div><span>Package</span><b>{{ $booking->title() }}</b></div>
        <div><span>Date &amp; time</span><b>{{ $booking->spa_date->format('j M Y') }} · {{ $booking->spaTimeLabel() }}</b></div>
        <div><span>Duration</span><b>{{ $booking->durationMinutes() }} min</b></div>
    @else
        <div><span>Room</span><b>{{ $booking->roomType->name }}@if ($booking->room) · {{ $booking->room->room_number }}@endif</b></div>
        <div><span>Check-in</span><b>{{ $booking->hotel_checkin_date->format('j M Y') }} · 12:00 PM</b></div>
        <div><span>Check-out</span><b>{{ $booking->hotel_checkout_date->format('j M Y') }} · 11:00 AM ({{ $booking->nights() }} {{ \Illuminate\Support\Str::plural('night', $booking->nights()) }})</b></div>
    @endif
</div>
