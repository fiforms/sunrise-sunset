@extends('layouts.app')
@section('title', 'JSON API')

@push('head')
<style>
    .doc { max-width: 760px; margin: 0 auto; }
    .doc h2 { margin: 1.6rem 0 .4rem; font-size: 1.1rem; }
    .doc pre { background: #f3f6fa; border: 1px solid #dde3ea; border-radius: 6px; padding: .7rem .9rem; overflow-x: auto; font-size: .85rem; }
    .doc table { border-collapse: collapse; width: 100%; font-size: .9rem; }
    .doc th, .doc td { border-bottom: 1px solid #dde3ea; padding: .35rem .5rem; text-align: left; vertical-align: top; }
</style>
@endpush

@section('content')
<div class="doc">
<div class="card">
    <h1>JSON API</h1>
    <p class="muted">
        Read-only, no authentication, CORS enabled (<code>Access-Control-Allow-Origin: *</code>), limited to
        60 requests per minute per IP. To calculate times yourself instead, see the
        <a href="{{ route('calculator') }}">calculator</a> and the
        <a href="{{ route('reference.js') }}">JavaScript</a>,
        <a href="{{ route('reference.vba') }}">VBA</a> and
        <a href="https://github.com/fiforms/sunrise-sunset/blob/main/app/Services/SolarCalculator.php" target="_blank" rel="noopener">PHP</a> reference code.
    </p>

    <h2>GET /api/years</h2>
    <p>Years that have an offering schedule.</p>
    <pre><a href="{{ url('/api/years') }}">{{ url('/api/years') }}</a>
{"years": [2027]}</pre>

    <h2>GET /api/zip/{zip}</h2>
    <p>Town, coordinates and time zone for a US ZIP code (404 if unknown).</p>
    <pre>{{ url('/api/zip/28202') }}
{"zip": "28202", "city": "Charlotte", "state": "NC", "latitude": 35.229, "longitude": -80.8419, "timezone": "America/New_York"}</pre>

    <h2>GET /api/schedule</h2>
    <p>Sunset times for the Friday before each offering Sabbath of a year, at one or more locations.</p>
    <table>
        <tr><th>Parameter</th><th>Description</th></tr>
        <tr><td><code>year</code></td><td>Optional. Defaults to the latest year with a schedule.</td></tr>
        <tr><td><code>zip</code></td><td>One or more ZIP codes, comma-separated or repeated (<code>zip[]=</code>).</td></tr>
        <tr><td><code>lat</code>, <code>lon</code>, <code>tz</code></td>
            <td>A custom location: latitude and longitude in decimal degrees (south and west are negative) and an
                IANA time zone name such as <code>America/New_York</code>. For several, repeat or comma-separate all
                three in the same order. Can be combined with <code>zip</code>.</td></tr>
        <tr><td><code>name</code></td>
            <td>Optional label for a custom location, returned as <code>name</code> in the response. Plain text only
                (HTML is stripped, whitespace collapsed, 60 characters max). With several locations give one per pair, in
                order, as <code>name[]=</code> (leave one empty to skip it); names are not comma-separated.</td></tr>
    </table>
    <p>At least one ZIP or coordinate location is required, at most 20 in total.</p>
<pre>/api/schedule?year=2027&amp;zip=28202,28801
/api/schedule?year=2027&amp;lat=35.229&amp;lon=-80.8419&amp;tz=America/New_York&amp;name=Home
/api/schedule?lat[]=35.229&amp;lon[]=-80.8419&amp;tz[]=America/New_York&amp;lat[]=47.6&amp;lon[]=-122.3&amp;tz[]=America/Los_Angeles&amp;name[]=Camp&amp;name[]=Office</pre>

    <p>Example response (abridged):</p>
<pre>{
  "year": 2027,
  "locations": [
    {"key": "35.229,-80.8419", "name": "Home", "zip": null, "city": null, "state": null,
     "latitude": 35.229, "longitude": -80.8419, "timezone": "America/New_York"}
  ],
  "offerings": [
    {
      "sabbath_date": "2027-01-02",
      "sunset_date": "2027-01-01",
      "name": "Local Church Budget",
      "sunsets": {
        "35.229,-80.8419": {"time": "5:22", "time24": "17:22", "iso": "2027-01-01T17:22:00-05:00"}
      }
    }
  ]
}</pre>
    <ul>
        <li>Each location has a <code>key</code> (and <code>name</code>, <code>null</code> unless you supplied one): its ZIP code, or <code>"lat,lon"</code> for custom coordinates. It is the key in every offering's <code>sunsets</code> object.</li>
        <li><code>sunset_date</code> is the Friday before <code>sabbath_date</code>. Times are local to the location (daylight saving included), rounded to the nearest minute.</li>
        <li>A sunset of <code>null</code> means the sun does not set that day.</li>
        <li>Invalid input returns HTTP 422 with <code>{"message": ..., "errors": {...}}</code>.</li>
    </ul>
</div>
</div>
@endsection
