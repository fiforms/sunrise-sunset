<?php

namespace Tests\Unit;

use App\Services\SolarCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SolarCalculatorTest extends TestCase
{
    /** Approximate city-centre coordinates for the columns of the 2027 Excel schedule (all Eastern time). */
    private const CITIES = [
        [35.5951, -82.5515], [35.2271, -80.8431], [36.2946, -76.2511],
        [36.0726, -79.7920], [35.7796, -78.6382], [34.2257, -77.9447],
        [32.7765, -79.9311], [34.0007, -81.0348], [34.8526, -82.3940],
    ];

    public function test_matches_the_2027_excel_schedule_within_a_minute(): void
    {
        $fixture = json_decode(file_get_contents(__DIR__.'/../fixtures/offering_2027.json'), true);
        $calc = new SolarCalculator;

        $total = $exact = 0;
        foreach ($fixture['rows'] as $row) {
            // The schedule lists the Sabbath; sunset is for the Friday before it.
            $friday = (new DateTimeImmutable($row['date']))->modify('-1 day');
            foreach (self::CITIES as $i => [$lat, $lon]) {
                $got = $calc->sunsetClock($friday, $lat, $lon, 'America/New_York');
                [$gh, $gm] = array_map('intval', explode(':', $got));
                [$eh, $em] = array_map('intval', explode(':', $row['times'][$i]));
                $diff = abs(($gh % 12) * 60 + $gm - (($eh % 12) * 60 + $em));

                $this->assertLessThanOrEqual(1, $diff, "{$row['date']} {$fixture['cities'][$i]}: got $got, expected {$row['times'][$i]}");
                $total++;
                $exact += $diff === 0 ? 1 : 0;
            }
        }

        // The Excel schedule evaluated the sun at 12:00 UT (up to ~1 minute late in spring/fall);
        // we iterate to the actual sunset time, so exact agreement is only expected most of the time.
        $this->assertGreaterThan(0.5, $exact / $total);
    }

    public function test_returns_null_during_polar_day_and_night(): void
    {
        $calc = new SolarCalculator;

        $this->assertNull($calc->times(new DateTimeImmutable('2026-06-21'), 80, 0)['sunset']);
        $this->assertNull($calc->times(new DateTimeImmutable('2026-12-21'), 80, 0)['sunrise']);
        $this->assertNull($calc->sunsetClock(new DateTimeImmutable('2026-06-21'), 80, 0, 'UTC'));
    }

    public function test_only_the_calendar_date_matters(): void
    {
        $calc = new SolarCalculator;

        $this->assertEquals(
            $calc->times(new DateTimeImmutable('2027-03-19 00:00:00'), 35.2, -80.8),
            $calc->times(new DateTimeImmutable('2027-03-19 18:45:10'), 35.2, -80.8),
        );
    }

    public function test_daylight_saving_is_applied(): void
    {
        $calc = new SolarCalculator;

        // US DST began 2027-03-14: Friday the 12th is standard time, the 19th is daylight time.
        $this->assertSame('6:28', $calc->sunsetClock(new DateTimeImmutable('2027-03-12'), 35.2271, -80.8431, 'America/New_York'));
        $this->assertSame('7:34', $calc->sunsetClock(new DateTimeImmutable('2027-03-19'), 35.2271, -80.8431, 'America/New_York'));
    }
}
