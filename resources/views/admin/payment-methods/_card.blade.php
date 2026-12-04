{{-- One payment method: card in the admin list + its edit dialog. $m = PaymentMethod (with payments_count, paid_count). --}}
    @php($rate = $m->payments_count ? round($m->paid_count / $m->payments_count * 100) : 0)
    <article class="pmx-card {{ $m->is_active ? '' : 'is-off' }}">
        <div class="pmx-qr">
            @if ($m->hasQr())
                <a href="{{ $m->qrUrl() }}" target="_blank" rel="noopener" title="Open full size"><img src="{{ $m->qrUrl() }}" alt="{{ $m->isManual() ? 'QR code' : 'Logo' }} for {{ $m->name }}"></a>
            @elseif ($m->isManual())
                <button type="button" class="pmx-qr-missing" data-open="edit-{{ $m->payment_method_id }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v7h-7"/></svg>
                    Add QR
                </button>
            @else
                <span class="pmx-qr-card">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                </span>
            @endif
        </div>

        <div class="pmx-body">
            <div class="pmx-top">
                <div class="pmx-name">
                    <span class="pmx-logo">{{ $m->badge() }}</span>
                    <div>
                        <h3>{{ $m->name }} <span class="pm-badge pm-badge-{{ $m->isManual() ? 'manual' : 'online' }}">{{ $m->isManual() ? 'Slip Verification' : 'Instant' }}</span></h3>
                        <span class="pmx-type">{{ $m->isManual() ? 'Transfer & upload slip · you approve in Payments' : 'Gateway · '.\App\Models\PaymentMethod::onlineLabel().' · auto-paid' }}</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.payment-methods.toggle', $m) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="pmx-switch" role="switch" aria-checked="{{ $m->is_active ? 'true' : 'false' }}" aria-label="{{ $m->is_active ? 'Disable' : 'Enable' }} {{ $m->name }}">
                        <span class="pmx-switch-track"><span></span></span>
                        <span class="pmx-switch-text">{{ $m->is_active ? 'Enabled' : 'Disabled' }}</span>
                    </button>
                </form>
            </div>

            @if ($m->account_name || $m->account_number)
                <div class="pmx-account">
                    @if ($m->account_name)<div><span>Account name</span><b>{{ $m->account_name }}</b></div>@endif
                    @if ($m->account_number)
                        <div><span>Account / phone</span><b class="pmx-mono">{{ $m->account_number }} <button type="button" class="pmx-copy" data-copy="{{ $m->account_number }}" aria-label="Copy number">Copy</button></b></div>
                    @endif
                </div>
            @endif

            @if ($m->isManual() && ! $m->hasQr())
                <p class="pmx-alert">Upload a QR code so customers can scan and pay.</p>
            @endif

            <div class="pmx-foot">
                <div class="pmx-metrics">
                    <span><b>{{ $m->payments_count }}</b> payments</span>
                    <span><b>{{ $m->paid_count }}</b> paid</span>
                    <span><b>{{ $rate }}%</b> success</span>
                    <span>Position <b>{{ $m->sort_order }}</b></span>
                </div>
                <div class="pmx-actions">
                    <button type="button" class="btn btn-light btn-sm" data-open="edit-{{ $m->payment_method_id }}">Edit</button>
                    <form method="POST" action="{{ route('admin.payment-methods.destroy', $m) }}" data-confirm="Delete {{ $m->name }}? Past payments keep the name.">
                        @csrf @method('DELETE')
                        <button class="btn btn-light btn-sm pmx-danger" type="submit">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </article>

    <dialog class="o-dialog o-dialog-wide pmx-dialog" id="edit-{{ $m->payment_method_id }}" @if ($errors->any() && old('_edit') == $m->payment_method_id) data-autoopen @endif>
        <form method="POST" action="{{ route('admin.payment-methods.update', $m) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <input type="hidden" name="_edit" value="{{ $m->payment_method_id }}">
            <div class="pmx-dialog-head">
                <div>
                    <h3>Edit payment method</h3>
                    <p class="pmf-sub">{{ $m->name }}</p>
                </div>
                <button type="button" class="pmx-close" data-close aria-label="Close">×</button>
            </div>
            @if ($errors->any() && old('_edit') == $m->payment_method_id)
                <div class="pmx-errors">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
            @endif
            @include('admin.payment-methods._fields', ['m' => $m, 'px' => 'pm'.$m->payment_method_id])
            <div class="pmx-dialog-foot">
                <label class="pmf-toggle"><input type="checkbox" name="is_active" value="1" @checked($m->is_active)><span class="pmf-track" aria-hidden="true"></span> Show to customers</label>
                <div class="pmf-btns">
                    <button type="button" class="btn btn-light" data-close>Cancel</button>
                    <button class="btn btn-coral" type="submit">Save changes</button>
                </div>
            </div>
        </form>
    </dialog>
