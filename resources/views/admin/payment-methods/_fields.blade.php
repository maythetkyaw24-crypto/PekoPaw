{{-- Payment method form fields. $m = method or null, $px = id prefix.
     Account fields are only for "manual" (QR / transfer) methods; the image is a QR code for those and a logo for card methods. --}}
@php
    $type = old('type', $m->type ?? 'manual');
    $online = $type === 'online';
    $hasImg = $m && $m->hasQr();
@endphp
<div class="pmf">
    <div class="form-grid">
        <div class="field"><label for="{{ $px }}-name">Name</label>
            <input id="{{ $px }}-name" name="name" value="{{ old('name', $m->name ?? '') }}" maxlength="50" placeholder="e.g. KBZPay" required></div>
        <div class="field"><label for="{{ $px }}-type">Type</label>
            <select id="{{ $px }}-type" name="type" data-method-type>
                @foreach (\App\Models\PaymentMethod::types() as $key => $text)<option value="{{ $key }}" @selected($type === $key)>{{ $text }}</option>@endforeach
            </select>
            <small class="pmf-hint" data-manual-only @if ($online) hidden @endif>Customer uploads a slip · you verify it</small>
            <small class="pmf-hint" data-online-only @if (! $online) hidden @endif>Confirmed automatically · {{ \App\Models\PaymentMethod::onlineLabel() }}</small>
        </div>
    </div>

    <div class="form-grid" data-manual-only @if ($online) hidden @endif>
        <div class="field"><label for="{{ $px }}-acc-name">Account name</label>
            <input id="{{ $px }}-acc-name" name="account_name" value="{{ old('account_name', $m->account_name ?? '') }}" maxlength="100" placeholder="Peko Paw Pet Care"></div>
        <div class="field"><label for="{{ $px }}-acc-no">Account / phone</label>
            <input id="{{ $px }}-acc-no" name="account_number" value="{{ old('account_number', $m->account_number ?? '') }}" maxlength="50" placeholder="09XXXXXXXXX"></div>
    </div>

    <div class="field"><label for="{{ $px }}-ins">Customer instructions <span class="pmf-opt">optional · one step per line</span></label>
        <textarea id="{{ $px }}-ins" name="instructions" rows="2" maxlength="1000">{{ old('instructions', $m->instructions ?? '') }}</textarea></div>

    <div class="pmf-row">
        <div class="field pmf-img">
            <span class="pmx-file-title"><span data-manual-only @if ($online) hidden @endif>QR code</span><span data-online-only @if (! $online) hidden @endif>Logo</span></span>
            <label class="pmx-file" for="{{ $px }}-qr">
                <input id="{{ $px }}-qr" type="file" name="qr_image" accept="image/png,image/jpeg,image/webp" data-qr-input="{{ $px }}-preview" class="sr-only">
                <span class="pmf-thumb">
                    <img id="{{ $px }}-preview" src="{{ $hasImg ? $m->qrUrl() : '' }}" alt="" @unless ($hasImg) hidden @endunless>
                    <svg data-empty-icon @if ($hasImg) hidden @endif width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                </span>
                <span class="pmx-file-text"><b data-file-name>{{ $hasImg ? 'Replace image' : 'Upload image' }}</b><small>PNG, JPG, WEBP · 2 MB</small></span>
                <span class="pmx-file-btn">Browse</span>
            </label>
            @if ($hasImg)
                <label class="pmf-remove"><input type="checkbox" name="remove_qr" value="1"> Remove current image</label>
            @endif
        </div>
        <div class="field pmf-sort"><label for="{{ $px }}-sort">Position</label>
            <input id="{{ $px }}-sort" type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $m->sort_order ?? '') }}" placeholder="auto"></div>
    </div>
</div>
