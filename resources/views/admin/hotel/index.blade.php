@extends('layouts.admin')
@section('title', 'Rooms')

@section('content')
@php
    $counts = $rooms->countBy('status');
@endphp

<div class="rh-head">
    <div>
        <h1>Pet hotel rooms</h1>
        <p>{{ $rooms->count() }} rooms across {{ $roomTypes->count() }} room types · {{ round(($counts['occupied'] ?? 0) / max(1, $rooms->count()) * 100) }}% occupied right now</p>
    </div>
    <a href="#add-room" class="btn btn-coral rh-head-btn">+ Add room</a>
</div>

<div class="rh-stats">
    <button type="button" class="rh-stat active" data-filter="all">
        <span class="rh-stat-label">All rooms</span><b>{{ $rooms->count() }}</b>
    </button>
    @foreach (\App\Models\Room::STATUSES as $s)
        <button type="button" class="rh-stat rh-stat-{{ $s }}" data-filter="{{ $s }}">
            <span class="rh-stat-label"><i class="rh-dot"></i>{{ label($s) }}</span><b>{{ $counts[$s] ?? 0 }}</b>
        </button>
    @endforeach
</div>

<div class="rh-layout">
    <div class="rh-main">
        <section class="rh-panel">
            <div class="rh-panel-head">
                <h2>Rooms</h2>
                <label class="rh-search"><span class="sr-only">Search rooms</span><input type="search" id="rh-search" placeholder="Search room or type…"></label>
            </div>

            <div class="rh-grid" id="rh-grid">
                @forelse ($rooms as $room)
                    <article class="rh-card" data-status="{{ $room->status }}" data-search="{{ strtolower($room->room_number.' '.$room->roomType->name) }}">
                        <form method="POST" action="{{ route('admin.hotel.rooms.update', $room) }}" enctype="multipart/form-data" class="rh-photo-form">
                            @csrf @method('PATCH')
                            <div class="rh-photo">
                                <img src="{{ $room->photoSrc() }}" alt="{{ $room->room_number }} – {{ $room->roomType->name }}" loading="lazy" @class(['is-placeholder' => ! $room->hasPhoto()])>
                                <span class="rh-badge rh-badge-{{ $room->status }}"><i class="rh-dot"></i>{{ label($room->status) }}</span>
                                <input id="ph-{{ $room->room_id }}" type="file" name="photo" accept="image/*" class="sr-only" data-autosubmit>
                                <label class="rh-photo-btn" for="ph-{{ $room->room_id }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                    {{ $room->hasPhoto() ? 'Change photo' : 'Add photo' }}
                                </label>
                            </div>
                        </form>

                        <div class="rh-body">
                            <div class="rh-title">
                                <h3>{{ $room->room_number }}</h3>
                                <span class="rh-price">{{ ks($room->roomType->price_per_night) }}<small>/night</small></span>
                            </div>
                            <div class="rh-meta">
                                <span>{{ $room->roomType->name }}</span>
                                <span>·</span>
                                <span>Up to {{ $room->roomType->max_pets }} {{ Str::plural('pet', $room->roomType->max_pets) }}</span>
                            </div>

                            <form method="POST" action="{{ route('admin.hotel.rooms.update', $room) }}" class="rh-status-form">
                                @csrf @method('PATCH')
                                <label for="st-{{ $room->room_id }}" class="sr-only">Status for {{ $room->room_number }}</label>
                                <select id="st-{{ $room->room_id }}" name="status" data-autosubmit>
                                    @foreach (\App\Models\Room::STATUSES as $s)<option value="{{ $s }}" @selected($room->status === $s)>{{ label($s) }}</option>@endforeach
                                </select>
                                <noscript><button class="btn btn-light btn-sm" type="submit">Save</button></noscript>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="rh-empty">No rooms yet. Add your first room on the right.</p>
                @endforelse
                <p class="rh-empty" id="rh-no-match" hidden>No rooms match this filter.</p>
            </div>
        </section>

        <section class="rh-panel">
            <div class="rh-panel-head"><h2>Room types</h2></div>
            <div class="table-wrap">
                <table class="rh-table">
                    <thead><tr><th>Type</th><th>Price / night</th><th>Max pets</th><th>Rooms</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($roomTypes as $type)
                        <tr>
                            <td><b>{{ $type->name }}</b> @unless ($type->is_active)<span class="badge badge-closed">Hidden</span>@endunless</td>
                            <td>{{ ks($type->price_per_night) }}</td>
                            <td>{{ $type->max_pets }}</td>
                            <td>{{ $type->rooms_count }}</td>
                            <td class="rh-td-action">
                                <details class="inline-edit">
                                    <summary>Edit</summary>
                                    <form method="POST" action="{{ route('admin.hotel.types.update', $type) }}">
                                        @csrf @method('PUT')
                                        @include('admin.hotel._type-fields', ['t' => $type, 'prefix' => 't'.$type->room_type_id])
                                        <label class="check field"><input type="checkbox" name="is_active" value="1" @checked($type->is_active)> Active</label>
                                        <button class="btn btn-coral btn-sm" type="submit">Save</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <aside class="rh-side">
        <form method="POST" action="{{ route('admin.hotel.rooms.store') }}" enctype="multipart/form-data" class="rh-panel" id="add-room">
            @csrf
            <div class="rh-panel-head"><h2>Add room</h2></div>

            <label class="rh-drop" for="nr-photo">
                <img id="nr-preview" alt="" hidden>
                <span class="rh-drop-empty" id="nr-empty">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                    <b>Upload room photo</b>
                    <small>JPG, PNG or WebP · up to 4 MB</small>
                </span>
            </label>
            <input id="nr-photo" type="file" name="photo" accept="image/*" class="sr-only">
            @error('photo')<p class="rh-error">{{ $message }}</p>@enderror

            <div class="field">
                <label for="nr-type">Room type</label>
                <select id="nr-type" name="room_type_id" required>@foreach ($roomTypes as $type)<option value="{{ $type->room_type_id }}" @selected(old('room_type_id') == $type->room_type_id)>{{ $type->name }} · {{ ks($type->price_per_night) }}</option>@endforeach</select>
            </div>
            <div class="field">
                <label for="nr-no">Room number</label>
                <input id="nr-no" name="room_number" value="{{ old('room_number') }}" placeholder="R-104" required>
                @error('room_number')<p class="rh-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-coral rh-block" type="submit">Add room</button>
        </form>

        <form method="POST" action="{{ route('admin.hotel.types.store') }}" class="rh-panel">
            @csrf
            <div class="rh-panel-head"><h2>Add room type</h2></div>
            @include('admin.hotel._type-fields', ['t' => null, 'prefix' => 'nt'])
            <button class="btn btn-light rh-block" type="submit">Add type</button>
        </form>
    </aside>
