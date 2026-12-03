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

    /** With this many locations or fewer, both half-years fit side by side on one page. */
    public const TWO_UP_MAX_COLUMNS = 2;

    public function __construct(private SolarCalculator $solar) {}

    /** Years that have at least one offering entered. @return Collection<int,int> */
    public function availableYears(): Collection
    {
        return Offering::query()->orderBy('sabbath_date')->pluck('sabbath_date')
            ->map(fn ($d) => (int) $d->format('Y'))->unique()->values();
    }

    /**
     * Resolve location columns from default cities plus custom ZIP codes.
     *
     * @param  Collection<int,City>  $cities  default cities, already ordered
     * @param  array<int,array{zip:string,label:?string}|array{lat:float,lon:float,tz:string,label:?string}>  $custom  ZIP codes must exist in zip_codes
     * @return array<int,array{line1:string,line2:string,lat:float,lon:float,tz:string,zip:?string,city:string,state:string}>
     */
    public function locations(Collection $cities, array $custom = []): array
    {
        $locations = [];
        foreach ($cities as $city) {
            $locations[] = [
                'line1' => $city->name,
                'line2' => $city->state,
                'lat' => (float) $city->latitude,
                'lon' => (float) $city->longitude,
                'tz' => $city->timezone,
                'id' => $city->id,
                'zip' => null,
                'label' => '',
                'city' => $city->name,
                'state' => $city->state,
            ];
        }
        foreach ($custom as $c) {
            if (isset($c['lat'])) {
                // Raw coordinates (API): no ZIP row involved.
                $locations[] = [
                    'line1' => trim((string) ($c['label'] ?? '')),
                    'line2' => '',
                    'lat' => (float) $c['lat'],
                    'lon' => (float) $c['lon'],
                    'tz' => $c['tz'],
                    'id' => null,
                    'zip' => null,
                    'label' => trim((string) ($c['label'] ?? '')),
                    'city' => null,
                    'state' => null,
                ];

                continue;
            }
            $zip = ZipCode::query()->find($c['zip']);
            $label = trim((string) ($c['label'] ?? ''));
            $locations[] = [
                'line1' => $label !== '' ? $label : $zip->city,
                'line2' => $label !== '' ? '' : $zip->state,
                'lat' => (float) $zip->latitude,
                'lon' => (float) $zip->longitude,
                'tz' => $zip->timezone,
                'id' => null,
                'zip' => $zip->zip,
                'label' => $label,
                'city' => $zip->city,
                'state' => $zip->state,
            ];
        }

        return $locations;
    }

    /**
     * One entry per offering in $year, with a sunset (local rounded-minute DateTimeImmutable, or null)
     * for each location, calculated for the Friday before the Sabbath.
     *
     * With $detailed, each row also carries sunsets_sec (Friday, nearest second), saturday_sunsets (the Sabbath
     * itself, nearest minute) and saturday_sunsets_sec.
     *
     * @return array<int,array{sabbath:DateTimeImmutable,friday:DateTimeImmutable,name:string,sunsets:array<int,?DateTimeImmutable>}>
     */
    public function rows(int $year, array $locations, bool $detailed = false): array
    {
        return Offering::query()
            ->whereBetween('sabbath_date', ["$year-01-01", "$year-12-31"])
            ->orderBy('sabbath_date')->get()
            ->map(function (Offering $o) use ($locations, $detailed) {
                $sabbath = DateTimeImmutable::createFromInterface($o->sabbath_date);
                $friday = $sabbath->modify('-1 day');

                $each = fn (string $method, $date) => array_map(
                    fn ($l) => $this->solar->$method($date, $l['lat'], $l['lon'], $l['tz']),
                    $locations
                );

                return [
                    'sabbath' => $sabbath,
                    'friday' => $friday,
                    'name' => $o->name,
                    'sunsets' => $each('sunsetLocal', $friday),
                ] + ($detailed ? [
                    'sunsets_sec' => $each('sunsetLocalSeconds', $friday),
                    'saturday_sunsets' => $each('sunsetLocal', $sabbath),
                    'saturday_sunsets_sec' => $each('sunsetLocalSeconds', $sabbath),
                ] : []);
            })->all();
    }

    /**
     * Data for the phone layout: one list of offerings (grouped by month) with a sunset per location,
     * so a single location can be chosen client-side.
     *
     * @return array{locations:array,months:array}
     */
    public function mobile(int $year, Collection $cities, array $custom = []): array
    {
        $locations = $this->locations($cities, $custom);
        $months = [];
        foreach ($this->rows($year, $locations) as $r) {
            $m = (int) $r['sabbath']->format('n');
            $months[$m]['name'] = strtoupper($r['sabbath']->format('F'));
            $months[$m]['rows'][] = [
                'day' => (int) $r['sabbath']->format('j'),
                'name' => $r['name'],
                'times' => array_map(fn ($t) => $t?->format('g:i') ?? '—', $r['sunsets']),
            ];
        }

        return [
            'locations' => array_map(fn ($l) => $l + [
                'name' => $l['zip'] === null
                    ? $l['city'].', '.$l['state']
                    : ($l['label'] !== '' ? $l['label'] : $l['city'].', '.$l['state'].' ('.$l['zip'].')'),
            ], $locations),
            'months' => array_values($months),
        ];
    }

    /**
     * @param  Collection<int,City>  $cities  default cities, already ordered
     * @param  array<int,array{zip:string,label:?string}>  $custom
     * @return array{title:string,org:string,year:int,locations:array,pages:array}
     */
    public function build(int $year, Collection $cities, array $custom = []): array
    {
        $locations = $this->locations($cities, $custom);

        $rows = array_map(fn ($r) => [
            'month' => (int) $r['sabbath']->format('n'),
            'monthName' => strtoupper($r['sabbath']->format('F')),
            'day' => (int) $r['sabbath']->format('j'),
            'name' => $r['name'],
            'times' => array_map(fn ($t) => $t?->format('g:i') ?? '—', $r['sunsets']),
        ], $this->rows($year, $locations));

        $pages = [];
        foreach (array_chunk(array_keys($locations), self::COLUMNS_PER_PAGE) as $columnIdx) {
            $halves = [];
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
                $halves[] = array_values($months);
            }

            $columns = array_map(fn ($i) => $locations[$i], $columnIdx);
            if (count($columnIdx) <= self::TWO_UP_MAX_COLUMNS && count($halves) === 2) {
                // Whole year on one page: January-June on the left, July-December on the right.
                $pages[] = ['columns' => $columns, 'halves' => $halves];
            } else {
                foreach ($halves as $months) {
                    $pages[] = ['columns' => $columns, 'months' => $months];
                }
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
