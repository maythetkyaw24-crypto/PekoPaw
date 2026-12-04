<details class="inline-edit">
    <summary>Cancel booking</summary>
    <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="stack" data-confirm="Cancel this booking and release the slot?">
        @csrf
        <div class="field" style="margin:0"><label for="reason">Reason (sent to the customer)</label><input id="reason" name="reason" placeholder="e.g. Pet is not vaccinated"></div>
        <p class="small muted" style="margin:0">The slot is released and the customer is notified. A paid deposit is kept.</p>
        <button class="btn btn-light btn-sm" type="submit" style="align-self:flex-start;color:var(--red)">Cancel booking</button>
    </form>
</details>
