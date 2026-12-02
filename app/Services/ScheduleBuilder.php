<?php

namespace App\Services;

use App\Models\City;
use App\Models\Offering;
use App\Models\Setting;
use App\Models\ZipCode;
use DateTimeImmutable;
use Illuminate\Support\Collection;

class ScheduleBuilder
{
    /** Most location columns that fit on one landscape page. */
    public const COLUMNS_PER_PAGE = 9;

    public function __construct(private SolarCalculator $solar) {}

    /** Years that have at least one offering entered. @return Collection<int,int> */
    public function availableYears(): Collection
    {
        return Offering::query()->orderBy('sabbath_date')->pluck('sabbath_date')
            ->map(fn ($d) => (int) $d->format('Y'))->unique()->values();
    }

    /**
     * @param  Collection<int,City>  $cities  default cities, already ordered
     * @param  array<int,array{zip:string,label:?string}>  $custom
     * @return array{title:string,org:string,year:int,locations:array,pages:array}
     */
    public function build(int $year, Collection $cities, array $custom = []): array
    {
        $locations = [];
        foreach ($cities as $city) {
            $locations[] = [
                'line1' => $city->name,
                'line2' => $city->state,
                'lat' => (float) $city->latitude,
                'lon' => (float) $city->longitude,
                'tz' => $city->timezone,
            ];
        }
        foreach ($custom as $c) {
            $zip = ZipCode::query()->find($c['zip']);
            $label = trim((string) ($c['label'] ?? ''));
            $locations[] = [
                'line1' => $label !== '' ? $label : $zip->city,
                'line2' => $label !== '' ? '' : $zip->state,
                'lat' => (float) $zip->latitude,
                'lon' => (float) $zip->longitude,
                'tz' => $zip->timezone,
            ];
        }

        $offerings = Offering::query()
            ->whereBetween('sabbath_date', ["$year-01-01", "$year-12-31"])
            ->orderBy('sabbath_date')->get();

        // Sunset is calculated for the Friday before each Sabbath.
        $rows = $offerings->map(function (Offering $o) use ($locations) {
            $sabbath = DateTimeImmutable::createFromInterface($o->sabbath_date);
            $friday = $sabbath->modify('-1 day');

            return [
                'month' => (int) $sabbath->format('n'),
                'monthName' => strtoupper($sabbath->format('F')),
                'day' => (int) $sabbath->format('j'),
                'name' => $o->name,
                'times' => array_map(
                    fn ($l) => $this->solar->sunsetClock($friday, $l['lat'], $l['lon'], $l['tz']) ?? '—',
                    $locations
                ),
            ];
        })->all();

        $pages = [];
        foreach (array_chunk(array_keys($locations), self::COLUMNS_PER_PAGE) as $columnIdx) {
            foreach ([[1, 6], [7, 12]] as [$from, $to]) {
                $half = array_values(array_filter($rows, fn ($r) => $r['month'] >= $from && $r['month'] <= $to));
                if (! $half) {
                    continue;
                }
                $months = [];
                foreach ($half as $r) {
                    $months[$r['month']]['name'] = $r['monthName'];
                    $months[$r['month']]['rows'][] = [
                        'day' => $r['day'],
                        'name' => $r['name'],
                        'times' => array_map(fn ($i) => $r['times'][$i], $columnIdx),
                    ];
                }
                $pages[] = [
                    'columns' => array_map(fn ($i) => $locations[$i], $columnIdx),
                    'months' => array_values($months),
                ];
            }
        }

        return [
            'org' => Setting::get('org_name'),
            'title' => str_replace('{year}', (string) $year, Setting::get('schedule_title')),
            'year' => $year,
            'locations' => $locations,
            'pages' => $pages,
        ];
    }
}
