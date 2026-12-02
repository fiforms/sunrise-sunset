<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ZipCode;
use App\Services\ScheduleBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

class ScheduleApiController extends Controller
{
    public function __construct(private ScheduleBuilder $builder) {}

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
     * GET /api/schedule?year=2027&zip=28202
     * zip may be repeated (zip[]=28202&zip[]=28801) or comma-separated (zip=28202,28801).
     */
    public function schedule(Request $request): JsonResponse
    {
        $years = $this->builder->availableYears();

        $zips = Collection::make((array) $request->query('zip', []))
            ->flatMap(fn ($z) => preg_split('/[\s,]+/', (string) $z, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($z) => substr(preg_replace('/\D/', '', $z), 0, 5))
            ->unique()->values();

        $validator = Validator::make([
            'year' => $request->query('year', $years->last()),
            'zip' => $zips->all(),
        ], [
            'year' => ['required', 'integer', 'in:'.implode(',', $years->all() ?: [0])],
            'zip' => ['required', 'array', 'min:1', 'max:20'],
            'zip.*' => ['digits:5', 'exists:zip_codes,zip'],
        ], [
            'year.in' => 'No offering schedule exists for that year. See /api/years.',
            'zip.required' => 'Provide at least one ZIP code, e.g. ?zip=28202.',
            'zip.*.digits' => 'ZIP codes must be 5 digits.',
            'zip.*.exists' => 'ZIP code :input was not found.',
        ]);

        $data = $validator->validate();

        $locations = $this->builder->locations(
            Collection::make(),
            array_map(fn ($z) => ['zip' => $z, 'label' => null], $data['zip'])
        );
        $rows = $this->builder->rows((int) $data['year'], $locations);

        return response()->json([
            'year' => (int) $data['year'],
            'note' => 'sunset_date is the Friday before sabbath_date. Times are local to each location, rounded to the nearest minute.',
            'locations' => array_map(fn ($l) => [
                'zip' => $l['zip'],
                'city' => $l['city'],
                'state' => $l['state'],
                'latitude' => $l['lat'],
                'longitude' => $l['lon'],
                'timezone' => $l['tz'],
            ], $locations),
            'offerings' => array_map(function ($row) use ($locations) {
                $sunsets = [];
                foreach ($locations as $i => $l) {
                    $t = $row['sunsets'][$i];
                    $sunsets[$l['zip']] = $t === null ? null : [
                        'time' => $t->format('g:i'),
                        'time24' => $t->format('H:i'),
                        'iso' => $t->format('c'),
                    ];
                }

                return [
                    'sabbath_date' => $row['sabbath']->format('Y-m-d'),
                    'sunset_date' => $row['friday']->format('Y-m-d'),
                    'name' => $row['name'],
                    'sunsets' => $sunsets,
                ];
            }, $rows),
        ]);
    }
}
