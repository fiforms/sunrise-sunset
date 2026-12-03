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
    #options[hidden], #m-options[hidden] { display: none; }
    #m-options { margin-top: .8rem; border-top: 4px solid #2f4f7f; }
    #options { border-top: 4px solid #2f4f7f; }
    .api-links { font-size: .8rem; margin: 0 0 1rem; }
    .api-links code { font-size: .95em; }
    #toast { position: fixed; left: 50%; bottom: 1.5rem; transform: translate(-50%, 1rem); background: #1f2933; color: #fff; padding: .7rem 1.2rem; border-radius: 8px; box-shadow: 0 4px 14px rgba(0,0,0,.3); opacity: 0; pointer-events: none; transition: all .2s; z-index: 50; }
    #toast.show { opacity: 1; transform: translate(-50%, 0); }
    header.site nav .gear { display: inline-flex; align-items: center; gap: .4rem; }
    header.site nav .gear .icon { display: block; }
    header.site nav #calc-link { margin-right: .5rem; }
    header.site nav #share { margin-right: 0; background: none; cursor: pointer; color: inherit; font: inherit; }
    .toolbar { display: flex; gap: .6rem; flex-wrap: wrap; margin-bottom: 1rem; }
    @media (max-width: 600px) { .zip-row { grid-template-columns: 1fr 2.2rem; } .zip-row input:nth-child(2) { grid-column: 1 / 2; } }

    /* ---- Wide screens (1100px and up): everything about 125% so it fills a large monitor ---- */
    .mob { display: none; }
    @media (min-width: 1100px) {
        html { font-size: 125%; }
        main { max-width: min(1500px, 95vw); }
        .sched-page table.sched { font-size: 11.25pt; }
        .sched-page table.sched th { font-size: 9.4pt; }
        .sched-page table.sched th.title { font-size: 16pt; }
        .sched-page table.sched td.mo b { font-size: 10.6pt; }
        .sched-page table.sched.half td.mo { width: 82pt; }
        .sched-page table.sched.half td.day { width: 25pt; }
        .sched-page table.sched.half th.col, .sched-page table.sched.half td.tm { width: 62pt; }
        .sched-page table.sched.half th.title { font-size: 13pt; }
        .sched-page .sched-head .org { font-size: 25pt; }
        .sched-page .sched-head .sub { font-size: 17.5pt; }
        .sched-page .sched-head .logo { width: 179px; }
        .sched-page .sched-head .logo img { height: 101px; }
    }

    /* ---- Narrow screens (under 1100px): a separate, single-location phone layout ---- */
    @media (max-width: 1099px) {
        .desk { display: none; }
        .mob { display: block; }
        header.site nav .gear { font-size: .85rem; padding: .3rem .6rem; }
        header.site { padding: .6rem .9rem; }
        header.site .brand { font-size: .95rem; }
        main { margin: 0 auto 1.5rem; padding: 0 .9rem; }
        .mob { max-width: 640px; margin-inline: auto; }
    }
    .m-bar { position: sticky; top: 0; z-index: 5; background: #f4f6f8; padding: .8rem 0 .6rem; margin-bottom: .25rem; border-bottom: 1px solid #dde3ea; }
    .m-bar label { margin: 0 0 .2rem; font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #5f6c7b; }
    .m-bar select { font-size: 1.15rem; padding: .7rem .8rem; min-height: 3.1rem; border-radius: 10px; border: 2px solid #2F557F; font-weight: 600; color: #2F557F; background-color: #fff; }
    .m-bar .m-year { margin-top: .6rem; }
    .m-bar .m-year select { font-size: 1rem; min-height: 2.6rem; }
    .m-head { text-align: center; margin: 1rem 0 .2rem; }
    .m-head .org { color: #2F557F; font-weight: 800; font-size: 1.2rem; line-height: 1.25; }
    .m-head .sub { color: #2F557F; font-weight: 700; font-size: 1rem; margin-top: .2rem; }
    .m-month { color: #2F557F; font-weight: 800; font-size: 1.05rem; letter-spacing: .06em; margin: 1.5rem 0 .1rem; padding-bottom: .3rem; border-bottom: 2px solid #2F557F; }
    .m-row { display: grid; grid-template-columns: 2.2rem 1fr auto; gap: .6rem; align-items: center; padding: .8rem .15rem; border-bottom: 1px solid #e3e8ee; }
    .m-row .d { text-align: right; font-weight: 700; color: #5f6c7b; font-size: 1.1rem; }
    .m-row .n { font-size: 1.05rem; line-height: 1.3; }
    .m-row .tm { font-weight: 800; font-size: 1.35rem; color: #2F557F; font-variant-numeric: tabular-nums; }
    .m-top-pdf { margin: .9rem 0 0; }
    .m-top-pdf .btn { display: block; text-align: center; }
    .m-actions { margin: 1.5rem 0 1rem; display: grid; gap: .7rem; }
    .m-actions .btn { text-align: center; }
    .mob details { background: #fff; border: 1px solid #dde3ea; border-radius: 10px; padding: .8rem 1rem; margin-bottom: 1rem; }
    .mob summary { cursor: pointer; font-weight: 600; color: #2F557F; }
    .mob details form { margin-top: .75rem; display: grid; gap: .5rem; }
    @foreach (($mobile['locations'] ?? []) as $i => $loc)
    .sel-{{ $i }} .t:not(.t{{ $i }}) { display: none; }
    @endforeach
</style>
@endpush

@section('header-tools')
    <button type="button" class="gear" id="share" title="Copy a link to this schedule" aria-label="Share: copy link to this schedule"><svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 10.5l6.8-4M8.6 13.5l6.8 4"/></svg></button>
    <a class="gear" id="calc-link" href="{{ route('calculator') }}" title="Calculator: sunrise and sunset for any date and place" aria-label="Calculator"><svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="2.5" width="14" height="19" rx="2"/><rect x="8" y="5.5" width="8" height="4" rx=".5"/><path d="M8.5 13h.01M12 13h.01M15.5 13h.01M8.5 16.5h.01M12 16.5h.01M15.5 16.5h.01M8.5 20h.01M12 20h.01" stroke-width="2.6"/></svg></a>
    <button type="button" class="gear" id="gear" aria-controls="options" aria-expanded="{{ $openOptions ? 'true' : 'false' }}" title="Choose the year and locations"><svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 6h9M17 6h3M4 12h3M11 12h9M4 18h11M19 18h1"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/></svg> Customize</button>
@endsection

@section('content')
<div class="desk">
@if ($years->isEmpty())
    <div class="alert err">No offering schedule has been entered yet. An administrator needs to add one.</div>
@else
<form method="get" action="{{ route('home') }}" id="options" class="noprint" @if (! $openOptions) hidden @endif>
    <div class="card section">
        <div class="step"><span class="n">1</span><h2>Year</h2></div>
        <div class="years">
            @foreach ($years as $y)
                <label class="chip year"><input type="radio" name="year" value="{{ $y }}" @checked($yearChosen && $selectedYear === $y)><span>{{ $y }}</span></label>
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
        <button class="btn big gold" type="submit" formaction="{{ route('schedule.pdf') }}" formtarget="_blank">View/Print PDF</button>
    </div>

    <p class="muted api-links">
        Developers: this schedule is also available as JSON (<a href="{{ route('api.docs') }}">API docs</a>) —
        <a href="{{ url('/api/years') }}">/api/years</a>
        @if ($apiExampleZip)
            · <a href="{{ url('/api/schedule') }}?year={{ $selectedYear }}&amp;zip={{ $apiExampleZip }}">/api/schedule?year={{ $selectedYear }}&amp;zip={{ $apiExampleZip }}</a>
        @endif
        <br>Or calculate sunset yourself, with no server calls:
        <a href="{{ route('calculator') }}">in-browser calculator</a> ·
        <a href="{{ route('reference.js') }}">JavaScript</a> ·
        <a href="{{ route('reference.vba') }}">Excel VBA</a> ·
        <a href="https://github.com/fiforms/sunrise-sunset/blob/main/app/Services/SolarCalculator.php" target="_blank" rel="noopener">PHP</a>
    </p>
</form>
@endif

@if ($schedule)
    <div class="toolbar noprint">
        <a class="btn big gold" href="{{ route('schedule.pdf', $query) }}" target="_blank" rel="noopener">View/Print PDF</a>
    </div>
    @foreach ($schedule['pages'] as $page)
        <div class="card sched-page scroll">
            <table class="sched-head"><tr>
                <td class="logo">@if (\App\Support\Branding::logo())<img src="{{ route('branding.logo') }}" alt="">@endif</td>
                <td class="titles"><div class="org">{{ $schedule['org'] }}</div><div class="sub">{{ $schedule['title'] }}</div></td>
                <td class="logo"></td>
            </tr></table>
            @include('schedule._body', ['page' => $page])
        </div>
    @endforeach
    @if (empty($schedule['pages']))<div class="alert err">There are no offerings entered for {{ $schedule['year'] }}.</div>@endif
    <p class="muted noprint">Times are Friday sunset in each location's local time zone, rounded to the nearest minute. Use “Customize” at the top right to change the year or locations.</p>
@endif
</div>{{-- /.desk --}}

@if ($mobile)
<div class="mob" id="mob">
    <form method="get" action="{{ route('home') }}" id="m-options" class="card" @if (! $openOptions) hidden @endif>
        <h2 style="margin:0 0 .5rem">Choose year and locations</h2>
        <label for="m-year">Year</label>
        <select id="m-year" name="year" aria-label="Year">
            @unless ($yearChosen)<option value="" selected disabled>Choose a year…</option>@endunless
            @foreach ($years as $y)<option value="{{ $y }}" @selected($yearChosen && $y === $selectedYear)>{{ $y }}</option>@endforeach
        </select>
        <p class="muted" style="margin:.8rem 0 0">Pick a city from the Location list below, or show times for any ZIP code:</p>
        @if ($zipsLoaded)
            <input type="text" name="zip[]" placeholder="ZIP code" inputmode="numeric" maxlength="10" aria-label="ZIP code" style="margin-top:.4rem">
            <input type="text" name="label[]" placeholder="Name (optional, filled in from the ZIP)" maxlength="60" aria-label="Name" style="margin-top:.4rem">
        @endif
        <p style="margin:.9rem 0 .4rem"><button class="btn big" type="submit" style="width:100%">Show schedule</button></p>
        <p class="muted api-links" style="margin:.6rem 0 0">
            Developers: this schedule is also available as JSON (<a href="{{ route('api.docs') }}">API docs</a>) —
            <a href="{{ url('/api/years') }}">/api/years</a>
            @if ($apiExampleZip)
                · <a href="{{ url('/api/schedule') }}?year={{ $selectedYear }}&amp;zip={{ $apiExampleZip }}">/api/schedule?year={{ $selectedYear }}&amp;zip={{ $apiExampleZip }}</a>
            @endif
            <br>Or calculate sunset yourself:
            <a href="{{ route('calculator') }}">calculator</a> ·
            <a href="{{ route('reference.js') }}">JS</a> ·
            <a href="{{ route('reference.vba') }}">VBA</a> ·
            <a href="https://github.com/fiforms/sunrise-sunset/blob/main/app/Services/SolarCalculator.php" target="_blank" rel="noopener">PHP</a>
        </p>
    </form>

    <div class="m-bar">
        <label for="m-city">Location</label>
        <select id="m-city" aria-label="Location">
            @php($pdfs = [])
            @foreach ($mobile['locations'] as $i => $loc)
                @php($pdfs[$i] = $pdf = $loc['id'] !== null
                    ? route('print', ['year' => $selectedYear, 'cities' => $loc['id']])
                    : route('print', ['year' => $selectedYear, 'zip' => \App\Support\ShareQuery::zipParam([$loc])]))
                <option value="{{ $i }}" data-key="{{ $loc['id'] !== null ? 'c'.$loc['id'] : 'z'.$loc['zip'] }}" data-pdf="{{ $pdf }}" @selected($i === $mobileDefault)>{{ $loc['name'] }}</option>
            @endforeach
        </select>
    </div>

    <div class="m-head">
        <div class="org">{{ \App\Models\Setting::get('org_name') }}</div>
        <div class="sub">{{ str_replace('{year}', $selectedYear, \App\Models\Setting::get('schedule_title')) }}</div>
    </div>

    <p class="m-top-pdf"><a class="btn big gold m-pdf" href="{{ $pdfs[$mobileDefault] ?? '#' }}">View/Print PDF</a></p>

    <div class="m-list sel-{{ $mobileDefault }}" id="m-list">
        @foreach ($mobile['months'] as $month)
            <h2 class="m-month">{{ $month['name'] }}</h2>
            @foreach ($month['rows'] as $row)
                <div class="m-row">
                    <span class="d">{{ $row['day'] }}</span>
                    <span class="n">{{ $row['name'] }}</span>
                    <span class="tm">@foreach ($row['times'] as $i => $t)<span class="t t{{ $i }}">{{ $t }}</span>@endforeach</span>
                </div>
            @endforeach
        @endforeach
        @if (empty($mobile['months']))<p class="muted">There are no offerings entered for {{ $selectedYear }}.</p>@endif
    </div>

    <p class="muted" style="margin-top:1rem">Times are Friday sunset (the day before the Sabbath date shown), in the location's local time zone.</p>

    <div class="m-actions">
        <a class="btn big gold m-pdf" href="{{ $pdfs[$mobileDefault] ?? '#' }}">View/Print PDF</a>
    </div>

</div>
@endif
<div id="toast" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
<script>
// Phone layout: switch location client-side (and remember it on this device).
(() => {
    const sel = document.getElementById('m-city');
    if (!sel) return;
    const list = document.getElementById('m-list'), pdfs = document.querySelectorAll('.m-pdf');
    const apply = () => {
        const o = sel.options[sel.selectedIndex];
        list.className = 'm-list sel-' + o.value;
        if (o.dataset.pdf) pdfs.forEach(a => a.href = o.dataset.pdf);
    };
    try {
        const saved = localStorage.getItem('sunset.loc');
        const hasZip = new URLSearchParams(location.search).getAll('zip[]').some(v => v.trim() !== '');
        if (saved && !hasZip) {
            const i = [...sel.options].findIndex(o => o.dataset.key === saved);
            if (i >= 0) sel.selectedIndex = i;
        }
    } catch (e) {}
    sel.addEventListener('change', () => {
        apply();
        try { localStorage.setItem('sunset.loc', sel.options[sel.selectedIndex].dataset.key); } catch (e) {}
    });
    apply();
    document.getElementById('m-year')?.addEventListener('change', e => {
        const u = new URL(location.href); u.searchParams.set('year', e.target.value); location.href = u;
    });
})();

// Build short share links (?year=2027&cities=1-4,7&zip=28146:Salisbury) instead of the long form-style query.
const compressIds = ids => {
    ids = [...new Set(ids)].sort((a, b) => a - b);
    const out = [];
    for (let i = 0; i < ids.length; ) {
        let j = i;
        while (j + 1 < ids.length && ids[j + 1] === ids[j] + 1) j++;
        out.push(j - i >= 2 ? ids[i] + '-' + ids[j] : ids.slice(i, j + 1).join(','));
        i = j + 1;
    }
    return out.join(',');
};
const shortQuery = form => {
    const parts = [];
    const year = form.querySelector('[name=year]:checked, select[name=year]')?.value;
    if (year) parts.push('year=' + encodeURIComponent(year));
    const cities = compressIds([...form.querySelectorAll('input[name="cities[]"]:checked')].map(i => +i.value));
    if (cities) parts.push('cities=' + cities);
    const labels = [...form.querySelectorAll('input[name="label[]"]')];
    const zips = [...form.querySelectorAll('input[name="zip[]"]')].map((z, i) => {
        const zip = z.value.replace(/\D/g, '').slice(0, 5);
        const label = (labels[i]?.value || '').replace(/[,:]/g, ' ').trim();
        return zip ? zip + (label ? ':' + encodeURIComponent(label).replace(/%20/g, '+') : '') : '';
    }).filter(Boolean);
    if (zips.length) parts.push('zip=' + zips.join(','));
    return parts.join('&');
};
['options', 'm-options'].forEach(id => document.getElementById(id)?.addEventListener('submit', e => {
    e.preventDefault();
    const form = e.currentTarget, btn = e.submitter;
    const base = (btn && btn.getAttribute('formaction')) || form.getAttribute('action');
    const q = shortQuery(form);
    const url = base + (q ? '?' + q : '');
    if (btn && btn.getAttribute('formtarget') === '_blank') window.open(url, '_blank');
    else location.href = url;
}));

// Fill in the heading from the ZIP code, unless the person typed their own.
const zipUrl = @json(url('/zip'));
document.addEventListener('input', async e => {
    const z = e.target;
    if (!z.matches || !z.matches('input[name="zip[]"]')) return;
    const label = z.parentElement.querySelector('input[name="label[]"]') || [...z.closest('form').querySelectorAll('input[name="label[]"]')][[...z.closest('form').querySelectorAll('input[name="zip[]"]')].indexOf(z)];
    if (!label) return;
    const zip = z.value.replace(/\D/g, '').slice(0, 5);
    if (zip.length < 5) { if (label.dataset.auto === '1') { label.value = ''; label.dataset.auto = ''; } return; }
    if (label.value !== '' && label.dataset.auto !== '1') return;
    try {
        const r = await fetch(zipUrl + '/' + zip, {headers: {Accept: 'application/json'}});
        if (!r.ok) throw 0;
        const d = await r.json();
        if (z.value.replace(/\D/g, '').slice(0, 5) !== zip) return;
        if (label.value === '' || label.dataset.auto === '1') { label.value = d.city; label.dataset.auto = '1'; }
    } catch (err) { if (label.dataset.auto === '1') { label.value = ''; label.dataset.auto = ''; } }
});
document.addEventListener('input', e => { if (e.target.matches?.('input[name="label[]"]') && e.isTrusted) e.target.dataset.auto = ''; });

const toast = document.getElementById('toast');
document.getElementById('share')?.addEventListener('click', async () => {
    const url = location.href;
    let ok = false;
    try { await navigator.clipboard.writeText(url); ok = true; } catch (e) {
        const t = document.createElement('textarea'); t.value = url; document.body.appendChild(t); t.select();
        try { ok = document.execCommand('copy'); } catch (e2) {} t.remove();
    }
    toast.textContent = ok ? 'Link copied to clipboard' : 'Could not copy — copy the address from your browser bar';
    toast.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(() => toast.classList.remove('show'), 2500);
});

const gear = document.getElementById('gear');
gear?.addEventListener('click', () => {
    const narrow = window.matchMedia('(max-width: 1099px)').matches;
    const panel = document.getElementById(narrow ? 'm-options' : 'options');
    const show = panel.hidden;
    panel.hidden = !show;
    gear.setAttribute('aria-expanded', show);
    if (show) panel.scrollIntoView({behavior: 'smooth', block: 'start'});
});
const zips = document.getElementById('zips');
document.getElementById('add-zip')?.addEventListener('click', () => {
    const row = zips.querySelector('.zip-row').cloneNode(true);
    row.querySelectorAll('input').forEach(i => { i.value = ''; delete i.dataset.auto; });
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
