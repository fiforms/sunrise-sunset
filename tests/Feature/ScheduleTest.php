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
}
