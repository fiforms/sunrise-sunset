@extends('layouts.app')
@push('head')
<style>
    .hero { background: linear-gradient(135deg, #2f4f7f 0%, #3f6ba3 100%); color: #fff; border-radius: 14px; padding: 2rem 2rem 1.75rem; margin-bottom: 1.25rem; display: flex; gap: 1.5rem; align-items: center; box-shadow: 0 6px 18px rgba(47,79,127,.25); }
    .hero img { height: 84px; width: auto; background: #fff; border-radius: 10px; padding: 6px; flex: 0 0 auto; }
    .hero h1 { color: #fff; font-size: 1.85rem; line-height: 1.2; margin: 0 0 .35rem; }
    .hero p { margin: 0; opacity: .92; font-size: 1.05rem; }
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
    .btn.big { padding: .8rem 1.5rem; font-size: 1.05rem; border-radius: 8px; font-weight: 600; }
    .btn.big.primary { background: #2f4f7f; box-shadow: 0 3px 8px rgba(47,79,127,.3); }
    .btn.big.gold { background: #f2b705; border-color: #f2b705; color: #1f2933; }
    .card.section { padding: 1.4rem 1.5rem; border-radius: 12px; }
    @media (max-width: 600px) { .hero { flex-direction: column; align-items: flex-start; padding: 1.4rem; } .zip-row { grid-template-columns: 1fr 2.2rem; } .zip-row input:nth-child(2) { grid-column: 1 / 2; } }
</style>
@endpush
@section('content')
<section class="hero">
    @if (\App\Support\Branding::logo())<img src="{{ route('branding.logo') }}" alt="">@endif
    <div>
        <h1>Friday Sunset &amp; Sabbath Offering Schedule</h1>
        <p>Pick a year and your locations, then view the schedule or download it as a PDF.</p>
    </div>
</section>

@if ($years->isEmpty())
    <div class="alert err">No offering schedule has been entered yet. An administrator needs to add one.</div>
@else
<form method="get" action="{{ route('schedule') }}" id="schedule-form">
    <div class="card section">
        <div class="step"><span class="n">1</span><h2>Year</h2></div>
        <div class="years">
            @foreach ($years as $y)
                <label class="chip year"><input type="radio" name="year" value="{{ $y }}" @checked((int) old('year', $years->last()) === $y)><span>{{ $y }}</span></label>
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
                <label class="chip"><input type="checkbox" name="cities[]" value="{{ $city->id }}"
                    @checked(old('cities') ? in_array($city->id, (array) old('cities')) : $city->is_default)>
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
            @php($oz = (array) old('zip', ['']))
            @foreach ($oz as $i => $z)
                <div class="zip-row">
                    <input type="text" name="zip[]" value="{{ $z }}" placeholder="ZIP code" inputmode="numeric" maxlength="10" aria-label="ZIP code">
                    <input type="text" name="label[]" value="{{ old('label.'.$i) }}" placeholder="Column heading" maxlength="60" aria-label="Column heading">
                    <button type="button" class="rm" title="Remove" aria-label="Remove this location">&times;</button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn secondary small" id="add-zip">+ Add another ZIP code</button>
    </div>
    @endif

    <div class="actions">
        <button class="btn big primary" type="submit">View schedule</button>
        <button class="btn big gold" type="submit" formaction="{{ route('schedule.pdf') }}">&#8681; Download PDF</button>
    </div>
</form>
@endif
@endsection
@push('scripts')
<script>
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
