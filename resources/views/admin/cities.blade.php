@extends('layouts.app')
@section('title', 'Locations')
@section('content')
<div class="card">
    <h1>Default locations</h1>
    <p class="muted">Locations marked <em>Default</em> are pre-selected for visitors; the others are still offered as options. Order controls column order.
        Time zones use standard names such as <code>America/New_York</code> (daylight saving is applied automatically).</p>
    <div class="scroll">
    <table class="admin">
        <thead><tr><th>Name</th><th style="width:4rem">State</th><th>Latitude</th><th>Longitude</th><th>Time zone</th><th style="width:5rem">Order</th><th>Default</th><th></th></tr></thead>
        <tbody>
        @foreach ($cities as $c)
            <tr>
                <td><input form="u{{ $c->id }}" type="text" name="name" value="{{ $c->name }}" required></td>
                <td><input form="u{{ $c->id }}" type="text" name="state" value="{{ $c->state }}" maxlength="2" required></td>
                <td><input form="u{{ $c->id }}" type="number" step="any" name="latitude" value="{{ $c->latitude }}" required></td>
                <td><input form="u{{ $c->id }}" type="number" step="any" name="longitude" value="{{ $c->longitude }}" required></td>
                <td><input form="u{{ $c->id }}" type="text" name="timezone" value="{{ $c->timezone }}" list="zones" required></td>
                <td><input form="u{{ $c->id }}" type="number" name="sort_order" value="{{ $c->sort_order }}" min="0"></td>
                <td><input form="u{{ $c->id }}" type="checkbox" name="is_default" value="1" @checked($c->is_default)></td>
                <td style="white-space:nowrap">
                    <button form="u{{ $c->id }}" class="btn small" type="submit">Save</button>
                    <button form="d{{ $c->id }}" class="btn small danger" type="submit" onclick="return confirm('Delete {{ addslashes($c->name) }}?')">Delete</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @foreach ($cities as $c)
        <form id="u{{ $c->id }}" method="post" action="{{ route('admin.cities.update', $c) }}">@csrf @method('PUT')</form>
        <form id="d{{ $c->id }}" method="post" action="{{ route('admin.cities.destroy', $c) }}">@csrf @method('DELETE')</form>
    @endforeach
    <datalist id="zones">
        @foreach (['America/New_York', 'America/Chicago', 'America/Denver', 'America/Phoenix', 'America/Los_Angeles', 'America/Anchorage', 'Pacific/Honolulu', 'America/Puerto_Rico'] as $z)<option value="{{ $z }}">@endforeach
    </datalist>
</div>

<div class="card">
    <h2>Add a location</h2>
    @if ($zipsLoaded)
        <div class="row">
            <div><label for="zip-lookup">Fill in from ZIP code</label><input id="zip-lookup" type="text" inputmode="numeric" maxlength="10" placeholder="e.g. 28202"></div>
            <div class="shrink"><button type="button" class="btn secondary" id="lookup">Look up</button></div>
        </div>
        <p class="muted" id="lookup-msg"></p>
    @else
        <p class="muted">ZIP lookup is not available yet — run <code>php artisan zips:import</code> on the server.</p>
    @endif
    <form method="post" action="{{ route('admin.cities.store') }}" id="new-city">
        @csrf
        <div class="row">
            <div><label>Name</label><input type="text" name="name" required></div>
            <div><label>State</label><input type="text" name="state" maxlength="2" required></div>
            <div><label>Latitude</label><input type="number" step="any" name="latitude" required></div>
            <div><label>Longitude <span class="muted">(west is negative)</span></label><input type="number" step="any" name="longitude" required></div>
            <div><label>Time zone</label><input type="text" name="timezone" list="zones" value="America/New_York" required></div>
            <div><label>Order</label><input type="number" name="sort_order" value="{{ ($cities->max('sort_order') ?? 0) + 1 }}" min="0"></div>
        </div>
        <label style="font-weight:400"><input type="checkbox" name="is_default" value="1" checked> Default (pre-selected for visitors)</label>
        <p><button class="btn" type="submit">Add location</button></p>
    </form>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('lookup')?.addEventListener('click', async () => {
    const zip = document.getElementById('zip-lookup').value.trim();
    const msg = document.getElementById('lookup-msg');
    const res = await fetch(@json(url('/admin/cities/lookup')) + '/' + encodeURIComponent(zip), {headers: {Accept: 'application/json'}});
    if (!res.ok) { msg.textContent = 'ZIP code not found.'; return; }
    const z = await res.json();
    const f = document.getElementById('new-city');
    f.name.value = z.city; f.state.value = z.state; f.latitude.value = z.latitude; f.longitude.value = z.longitude; f.timezone.value = z.timezone;
    msg.textContent = 'Filled in ' + z.city + ', ' + z.state + ' — check the time zone, then add.';
});
</script>
@endpush
