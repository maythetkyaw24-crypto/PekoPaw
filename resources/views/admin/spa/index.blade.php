@extends('layouts.admin')
@section('title', 'Spa packages & add-ons')

@section('content')
<div class="page-title">
    <div>
        <h1>Spa packages &amp; add-ons</h1>
        <p class="small muted" style="margin:4px 0 0">Open {{ $hours['open'] }}–{{ $hours['close'] }} · {{ $hours['stations'] }} grooming stations</p>
    </div>
    <a class="btn btn-light btn-sm" href="{{ route('admin.schedule.spa') }}">Open spa schedule</a>
</div>

<div class="grid spa-layout">
    <div class="stack" style="min-width:0">
        @foreach (['package' => $packages, 'service' => $services] as $kind => $rows)
            <div class="card">
                <div class="row between"><h3 style="margin:0">{{ $kind === 'package' ? 'Packages' : 'Add-on services' }}</h3>
                    <span class="small muted">{{ $rows->count() }} {{ $kind === 'package' ? 'packages' : 'add-ons' }}</span></div>
                <div class="table-wrap" style="margin-top:12px">
                    <table>
                        <thead><tr><th>Name</th><th>Price</th><th>Duration</th><th>Booked</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $row)
                            @php($id = $kind === 'package' ? $row->spa_package_id : $row->service_id)
                            <tr>
                                <td><b>{{ $row->name }}</b>
                                    @if ($kind === 'package' && $row->inclusions())<br><span class="xs muted">{{ implode(' · ', $row->inclusions()) }}</span>
                                    @elseif ($row->description)<br><span class="xs muted">{{ $row->description }}</span>@endif</td>
                                <td>{{ ks($row->price) }}</td>
                                <td>{{ $row->duration_minutes }} min</td>
                                <td>{{ $row->booking_items_count }}</td>
                                <td><span class="badge {{ $row->is_active ? 'badge-active' : 'badge-closed' }}">{{ $row->is_active ? 'Active' : 'Hidden' }}</span></td>
                                <td>
                                    <details class="inline-edit">
                                        <summary>Edit</summary>
                                        <form method="POST" action="{{ $kind === 'package' ? route('admin.spa.packages.update', $row) : route('admin.spa.services.update', $row) }}">
                                            @csrf @method('PUT')
                                            @include('admin.spa._package-fields', ['p' => $row, 'prefix' => $kind[0].$id, 'kind' => $kind])
                                            <label class="check field"><input type="checkbox" name="is_active" value="1" @checked($row->is_active)> Active (bookable)</label>
                                            <button class="btn btn-coral btn-sm" type="submit">Save</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">Nothing yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    <div class="stack spa-side">
        <form method="POST" action="{{ route('admin.spa.packages.store') }}" class="card">
            @csrf
            <h3>New package</h3>
            @include('admin.spa._package-fields', ['p' => null, 'prefix' => 'np', 'kind' => 'package'])
            <button class="btn btn-coral" type="submit">Add package</button>
        </form>
        <form method="POST" action="{{ route('admin.spa.services.store') }}" class="card">
            @csrf
            <h3>New add-on service</h3>
            @include('admin.spa._package-fields', ['p' => null, 'prefix' => 'ns', 'kind' => 'service'])
            <button class="btn btn-coral" type="submit">Add add-on</button>
        </form>
    </div>
</div>
@endsection
