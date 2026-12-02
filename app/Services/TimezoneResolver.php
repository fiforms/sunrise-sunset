<?php

namespace App\Services;

/**
 * Best-effort US time zone lookup from state (plus county or longitude for states split
 * across zones). This is an approximation: a handful of border ZIP codes in split states
 * may resolve to the neighbouring zone. Arizona is treated as not observing DST
 * (the Navajo Nation, which does, is not special-cased).
 */
class TimezoneResolver
{
    private const BY_STATE = [
        'America/New_York' => ['CT', 'DE', 'DC', 'GA', 'ME', 'MD', 'MA', 'NH', 'NJ', 'NY', 'NC', 'OH', 'PA', 'RI', 'SC', 'VT', 'VA', 'WV', 'FL', 'IN', 'KY', 'MI', 'TN'],
        'America/Chicago' => ['AL', 'AR', 'IL', 'IA', 'LA', 'MN', 'MS', 'MO', 'OK', 'WI', 'KS', 'NE', 'ND', 'SD', 'TX'],
        'America/Denver' => ['CO', 'MT', 'NM', 'UT', 'WY', 'ID'],
        'America/Los_Angeles' => ['CA', 'NV', 'OR', 'WA'],
        'America/Phoenix' => ['AZ'],
        'America/Anchorage' => ['AK'],
        'Pacific/Honolulu' => ['HI'],
        'America/Puerto_Rico' => ['PR', 'VI'],
    ];

    /** Counties (lower-case, no "County") of split states that are NOT in the state's main zone. */
    private const COUNTY_OVERRIDES = [
        // Indiana is Eastern except these Central counties.
        'IN' => ['America/Chicago' => ['lake', 'porter', 'laporte', 'newton', 'jasper', 'starke', 'pulaski', 'gibson', 'posey', 'vanderburgh', 'warrick', 'spencer', 'perry']],
        // Michigan is Eastern except four Upper Peninsula counties.
        'MI' => ['America/Chicago' => ['gogebic', 'iron', 'dickinson', 'menominee']],
        // Tennessee: East Tennessee is Eastern, the rest Central. Listed here are the Eastern counties.
        'TN' => ['America/New_York' => ['anderson', 'blount', 'bledsoe', 'bradley', 'campbell', 'carter', 'claiborne', 'cocke', 'grainger', 'greene', 'hamblen', 'hamilton', 'hancock', 'hawkins', 'jefferson', 'johnson', 'knox', 'loudon', 'mcminn', 'meigs', 'monroe', 'morgan', 'polk', 'rhea', 'roane', 'scott', 'sevier', 'sullivan', 'unicoi', 'union', 'washington']],
    ];

    /** Longitude boundaries for split states: zone applies where longitude is west of (less than) the value. */
    private const WEST_OF = [
        'FL' => ['America/Chicago', -85.05],
        'KY' => ['America/Chicago', -85.80],
        'SD' => ['America/Denver', -100.40],
        'ND' => ['America/Denver', -101.50],
        'NE' => ['America/Denver', -101.50],
        'KS' => ['America/Denver', -101.50],
        'TX' => ['America/Denver', -104.50],
    ];

    public function resolve(string $state, ?float $longitude = null, ?float $latitude = null, ?string $county = null): string
    {
        $state = strtoupper($state);
        $county = $county !== null ? strtolower(trim(preg_replace('/\s+county$/i', '', $county))) : null;

        if ($state === 'TN') {
            // Default Central; Eastern counties are listed.
            return $county !== null && in_array($county, self::COUNTY_OVERRIDES['TN']['America/New_York'], true)
                ? 'America/New_York'
                : 'America/Chicago';
        }

        foreach (self::COUNTY_OVERRIDES[$state] ?? [] as $zone => $counties) {
            if ($county !== null && in_array($county, $counties, true)) {
                return $zone;
            }
        }

        if ($longitude !== null && isset(self::WEST_OF[$state]) && $longitude < self::WEST_OF[$state][1]) {
            return self::WEST_OF[$state][0];
        }

        if ($state === 'ID') {
            // Northern panhandle is Pacific; the rest Mountain.
            return ($latitude !== null && $longitude !== null && $latitude > 45.45 && $longitude < -114.5)
                ? 'America/Los_Angeles' : 'America/Denver';
        }

        if ($state === 'OR') {
            // Most of Malheur County is Mountain.
            return ($latitude !== null && $longitude !== null && $latitude < 44.4 && $longitude > -117.7)
                ? 'America/Denver' : 'America/Los_Angeles';
        }

        foreach (self::BY_STATE as $zone => $states) {
            if (in_array($state, $states, true)) {
                return $zone;
            }
        }

        return 'America/New_York';
    }
}
