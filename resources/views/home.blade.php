@extends('layouts.app')
@section('title', $schedule['title'] ?? 'Sabbath Offering & Sunset Schedule')
@push('head')
<style>
    @include('schedule._styles')
    .step { display: flex; align-items: baseline; gap: .6rem; margin: 0 0 .85rem; }
    .step .n { flex: 0 0 auto; width: 1.7rem; height: 1.7rem; border-radius: 50%; background: #2f4f7f; color: #fff; font-weight: 700; font-size: .9rem; display: inline-flex; align-items: center; justify-content: center; }
    .step h2 { margin: 0; font-size: 1.15rem; }
    .step .tools { margin-left: auto; font-size: .85rem; }
    .step .tools button { background: none; border: 0; color: #2f4f7f; cursor: pointer; font: inherit; text-decoration: underline; padding: 0 .25rem; }
    .years { display: flex; gap: .5rem; flex-wrap: wrap; }
    .chip { position: relative; display: inline-block; margin: 0; font-weight: 500; }
    .chip input { position: absolute; opacity: 0; inset: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; }
    .chip span { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1rem; border: 2px solid #c9d3de; border-radius: 999px; background: #fff; color: #2b3a4a; transition: all .12s; user-select: none; }
    .chip span::before { content: ""; width: .95rem; height: .95rem; border-radius: 50%; border: 2px solid #b8c2cc; background: #fff; flex: 0 0 auto; }
    .chip:hover span { border-color: #7f9cc4; }
    .chip input:checked + span { background: #2f4f7f; border-color: #2f4f7f; color: #fff; box-shadow: 0 2px 6px rgba(47,79,127,.3); }
    .chip input:checked + span::before { border-color: #fff; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M3.5 8.5l3 3 6-7' fill='none' stroke='%232f4f7f' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/80% no-repeat; }
    .chip input:focus-visible + span { outline: 3px solid #f2b705; outline-offset: 2px; }
    .chip.year span::before { display: none; }
    .chip.year span { padding: .5rem 1.15rem; font-weight: 600; }
    .cities { display: flex; flex-wrap: wrap; gap: .6rem; }
    .cities .chip small { opacity: .7; font-weight: 400; }
    .zip-row { grid-template-columns: 150px 1fr 2.2rem; align-items: center; }
    .zip-row .rm { border: 0; background: none; color: #b42318; font-size: 1.4rem; line-height: 1; cursor: pointer; }
    .actions { display: flex; gap: .75rem; flex-wrap: wrap; align-items: center; }
    .btn.big { padding: .7rem 1.4rem; font-size: 1rem; border-radius: 8px; font-weight: 600; }
    .btn.big.gold { background: #f2b705; border-color: #f2b705; color: #1f2933; }
    .card.section { padding: 1.4rem 1.5rem; border-radius: 12px; }
    #options[hidden] { display: none; }
    #options { border-top: 4px solid #2f4f7f; }
    .toolbar { display: flex; gap: .6rem; flex-wrap: wrap; margin-bottom: 1rem; }
    @media (max-width: 600px) { .zip-row { grid-template-columns: 1fr 2.2rem; } .zip-row input:nth-child(2) { grid-column: 1 / 2; } }
</style>
@endpush

@section('header-tools')
    <button type="button" class="gear" id="gear" aria-controls="options" aria-expanded="{{ $openOptions ? 'true' : 'false' }}" title="Change options" aria-label="Change options">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
    </button>
@endsection

@section('content')
@if ($years->isEmpty())
    <div class="alert err">No offering schedule has been entered yet. An administrator needs to add one.</div>
@else
<form method="get" action="{{ route('home') }}" id="options" class="noprint" @if (! $openOptions) hidden @endif>
    <div class="card section">
        <div class="step"><span class="n">1</span><h2>Year</h2></div>
        <div class="years">
            @foreach ($years as $y)
                <label class="chip year"><input type="radio" name="year" value="{{ $y }}" @checked($selectedYear === $y)><span>{{ $y }}</span></label>
            @endforeach
        </div>
    </div>

    @if ($cities->isNotEmpty())
    <div class="card section">
        <div class="step"><span class="n">2</span><h2>Locations</h2>
            <span class="tools"><button type="button" data-all="1">Select all</button>·<button type="button" data-all="0">Clear</button></span>
        </div>
        <div class="cities" id="cities">
            @foreach ($cities as $city)
                <label class="chip"><input type="checkbox" name="cities[]" value="{{ $city->id }}" @checked(in_array($city->id, $selectedCities))>
                    <span>{{ $city->name }} <small>{{ $city->state }}</small></span></label>
            @endforeach
        </div>
    </div>
    @endif

    @if ($zipsLoaded)
    <div class="card section">
        <div class="step"><span class="n">{{ $cities->isNotEmpty() ? 3 : 2 }}</span><h2>Add your own locations <span class="muted" style="font-weight:400">(optional)</span></h2></div>
        <p class="muted" style="margin-top:-.4rem">Enter a ZIP code and a column heading, such as “Someville SDA Church”. Leave the heading blank to use the city and state.</p>
        <div id="zips">
            @foreach ($zipRows as $row)
                <div class="zip-row">
                    <input type="text" name="zip[]" value="{{ $row['zip'] }}" placeholder="ZIP code" inputmode="numeric" maxlength="10" aria-label="ZIP code">
                    <input type="text" name="label[]" value="{{ $row['label'] }}" placeholder="Column heading" maxlength="60" aria-label="Column heading">
                    <button type="button" class="rm" title="Remove" aria-label="Remove this location">&times;</button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn secondary small" id="add-zip">+ Add another ZIP code</button>
    </div>
    @endif

    <div class="actions" style="margin-bottom:1.25rem">
        <button class="btn big" type="submit">Update schedule</button>
        <button class="btn big gold" type="submit" formaction="{{ route('schedule.pdf') }}">&#8681; Download PDF</button>
    </div>
</form>
@endif

@if ($schedule)
    <div class="toolbar noprint">
        <a class="btn big gold" href="{{ route('schedule.pdf', $query) }}">&#8681; Download PDF</a>
        <button class="btn big secondary" type="button" onclick="window.print()">Print</button>
    </div>
    @foreach ($schedule['pages'] as $page)
        <div class="card sched-page scroll">
            <table class="sched-head"><tr>
                <td class="logo">@if (\App\Support\Branding::logo())<img src="{{ route('branding.logo') }}" alt="">@endif</td>
                <td class="titles"><div class="org">{{ $schedule['org'] }}</div><div class="sub">{{ $schedule['title'] }}</div></td>
                <td class="logo"></td>
            </tr></table>
            @include('schedule._table', ['page' => $page])
        </div>
    @endforeach
    @if (empty($schedule['pages']))<div class="alert err">There are no offerings entered for {{ $schedule['year'] }}.</div>@endif
    <p class="muted noprint">Times are Friday sunset in each location's local time zone, rounded to the nearest minute. Use the gear icon at the top right to change the year or locations.</p>
@endif
@endsection

@push('scripts')
<script>
const gear = document.getElementById('gear'), options = document.getElementById('options');
gear?.addEventListener('click', () => {
    const show = options.hidden;
    options.hidden = !show;
    gear.setAttribute('aria-expanded', show);
    if (show) options.scrollIntoView({behavior: 'smooth', block: 'start'});
});
const zips = document.getElementById('zips');
document.getElementById('add-zip')?.addEventListener('click', () => {
    const row = zips.querySelector('.zip-row').cloneNode(true);
    row.querySelectorAll('input').forEach(i => i.value = '');
    zips.appendChild(row);
    row.querySelector('input').focus();
});
zips?.addEventListener('click', e => {
    if (!e.target.classList.contains('rm')) return;
    const rows = zips.querySelectorAll('.zip-row');
    if (rows.length > 1) e.target.closest('.zip-row').remove();
    else rows[0].querySelectorAll('input').forEach(i => i.value = '');
});
document.querySelectorAll('[data-all]').forEach(b => b.addEventListener('click', () =>
    document.querySelectorAll('#cities input').forEach(i => i.checked = b.dataset.all === '1')));
</script>
@endpush
