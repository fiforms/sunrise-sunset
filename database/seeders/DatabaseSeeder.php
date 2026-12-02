<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Offering;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Starting set of default locations: name, state, latitude, longitude. All Eastern time. */
    private const CITIES = [
        ['Asheville', 'NC', 35.5951, -82.5515],
        ['Charlotte', 'NC', 35.2271, -80.8431],
        ['Elizabeth City', 'NC', 36.2946, -76.2511],
        ['Greensboro', 'NC', 36.0726, -79.7920],
        ['Raleigh', 'NC', 35.7796, -78.6382],
        ['Wilmington', 'NC', 34.2257, -77.9447],
        ['Charleston', 'SC', 32.7765, -79.9311],
        ['Columbia', 'SC', 34.0007, -81.0348],
        ['Greenville', 'SC', 34.8526, -82.3940],
    ];

    public function run(): void
    {
        foreach (self::CITIES as $i => [$name, $state, $lat, $lon]) {
            City::query()->firstOrCreate(
                ['name' => $name, 'state' => $state],
                ['latitude' => $lat, 'longitude' => $lon, 'timezone' => 'America/New_York', 'sort_order' => $i + 1, 'is_default' => true],
            );
        }

        // The 2027 offering calendar.
        foreach (file(__DIR__.'/data/offerings_2027.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            [$date, $name] = explode(',', $line, 2);
            Offering::query()->firstOrCreate(['sabbath_date' => $date], ['name' => $name]);
        }
    }
}
