@extends('layouts.app')
@section('content')
<div class="card">
    <h1>Friday sunset &amp; Sabbath offering schedule</h1>
    <p class="muted">Choose a year and the locations you need, then view the schedule or download it as a PDF.</p>

    @if ($years->isEmpty())
        <div class="alert err">No offering schedule has been entered yet. An administrator needs to add one.</div>
    @else
    <form method="get" action="{{ route('schedule') }}">
        <label for="year">Year</label>
        <select id="year" name="year" style="max-width: 10rem">
            @foreach ($years as $y)<option value="{{ $y }}" @selected((int) old('year', $years->last()) === $y)>{{ $y }}</option>@endforeach
        </select>

        @if ($cities->isNotEmpty())
            <label>Locations</label>
            <div class="checks">
                @foreach ($cities as $city)
                    <label><input type="checkbox" name="cities[]" value="{{ $city->id }}"
                        @checked(old('cities') ? in_array($city->id, (array) old('cities')) : $city->is_default)>
                        {{ $city->name }}, {{ $city->state }}</label>
                @endforeach
            </div>
        @endif

        @if ($zipsLoaded)
            <label>Your own locations <span class="muted">(optional — by ZIP code, with a column heading of your choice)</span></label>
            <div id="zips">
                @php($oz = (array) old('zip', ['']))
                @foreach ($oz as $i => $z)
                    <div class="zip-row">
                        <input type="text" name="zip[]" value="{{ $z }}" placeholder="ZIP code" inputmode="numeric" maxlength="10" aria-label="ZIP code">
                        <input type="text" name="label[]" value="{{ old('label.'.$i) }}" placeholder="Column heading, e.g. Someville SDA Church" maxlength="60" aria-label="Column heading">
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn secondary small" id="add-zip">+ Add another ZIP code</button>
            <p class="muted">If you leave the heading blank, the city and state for the ZIP code are used.</p>
        @endif

        <p style="margin-top:1.25rem" class="row">
            <button class="btn shrink" type="submit">View schedule</button>
            <button class="btn secondary shrink" type="submit" formaction="{{ route('schedule.pdf') }}">Download PDF</button>
        </p>
    </form>
    @endif
</div>
@endsection
@push('scripts')
<script>
document.getElementById('add-zip')?.addEventListener('click', () => {
    const first = document.querySelector('#zips .zip-row');
    const row = first.cloneNode(true);
    row.querySelectorAll('input').forEach(i => i.value = '');
    document.getElementById('zips').appendChild(row);
    row.querySelector('input').focus();
});
</script>
@endpush