</div>

<script>
(function () {
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.type === 'file' && !el.files.length) return;
            el.closest('.rh-card') && el.closest('.rh-card').classList.add('is-saving');
            el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
        });
    });

    var input = document.getElementById('nr-photo'), preview = document.getElementById('nr-preview'), empty = document.getElementById('nr-empty');
    input.addEventListener('change', function () {
        var f = input.files[0];
        if (!f) { preview.hidden = true; empty.hidden = false; return; }
        preview.src = URL.createObjectURL(f);
        preview.hidden = false; empty.hidden = true;
    });

    var filter = 'all', search = document.getElementById('rh-search'), cards = document.querySelectorAll('.rh-card'), none = document.getElementById('rh-no-match');
    function apply() {
        var q = search.value.trim().toLowerCase(), shown = 0;
        cards.forEach(function (c) {
            var ok = (filter === 'all' || c.dataset.status === filter) && (!q || c.dataset.search.indexOf(q) !== -1);
            c.hidden = !ok; if (ok) shown++;
        });
        none.hidden = shown > 0 || !cards.length;
    }
    document.querySelectorAll('.rh-stat').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.rh-stat').forEach(function (x) { x.classList.toggle('active', x === b); });
            filter = b.dataset.filter; apply();
        });
    });
    search.addEventListener('input', apply);
})();
</script>
@endsection
