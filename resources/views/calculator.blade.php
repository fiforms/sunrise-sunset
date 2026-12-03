@extends('layouts.app')
@section('title', 'Sunrise/Sunset Calculator')

@push('head')
<style>
    .calc { max-width: 640px; margin: 0 auto; }
    .calc .btn { margin-top: 1rem; }
    .calc .out { margin-top: 1.25rem; }
    .calc .out dt { font-weight: 600; margin-top: .6rem; }
    .calc .out dd { margin: 0; }
    .calc .out .big { font-size: 16pt; font-weight: 600; }
    .calc .out .exact { font-size: .8rem; color: #7b8794; margin-left: .6rem; font-weight: 400; }
    .cal { border: 1px solid #dde3ea; border-radius: 8px; padding: .6rem; max-width: 320px; background: #fff; }
    .cal-nav { display: flex; align-items: center; justify-content: space-between; gap: .3rem; margin-bottom: .5rem; }
    .cal-nav strong { flex: 1; text-align: center; }
    .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center; }
    .cal-grid .dow { font-size: .75rem; color: #5f6c7b; padding: .2rem 0; }
    .cal-grid button { font: inherit; border: 1px solid transparent; background: none; border-radius: 5px; padding: .4rem 0; cursor: pointer; color: inherit; }
    .cal-grid button:hover { background: #e8eef6; }
    .cal-grid button.today { border-color: #2f4f7f; }
    .cal-grid button.sel { background: #2f4f7f; color: #fff; }
    .calc .links { margin-top: 1.25rem; }
</style>
@endpush

@section('content')
<div class="calc">
    <div class="card">
        <h1>Sunrise / Sunset Calculator</h1>
        <p class="muted">
            The calculation runs entirely in your browser using the same formulas as this site, so only the optional ZIP
            lookup contacts our server. For coordinates you type in, your browser works out the time zone itself, anywhere
            in the world, from a 2.5&nbsp;MB border file it downloads once
            (<a href="{{ route('reference.tzjs') }}">lookup code</a> ·
            <a href="{{ route('reference.tzdata') }}">data</a>, <a href="{{ route('reference.tzreadme') }}">derived from</a>
            timezone-boundary-builder, &copy; OpenStreetMap contributors,
            <a href="https://opendatacommons.org/licenses/odbl/1-0/" target="_blank" rel="noopener">ODbL</a>).
            Feel free to use the code in your own project:
            <a href="{{ url('/reference/sunrise_sunset.js') }}">JavaScript</a> ·
            <a href="{{ url('/reference/sunrise_sunset.vba') }}">Excel VBA</a> ·
            <a href="https://github.com/fiforms/sunrise-sunset/blob/main/app/Services/SolarCalculator.php" target="_blank" rel="noopener">PHP</a> ·
            <a href="{{ route('api.docs') }}">JSON API</a> ·
            <a href="https://github.com/fiforms/sunrise-sunset" target="_blank" rel="noopener">GitHub</a>
            (MIT license).
        </p>

        <label for="zipInput">ZIP code (optional, US)</label>
        <div class="row">
            <input type="text" id="zipInput" inputmode="numeric" maxlength="10" placeholder="28202" autocomplete="postal-code">
            <button class="btn secondary shrink" id="zipBtn" type="button" style="margin-top:0">Look up</button>
        </div>
        <p class="muted" id="zipNote" style="margin:.35rem 0 0"></p>

        <label id="calLabel">Date</label>
        <input type="hidden" id="dateInput">
        <div class="cal" role="group" aria-labelledby="calLabel">
            <div class="cal-nav">
                <button type="button" class="btn secondary small" id="calPrevYear" aria-label="Previous year">&laquo;</button>
                <button type="button" class="btn secondary small" id="calPrev" aria-label="Previous month">&lsaquo;</button>
                <strong id="calTitle" aria-live="polite"></strong>
                <button type="button" class="btn secondary small" id="calNext" aria-label="Next month">&rsaquo;</button>
                <button type="button" class="btn secondary small" id="calNextYear" aria-label="Next year">&raquo;</button>
            </div>
            <div class="cal-grid" id="calGrid"></div>
            <button type="button" class="btn secondary small" id="calToday" style="margin-top:.5rem">Today</button>
        </div>

        <div class="row">
            <div>
                <label for="latInput">Latitude (degrees, north positive)</label>
                <input type="number" id="latInput" step="0.000001" placeholder="35.7796">
            </div>
            <div>
                <label for="lonInput">Longitude (degrees, east positive)</label>
                <input type="number" id="lonInput" step="0.000001" placeholder="-78.6382">
            </div>
        </div>

        <div class="out">
        <h2 id="dateHeading" style="margin-top:1.25rem"></h2>
        <dl>
            <dt>Sunrise</dt><dd id="sunriseOut">—</dd>
            <dt>Sunset</dt><dd id="sunsetOut">—</dd>
        </dl>
        </div>
        <p class="muted" id="tzNote" style="margin:.5rem 0 0"></p>
    </div>

    <p class="muted links"><a href="{{ route('home') }}">&larr; Back to the schedule</a></p>
</div>
@endsection

@push('scripts')
<script src="{{ url('/reference/sunrise_sunset.js') }}"></script>
<script src="{{ route('reference.tzjs') }}"></script>
<script>
// ---- Always-open calendar ----
const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const pad = n => String(n).padStart(2, '0');
const now = new Date();
const todayStr = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
let viewY = now.getFullYear(), viewM = now.getMonth();   // month being shown (0-based)

function selectDate(str) {
    document.getElementById('dateInput').value = str;
    renderCal();
    calculate();
}

function renderCal() {
    const sel = document.getElementById('dateInput').value;
    document.getElementById('calTitle').textContent = MONTHS[viewM] + ' ' + viewY;
    const grid = document.getElementById('calGrid');
    grid.textContent = '';
    ['Su','Mo','Tu','We','Th','Fr','Sa'].forEach(d => {
        const e = document.createElement('div'); e.className = 'dow'; e.textContent = d; grid.appendChild(e);
    });
    const first = new Date(viewY, viewM, 1).getDay();
    const days = new Date(viewY, viewM + 1, 0).getDate();
    for (let i = 0; i < first; i++) grid.appendChild(document.createElement('div'));
    for (let d = 1; d <= days; d++) {
        const str = viewY + '-' + pad(viewM + 1) + '-' + pad(d);
        const b = document.createElement('button');
        b.type = 'button'; b.textContent = d;
        if (str === todayStr) b.classList.add('today');
        if (str === sel) { b.classList.add('sel'); b.setAttribute('aria-pressed', 'true'); }
        b.addEventListener('click', () => selectDate(str));
        grid.appendChild(b);
    }
}

function moveView(months) {
    const d = new Date(viewY, viewM + months, 1);
    viewY = d.getFullYear(); viewM = d.getMonth();
    renderCal();
}
document.getElementById('calPrev').addEventListener('click', () => moveView(-1));
document.getElementById('calNext').addEventListener('click', () => moveView(1));
document.getElementById('calPrevYear').addEventListener('click', () => moveView(-12));
document.getElementById('calNextYear').addEventListener('click', () => moveView(12));
document.getElementById('calToday').addEventListener('click', () => {
    viewY = now.getFullYear(); viewM = now.getMonth(); selectDate(todayStr);
});
document.getElementById('dateInput').value = todayStr;
renderCal();
const browserTz = Intl.DateTimeFormat().resolvedOptions().timeZone;
let placeTz = null;   // time zone from a ZIP or coordinate lookup; null = use the browser's
let tzSource = null;  // 'zip' or 'coords'

function updateTzNote() {
    document.getElementById('tzNote').textContent =
        'Times are shown in ' + (placeTz ? (tzSource === 'zip' ? 'the ZIP code’s' : 'the coordinates’') + ' time zone (' + placeTz + ')'
                                         : 'your browser’s time zone (' + browserTz + ')') + '.';
}
updateTzNote();

// Typing coordinates by hand drops the ZIP's time zone and place name, then looks the zone up in the browser.
let tzData = null, tzTimer = null;
async function resolveCoordTz() {
    const lat = parseFloat(document.getElementById('latInput').value);
    const lon = parseFloat(document.getElementById('lonInput').value);
    if (isNaN(lat) || isNaN(lon) || Math.abs(lat) > 90 || Math.abs(lon) > 180) return;
    try {
        tzData = tzData || await TimezoneLookup.load(@json(route('reference.tzdata')));
    } catch (e) { return; }   // keep showing the browser's time zone
    // Ignore the result if the inputs changed while the file was loading.
    if (lat !== parseFloat(document.getElementById('latInput').value) ||
        lon !== parseFloat(document.getElementById('lonInput').value)) return;
    placeTz = tzData.find(lat, lon);
    tzSource = 'coords';
    updateTzNote();
    calculate();
}
['latInput', 'lonInput'].forEach(id => document.getElementById(id).addEventListener('input', () => {
    placeTz = null;
    document.getElementById('zipNote').textContent = '';
    updateTzNote();
    clearTimeout(tzTimer);
    tzTimer = setTimeout(resolveCoordTz, 300);
}));

async function lookupZip() {
    const zip = document.getElementById('zipInput').value.replace(/\D/g, '').slice(0, 5);
    const note = document.getElementById('zipNote');
    if (zip.length !== 5) { note.textContent = 'Enter a 5-digit ZIP code.'; return; }
    note.textContent = 'Looking up…';
    try {
        const res = await fetch(@json(url('/api/zip')) + '/' + zip, {headers: {Accept: 'application/json'}});
        if (!res.ok) { note.textContent = res.status === 404 ? 'ZIP code not found.' : 'Lookup failed, try again.'; return; }
        const z = await res.json();
        document.getElementById('latInput').value = z.latitude;
        document.getElementById('lonInput').value = z.longitude;
        placeTz = z.timezone || null;
        tzSource = 'zip';
        note.textContent = z.city + ', ' + z.state + ' (' + z.latitude + ', ' + z.longitude + ')';
        updateTzNote();
        calculate();
    } catch (e) {
        note.textContent = 'Lookup failed, try again.';
    }
}
document.getElementById('zipBtn').addEventListener('click', lookupZip);
document.getElementById('zipInput').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); lookupZip(); } });

function calculate() {
    const dateStr = document.getElementById('dateInput').value;
    const lat = parseFloat(document.getElementById('latInput').value);
    const lon = parseFloat(document.getElementById('lonInput').value);
    const heading = document.getElementById('dateHeading');
    const rise = document.getElementById('sunriseOut');
    const set = document.getElementById('sunsetOut');

    if (!dateStr) { heading.textContent = ''; rise.textContent = set.textContent = '—'; return; }

    // Calendar date as UTC midnight (the calculation uses only the date)
    const date = new Date(dateStr + 'T00:00:00Z');
    heading.textContent = date.toLocaleDateString('en-US',
        {weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', timeZone: 'UTC'});

    if (isNaN(lat) || isNaN(lon)) { rise.textContent = set.textContent = 'Enter a ZIP code or latitude and longitude'; return; }

    // Nearest minute (30 seconds rounds up), as on the schedule, plus the exact time.
    function show(el, t) {
        el.textContent = '';
        if (!t) { el.textContent = '— (no sunrise/sunset on this date)'; return; }
        const tz = placeTz ? {timeZone: placeTz} : {};
        const rounded = new Date(Math.floor(Math.floor(t.getTime() / 1000 + 30) / 60) * 60000);
        const big = document.createElement('span');
        big.className = 'big';
        big.textContent = rounded.toLocaleTimeString([], {hour: 'numeric', minute: '2-digit', ...tz});
        const exact = document.createElement('span');
        exact.className = 'exact';
        exact.textContent = t.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit', second: '2-digit', ...tz});
        el.append(big, exact);
    }

    show(rise, sunrise(date, lat, lon));
    show(set, sunset(date, lat, lon));
}

['latInput', 'lonInput'].forEach(id => document.getElementById(id).addEventListener('input', calculate));
calculate();
</script>
@endpush
