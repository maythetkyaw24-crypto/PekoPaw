{{-- "Your spa booking" side panel --}}
@php
    $m = $summary['minutes'];
    $dur = $m ? (intdiv($m, 60) ? intdiv($m, 60).' hr ' : '').($m % 60 ? ($m % 60).' min' : '') : '—';
@endphp
<aside class="card sticky">
    <h3>Your spa booking</h3>
    <div class="sum-row"><span>Pet</span><b>{{ $summary['pet'] ? $summary['pet']->name.' ('.$summary['pet']->animalCategory->name.')' : 'Not selected' }}</b></div>
    <div class="sum-row"><span>Package</span><b data-sum-package>{{ $summary['package']->name ?? 'Not selected' }}</b></div>
    <div class="sum-row"><span>Add-ons</span><b data-sum-addons>{{ $summary['addons']->isNotEmpty() ? $summary['addons']->pluck('name')->implode(', ') : 'None' }}</b></div>
    <div class="sum-row"><span>Est. duration</span><b data-sum-duration>{{ $dur }}</b></div>
    @isset($date)
        <div class="sum-row"><span>Date</span><b>{{ $date ? \Illuminate\Support\Carbon::parse($date)->format('j M Y') : 'Not selected' }}</b></div>
    @endisset
    <div class="sum-total"><b style="font:600 15px var(--sans);color:var(--text)">Total</b><b data-sum-total>{{ ks($summary['total']) }}</b></div>
    <div class="deposit-box"><div><small>Deposit due at booking (30%)</small><b data-sum-deposit>{{ ks($summary['total'] * 0.3) }}</b></div><span aria-hidden="true">→</span></div>
    <button class="btn btn-primary btn-block" type="submit" @disabled($disabled ?? false)>{!! $buttonLabel !!} <span class="arrow" aria-hidden="true"></span></button>
    <p class="xs muted" style="margin:10px 0 0">A <b>30% deposit</b> secures your booking. The rest is paid in cash when you arrive.</p>
</aside>
