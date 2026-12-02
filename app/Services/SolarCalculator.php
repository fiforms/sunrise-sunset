<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Medium-precision sunrise/sunset calculation (about +/-10-15 seconds, 1980-2050).
 *
 * This is a PHP port of reference/sunrise_sunset.js (which matches the VBA version).
 * Latitude is north-positive, longitude is east-positive, and the horizon altitude is
 * -0.833 degrees. Only the calendar date of the input is used; the sun is always
 * evaluated at 12:00 UT of that date.
 */
class SolarCalculator
{
    private const SUN_ALTITUDE_DEG = -0.833;

    /**
     * @return array{sunrise: ?DateTimeImmutable, sunset: ?DateTimeImmutable}
     *         UTC instants, or null when the sun does not rise/set that day (polar day/night).
     */
    public function times(DateTimeInterface $date, float $lat, float $lon): array
    {
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');
        $day = (int) $date->format('j');

        $jd = $this->julianDay($year, $month, $day);
        $jc = (($jd + $this->deltaT($year) / 86400) - 2451545.0) / 36525.0;

        $l0 = fmod(280.46646 + $jc * (36000.76983 + $jc * 0.0003032), 360);
        $m = 357.52911 + $jc * (35999.05029 - 0.0001537 * $jc);
        $c = 1.914602 * sin(deg2rad($m))
           + 0.019993 * sin(deg2rad(2 * $m))
           + 0.000289 * sin(deg2rad(3 * $m));

        $omega = 125.04 - 1934.136 * $jc;
        $lambda = $l0 + $c - 0.00569 - 0.00478 * sin(deg2rad($omega));

        $eps0 = 23.43929111
            - 46.8150 / 3600 * $jc
            - 0.00059 / 3600 * $jc * $jc
            + 0.001813 / 3600 * $jc * $jc * $jc;
        $nutationObliquity = 9.20 * cos(deg2rad($omega))
            + 0.57 * cos(2 * deg2rad(280.466 + 36000.77 * $jc));
        $eps = $eps0 + $nutationObliquity / 3600;

        $decl = rad2deg(asin(sin(deg2rad($eps)) * sin(deg2rad($lambda))));
        $eot = $this->equationOfTime($eps, $l0, $m);

        $phi = deg2rad($lat);
        $delta = deg2rad($decl);
        $x = (sin(deg2rad(self::SUN_ALTITUDE_DEG)) - sin($phi) * sin($delta))
            / (cos($phi) * cos($delta));

        if (! is_finite($x) || $x < -1 || $x > 1) {
            return ['sunrise' => null, 'sunset' => null];
        }

        $hHours = rad2deg(acos($x)) / 15;
        $solarNoonUtc = 12 - $lon / 15 - $eot / 60;

        $midnight = (new DateTimeImmutable(sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day), new DateTimeZone('UTC')))
            ->getTimestamp();

        return [
            'sunrise' => $this->fromUtcHours($midnight, $solarNoonUtc - $hHours),
            'sunset' => $this->fromUtcHours($midnight, $solarNoonUtc + $hHours),
        ];
    }

    /**
     * Sunset on $date as a local-time instant (in $timezone) rounded to the nearest
     * minute (30 seconds rounds up). Returns null when the sun does not set.
     *
     * Note the VBA helper RoundedTime adds only 20 seconds before truncating, which
     * rounds up from :40.
     */
    public function sunsetLocal(DateTimeInterface $date, float $lat, float $lon, string $timezone): ?DateTimeImmutable
    {
        $sunset = $this->times($date, $lat, $lon)['sunset'];
        if ($sunset === null) {
            return null;
        }

        $local = $sunset->setTimezone(new DateTimeZone($timezone));
        $secs = (int) $local->format('G') * 3600 + (int) $local->format('i') * 60 + (int) $local->format('s');
        $secs = intdiv($secs + 30, 60) * 60;

        return $local->setTime(intdiv($secs, 3600), intdiv($secs % 3600, 60), 0);
    }

    /**
     * Sunset formatted for the schedule: 12-hour local clock time without AM/PM (e.g. "5:22").
     * Returns null when the sun does not set.
     */
    public function sunsetClock(DateTimeInterface $date, float $lat, float $lon, string $timezone): ?string
    {
        $local = $this->sunsetLocal($date, $lat, $lon, $timezone);

        return $local?->format('g:i');
    }

    private function julianDay(int $year, int $month, int $day): float
    {
        $a = intdiv(14 - $month, 12);
        $y2 = $year + 4800 - $a;
        $m2 = $month + 12 * $a - 3;

        return $day + intdiv(153 * $m2 + 2, 5) + 365 * $y2
            + intdiv($y2, 4) - intdiv($y2, 100) + intdiv($y2, 400) - 32045;
    }

    /** Delta T in seconds (Espenak & Meeus modern-era approximation). */
    private function deltaT(int $year): float
    {
        $t = $year - 2000;

        return 64.0 + 0.002 * $t * $t;
    }

    /** Equation of time in minutes. */
    private function equationOfTime(float $eps, float $l0, float $m): float
    {
        $y = tan(deg2rad($eps / 2));
        $y2 = $y * $y;
        $l0r = deg2rad($l0);
        $mr = deg2rad($m);
        $e = 0.016708;

        return 4 * rad2deg(
            $y2 * sin(2 * $l0r)
            - 2 * $e * sin($mr)
            + 4 * $e * $y2 * sin($mr) * cos(2 * $l0r)
            - 0.5 * $y2 * $y2 * sin(4 * $l0r)
            - 1.25 * $e * $e * sin(2 * $mr)
        );
    }

    private function fromUtcHours(int $midnightTimestamp, float $hours): DateTimeImmutable
    {
        return DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', $midnightTimestamp + $hours * 3600))
            ->setTimezone(new DateTimeZone('UTC'));
    }
}
