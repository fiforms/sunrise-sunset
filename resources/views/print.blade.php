@extends('layouts.app')
@section('title', 'Print PDF')

@push('head')
<style>
    .pp { max-width: 640px; margin: 0 auto; }
    .pp h1 { margin-top: 0; }
    .pp .tools { margin: .5rem 0; }
    .pp .tools button { background: none; border: 0; color: #2F557F; font: inherit; text-decoration: underline; padding: .3rem; cursor: pointer; }
    .pp .pick { display: flex; align-items: center; gap: .8rem; padding: .85rem .3rem; border-bottom: 1px solid #e3e8ee; font-size: 1.1rem; cursor: pointer; }
    .pp .pick input { width: 1.5rem; height: 1.5rem; flex: none; }
    .pp .pick small { color: #5f6c7b; }
    .pp .btn { display: block; width: 100%; text-align: center; margin-top: 1rem; }
</style>
@endpush

@section('content')
<div class="pp"><div class="card">
    <h1>Print PDF</h1>
    <form id="pp" method="get" action="{{ route('schedule.pdf') }}" target="_blank">
        <label for="pp-year">Year</label>
        <select id="pp-year" name="year">
            @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach
        </select>

        <h2 style="margin:1.2rem 0 0">Locations</h2>
        <div class="tools"><button type="button" data-all="1">Select all</button> · <button type="button" data-all="0">Clear</button></div>
        @foreach ($cities as $city)
            <label class="pick"><input type="checkbox" data-kind="c" value="{{ $city->id }}" @checked(in_array($city->id, $checked))><span>{{ $city->name }} <small>{{ $city->state }}</small></span></label>
        @endforeach
        @foreach ($zips as $z)
            <label class="pick"><input type="checkbox" data-kind="z" value="{{ \App\Support\ShareQuery::zipParam([$z]) }}" checked><span>{{ $z['label'] !== '' ? $z['label'] : 'ZIP '.$z['zip'] }} <small>{{ $z['zip'] }}</small></span></label>
        @endforeach
        <input type="hidden" name="cities" value="" id="pp-cities" disabled>
        <input type="hidden" name="zip" value="" id="pp-zip" disabled>
        <p class="muted" id="pp-err" style="color:#b3261e" hidden>Choose at least one location.</p>
        <button class="btn big gold" type="submit">View/Print PDF</button>
        <a class="btn big secondary" href="{{ route('home', ['year' => $year]) }}">Back to schedule</a>
    </form>
</div></div>
@endsection

@push('scripts')
<script>
(() => {
    const f = document.getElementById('pp'), boxes = [...f.querySelectorAll('input[type=checkbox]')];
    f.querySelectorAll('[data-all]').forEach(b => b.addEventListener('click', () => boxes.forEach(x => x.checked = b.dataset.all === '1')));
    f.addEventListener('submit', e => {
        const on = k => boxes.filter(x => x.checked && x.dataset.kind === k).map(x => x.value);
        const c = on('c'), z = on('z');
        document.getElementById('pp-err').hidden = c.length + z.length > 0;
        if (!c.length && !z.length) { e.preventDefault(); return; }
        const set = (id, v) => { const h = document.getElementById(id); h.value = v; h.disabled = v === ''; };
        set('pp-cities', c.join(',')); set('pp-zip', z.join(','));
    });
})();
</script>
@endpush
