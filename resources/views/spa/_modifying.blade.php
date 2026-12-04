@if (! empty($summary['modifying']))
    <div class="container" style="margin-top:18px">
        <div class="alert alert-warning" role="status" style="margin:0">
            You are changing booking <b>{{ $summary['modifying']->code() }}</b>. When you create the booking again it replaces the old one
            (the deposit was not paid yet). <a class="link" href="{{ route('bookings.deposit', $summary['modifying']) }}">Keep the old booking</a>
        </div>
    </div>
@endif
