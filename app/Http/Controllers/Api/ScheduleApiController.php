<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ZipCode;
use App\Services\ScheduleBuilder;
use App\Services\TimezoneLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ScheduleApiController extends Controller
{
    public function __construct(private ScheduleBuilder $builder, private TimezoneLookup $timezones) {}

    /** GET /api/years — years that have an offering schedule. */
    public function years(): JsonResponse
    {
        return response()->json(['years' => $this->builder->availableYears()->all()]);
    }

    /** GET /api/zip/28202 — town name, coordinates and time zone for a ZIP code. */
    public function zip(string $zip): JsonResponse
    {
        $row = ZipCode::query()->find(substr(preg_replace('/\D/', '', $zip), 0, 5));
        if (! $row) {
            return response()->json(['message' => 'ZIP code not found.'], 404);
        }

        return response()->json(['zip' => $row->zip] + $row->only(['city', 'state', 'latitude', 'longitude', 'timezone']));
    }

    /**
     * GET /api/schedule?year=2027&zip=28202,28801
     * GET /api/schedule?year=2027&lat=35.229&lon=-80.8419[&tz=America/New_York]
     * zip may be repeated (zip[]=...) or comma-separated; lat/lon/tz may be repeated in matching order
     * (lat[]=..&lon[]=..&tz[]=..) or comma-separated. tz is optional (looked up from the coordinates). ZIP and coordinate locations can be mixed (max 20 total).
     */
    public function schedule(Request $request): JsonResponse
    {
        $years = $this->builder->availableYears();

        $list = fn (string $key) => Collection::make((array) $request->query($key, []))
            ->filter(fn ($v) => is_scalar($v))
            ->flatMap(fn ($v) => preg_split('/[\s,]+/', (string) $v, -1, PREG_SPLIT_NO_EMPTY))
            ->values();

        $zips = $list('zip')->map(fn ($z) => substr(preg_replace('/\D/', '', $z), 0, 5))->unique()->values();
        $lats = $list('lat')->all();
        $lons = $list('lon')->all();
        $tzs = $list('tz')->all();

        // Names are free text (may contain commas/spaces), so they are never split: one per coordinate pair, in order.
        $names = Collection::make((array) $request->query('name', []))
            ->map(fn ($n) => is_scalar($n) ? $this->cleanName((string) $n) : null)->values()->all();

        $coordCount = max(count($lats), count($lons), count($tzs));
        if (count($lats) !== $coordCount || count($lons) !== $coordCount || ($tzs && count($tzs) !== $coordCount)) {
            throw ValidationException::withMessages(['lat' => 'Give lat and lon together, the same number of times (tz is optional, but if given must match too).']);
        }

        if ($names && count($names) !== $coordCount) {
            throw ValidationException::withMessages(['name' => 'Give one name per lat/lon pair (leave a name empty to skip it), using name[]= for several.']);
        }

        $validator = Validator::make([
            'year' => $request->query('year', $years->last()),
            'zip' => $zips->all(),
            'lat' => $lats,
            'lon' => $lons,
            'tz' => $tzs,
        ], [
            'year' => ['required', 'integer', 'in:'.implode(',', $years->all() ?: [0])],
            'zip' => ['array'],
            'zip.*' => ['digits:5', 'exists:zip_codes,zip'],
            'lat' => ['array'],
            'lat.*' => ['numeric', 'between:-90,90'],
            'lon' => ['array'],
            'lon.*' => ['numeric', 'between:-180,180'],
            'tz' => ['array'],
            'tz.*' => ['timezone:all'],
        ], [
            'year.in' => 'No offering schedule exists for that year. See /api/years.',
            'zip.*.digits' => 'ZIP codes must be 5 digits.',
            'zip.*.exists' => 'ZIP code :input was not found.',
            'lat.*.between' => 'Latitude must be between -90 and 90.',
            'lon.*.between' => 'Longitude must be between -180 and 180.',
            'tz.*.timezone' => 'Time zone :input is not a valid IANA name, e.g. America/New_York.',
        ]);

        $data = $validator->validate();

        if (count($data['zip']) + $coordCount < 1) {
            throw ValidationException::withMessages(['zip' => 'Provide a ZIP code (?zip=28202) or coordinates (?lat=35.2&lon=-80.8).']);
        }
        if (count($data['zip']) + $coordCount > 20) {
            throw ValidationException::withMessages(['zip' => 'At most 20 locations per request.']);
        }

        $custom = array_map(fn ($z) => ['zip' => $z, 'label' => null], $data['zip']);
        foreach ($data['lat'] as $i => $lat) {
            $tz = $data['tz'][$i] ?? $this->timezones->find((float) $lat, (float) $data['lon'][$i]);
            if ($tz === null) {
                throw ValidationException::withMessages(["lat.$i" => "Could not determine a time zone for $lat,{$data['lon'][$i]}. Pass tz=Area/City."]);
            }
            $custom[] = ['lat' => (float) $lat, 'lon' => (float) $data['lon'][$i], 'tz' => $tz, 'label' => $names[$i] ?? null];
        }

        $locations = $this->builder->locations(Collection::make(), $custom);
        foreach ($locations as &$l) {
            // Key used in each offering's "sunsets" object: the ZIP, or "lat,lon" for coordinates.
            $l['key'] = $l['zip'] ?? $l['lat'].','.$l['lon'];
        }
        unset($l);
        $rows = $this->builder->rows((int) $data['year'], $locations, true);

        return response()->json([
            'year' => (int) $data['year'],
            'note' => 'sunsets is the Friday sunset (sunset_date), saturday_sunsets the sunset at the end of the Sabbath (sabbath_date). Times are local to each location: time and time24 are rounded to the nearest minute, iso to the nearest second.',
            'locations' => array_map(fn ($l) => [
                'key' => $l['key'],
                'name' => $l['zip'] === null && $l['label'] !== '' ? $l['label'] : null,
                'zip' => $l['zip'],
                'city' => $l['city'],
                'state' => $l['state'],
                'latitude' => $l['lat'],
                'longitude' => $l['lon'],
                'timezone' => $l['tz'],
            ], $locations),
            'offerings' => array_map(function ($row) use ($locations) {
                $format = function (string $minutes, string $seconds) use ($row, $locations) {
                    $out = [];
                    foreach ($locations as $i => $l) {
                        $t = $row[$minutes][$i];
                        $out[$l['key']] = $t === null ? null : [
                            'time' => $t->format('g:i'),
                            'time24' => $t->format('H:i'),
                            'iso' => $row[$seconds][$i]->format('c'),
                        ];
                    }

                    return $out;
                };

                return [
                    'sabbath_date' => $row['sabbath']->format('Y-m-d'),
                    'sunset_date' => $row['friday']->format('Y-m-d'),
                    'name' => $row['name'],
                    'sunsets' => $format('sunsets', 'sunsets_sec'),
                    'saturday_sunsets' => $format('saturday_sunsets', 'saturday_sunsets_sec'),
                ];
            }, $rows),
        ]);
    }

    /** Plain text only: no tags or control characters, single spaces, at most 60 characters. */
    private function cleanName(string $name): string
    {
        $name = strip_tags($name);
        $name = preg_replace('/[\p{C}<>]+/u', ' ', $name) ?? '';
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        return mb_substr($name, 0, 60);
    }
}
