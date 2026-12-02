<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Offering;
use App\Models\ZipCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        City::create(['name' => 'Charlotte', 'state' => 'NC', 'latitude' => 35.2271, 'longitude' => -80.8431, 'timezone' => 'America/New_York', 'sort_order' => 1, 'is_default' => true]);
        City::create(['name' => 'Raleigh', 'state' => 'NC', 'latitude' => 35.7796, 'longitude' => -78.6382, 'timezone' => 'America/New_York', 'sort_order' => 2, 'is_default' => false]);
        Offering::create(['sabbath_date' => '2027-01-02', 'name' => 'Local Church Budget']);
        Offering::create(['sabbath_date' => '2027-07-03', 'name' => 'World Budget']);
        ZipCode::create(['zip' => '37205', 'city' => 'Nashville', 'state' => 'TN', 'county' => 'Davidson', 'latitude' => 36.1, 'longitude' => -86.87, 'timezone' => 'America/Chicago']);
    }

    public function test_home_page_lists_years_and_locations(): void
    {
        $this->get('/')->assertOk()->assertSee('2027')->assertSee('Charlotte')->assertSee('Raleigh')->assertSee('name="cities[]"', false);
    }

    public function test_schedule_uses_default_cities_and_friday_sunset(): void
    {
        $response = $this->get('/schedule?year=2027')->assertOk();

        $response->assertSee('Local Church Budget')->assertSee('5:22'); // Fri Jan 1 sunset in Charlotte
        $response->assertDontSee('Raleigh'); // not a default city
    }

    public function test_custom_zip_with_label_and_selected_cities(): void
    {
        $this->get('/schedule?year=2027&cities[]=1&zip[]=37205&label[]=Our+Church')
            ->assertOk()->assertSee('Charlotte')->assertSee('Our Church');
    }

    public function test_zip_without_label_uses_city_and_state(): void
    {
        $this->get('/schedule?year=2027&zip[]=37205')->assertOk()->assertSee('Nashville')->assertSee('TN');
    }

    public function test_unknown_zip_and_unknown_year_are_rejected(): void
    {
        $this->get('/schedule?year=2027&zip[]=00000')->assertRedirect('/')->assertSessionHasErrors();
        $this->get('/schedule?year=1999')->assertRedirect('/')->assertSessionHasErrors('year');
    }

    public function test_pdf_download(): void
    {
        $response = $this->get('/schedule.pdf?year=2027&zip[]=37205&label[]=Our+Church');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_works_without_a_logo(): void
    {
        $this->get('/branding/logo')->assertNotFound();
        $this->get('/schedule?year=2027')->assertOk();
    }

    public function test_api_returns_sunsets_for_zip_codes(): void
    {
        ZipCode::create(['zip' => '28202', 'city' => 'Charlotte', 'state' => 'NC', 'county' => 'Mecklenburg', 'latitude' => 35.229, 'longitude' => -80.8419, 'timezone' => 'America/New_York']);

        $json = $this->getJson('/api/schedule?year=2027&zip=28202,37205')->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*') ->json();

        $this->assertSame(2027, $json['year']);
        $this->assertSame(['28202', '37205'], array_column($json['locations'], 'zip'));
        $first = $json['offerings'][0];
        $this->assertSame('2027-01-02', $first['sabbath_date']);
        $this->assertSame('2027-01-01', $first['sunset_date']);
        $this->assertSame('Local Church Budget', $first['name']);
        $this->assertSame('5:22', $first['sunsets']['28202']['time']);
        $this->assertSame('17:22', $first['sunsets']['28202']['time24']);
        $this->assertSame('2027-01-01T17:22:00-05:00', $first['sunsets']['28202']['iso']);
        $this->assertSame('2027-01-01T16:44:00-06:00', $first['sunsets']['37205']['iso']);
    }

    public function test_api_accepts_repeated_zip_and_defaults_to_latest_year(): void
    {
        $this->getJson('/api/schedule?zip[]=37205')->assertOk()->assertJsonPath('year', 2027)->assertJsonCount(2, 'offerings');
        $this->getJson('/api/years')->assertOk()->assertExactJson(['years' => [2027]]);
    }

    public function test_api_validation_errors_are_json(): void
    {
        $this->getJson('/api/schedule?year=2027')->assertStatus(422)->assertJsonValidationErrors('zip');
        $this->getJson('/api/schedule?year=2027&zip=00000')->assertStatus(422)->assertJsonValidationErrors('zip.0');
        $this->getJson('/api/schedule?year=1999&zip=37205')->assertStatus(422)->assertJsonValidationErrors('year');
    }
}
