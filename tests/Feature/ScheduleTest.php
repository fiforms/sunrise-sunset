<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Offering;
use App\Models\ZipCode;
use App\Support\Branding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private string $branding;

    protected function tearDown(): void
    {
        Branding::$directory = null;
        array_map('unlink', glob($this->branding.'/*'));
        rmdir($this->branding);
        parent::tearDown();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Never depend on whatever logo is in the real branding/ folder.
        $this->branding = sys_get_temp_dir().'/branding-test-'.uniqid();
        mkdir($this->branding);
        Branding::$directory = $this->branding;

        City::create(['name' => 'Charlotte', 'state' => 'NC', 'latitude' => 35.2271, 'longitude' => -80.8431, 'timezone' => 'America/New_York', 'sort_order' => 1, 'is_default' => true]);
        City::create(['name' => 'Raleigh', 'state' => 'NC', 'latitude' => 35.7796, 'longitude' => -78.6382, 'timezone' => 'America/New_York', 'sort_order' => 2, 'is_default' => false]);
        Offering::create(['sabbath_date' => '2027-01-02', 'name' => 'Local Church Budget']);
        Offering::create(['sabbath_date' => '2027-07-03', 'name' => 'World Budget']);
        ZipCode::create(['zip' => '37205', 'city' => 'Nashville', 'state' => 'TN', 'county' => 'Davidson', 'latitude' => 36.1, 'longitude' => -86.87, 'timezone' => 'America/Chicago']);
    }

    public function test_home_page_shows_the_default_schedule_with_a_choose_button(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Local Church Budget')->assertSee('5:22')->assertSee('Charlotte')
            ->assertDontSee('Raleigh</small>', false) // not selected by default
            ->assertSee('id="gear"', false)->assertSee('Choose Year and Locations')->assertSee('View/Print PDF')->assertDontSee('window.print');
    }

    public function test_phone_layout_has_a_location_dropdown_with_every_city_and_month_headings(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="m-city"', $html);
        $this->assertStringContainsString('>Charlotte, NC</option>', $html);
        $this->assertStringContainsString('>Raleigh, NC</option>', $html); // not a default city, still selectable
        $this->assertStringContainsString('<h2 class="m-month">JANUARY</h2>', $html);
        $this->assertStringContainsString('<h2 class="m-month">JULY</h2>', $html);
        // The default location is the first default city (Charlotte).
        $this->assertMatchesRegularExpression('/<option value="0"[^>]*selected>Charlotte, NC/', $html);
        $this->assertStringContainsString('sel-0', $html);
    }

    public function test_phone_layout_has_an_options_panel_opened_by_the_header_button(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="gear"', $html);      // header button (shown on phones too)
        $this->assertStringContainsString('id="m-options"', $html); // what it opens on a phone
        $this->assertStringContainsString('name="zip[]"', $html);
        $this->assertStringContainsString('id="m-year"', $html);
    }

    public function test_phone_layout_has_pdf_buttons_at_top_and_bottom_for_the_selected_location(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'class="btn big gold m-pdf"'));
        $this->assertStringContainsString('m-top-pdf', $html);
        $this->assertStringContainsString('schedule.pdf?year=2027&amp;cities=1', $html);
    }

    public function test_phone_layout_includes_a_zip_location_and_selects_it(): void
    {
        $html = $this->get('/?year=2027&zip=37205:Our+Church')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="2"[^>]*selected>Our Church/', $html);
        $this->assertStringContainsString('zip=37205%3AOur%20Church', $html); // PDF link for that location
    }

    public function test_one_or_two_locations_put_the_whole_year_on_one_page(): void
    {
        $pages = fn (string $q) => preg_match_all('/\/Type\s*\/Page\b/', $this->get("/schedule.pdf?year=2027&$q")->getContent());

        $this->get('/?year=2027&cities=1')->assertSee('class="twoup"', false);
        $this->get('/?year=2027&cities=1&zip=37205')->assertSee('class="twoup"', false); // two columns

        // three columns: back to one half-year per page
        $this->get('/?year=2027&cities=1,2&zip=37205')->assertDontSee('class="twoup"', false);

        $this->assertSame(1, $pages('cities=1'));
        $this->assertSame(1, $pages('cities=1&zip=37205'));
        $this->assertSame(2, $pages('cities=1,2&zip=37205'));
    }

    public function test_options_panel_links_to_the_api(): void
    {
        \App\Models\ZipCode::create(['zip' => '28202', 'city' => 'Charlotte', 'state' => 'NC', 'county' => 'Mecklenburg', 'latitude' => 35.229, 'longitude' => -80.8419, 'timezone' => 'America/New_York']);

        $this->get('/')->assertOk()
            ->assertSee('href="'.url('/api/years').'"', false)
            ->assertSee('/api/schedule?year=2027&amp;zip=28202', false);
    }

    public function test_old_schedule_urls_redirect_home(): void
    {
        $this->get('/schedule?year=2027&cities=1')->assertRedirect('/?year=2027&cities=1');
    }

    public function test_home_page_lists_years_and_locations(): void
    {
        $this->get('/')->assertOk()->assertSee('2027')->assertSee('Charlotte')->assertSee('Raleigh')->assertSee('name="cities[]"', false);
    }

    public function test_schedule_uses_default_cities_and_friday_sunset(): void
    {
        $response = $this->get('/?year=2027')->assertOk();

        $response->assertSee('Local Church Budget')->assertSee('5:22'); // Fri Jan 1 sunset in Charlotte
        $response->assertDontSee('<th>Raleigh', false); // not a default city, so no column
    }

    public function test_custom_zip_with_label_and_selected_cities(): void
    {
        $this->get('/?year=2027&cities=1&zip=37205:Our+Church')
            ->assertOk()->assertSee('Charlotte')->assertSee('Our Church');
    }

    public function test_zip_without_label_uses_city_and_state(): void
    {
        $this->get('/?year=2027&zip=37205')->assertOk()->assertSee('Nashville')->assertSee('TN');
    }

    public function test_unknown_zip_and_unknown_year_are_rejected(): void
    {
        // The home page still renders, shows the problem and opens the options panel.
        $this->get('/?year=2027&zip=00000')->assertOk()->assertSee('ZIP code 00000 was not found')->assertDontSee('class="sched-head"', false);
        $this->get('/?year=1999')->assertOk()->assertSee('no offering schedule for that year');
        $this->get('/schedule.pdf?year=1999')->assertRedirect('/');
    }

    public function test_pdf_download(): void
    {
        $response = $this->get('/schedule.pdf?year=2027&zip=37205:Our+Church');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_works_without_a_logo(): void
    {
        $this->get('/branding/logo')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('branding/logo');
        $this->get('/schedule.pdf?year=2027')->assertOk();
    }

    public function test_logo_is_used_when_present(): void
    {
        file_put_contents($this->branding.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');

        $this->get('/branding/logo')->assertOk();
        $this->get('/')->assertSee('branding/logo');
        $this->get('/schedule.pdf?year=2027')->assertOk();
    }

    public function test_unreadable_logo_does_not_break_the_pdf(): void
    {
        file_put_contents($this->branding.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><broken');

        $response = $this->get('/schedule.pdf?year=2027')->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_api_zip_lookup_returns_place_and_coordinates(): void
    {
        ZipCode::create(['zip' => '28202', 'city' => 'Charlotte', 'state' => 'NC', 'county' => 'Mecklenburg', 'latitude' => 35.229, 'longitude' => -80.8419, 'timezone' => 'America/New_York']);

        $this->getJson('/api/zip/28202')->assertOk()->assertJson([
            'zip' => '28202', 'city' => 'Charlotte', 'state' => 'NC',
            'latitude' => 35.229, 'longitude' => -80.8419, 'timezone' => 'America/New_York',
        ]);
        $this->getJson('/api/zip/99999')->assertNotFound();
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
        $this->getJson('/api/schedule?zip=37205')->assertOk()->assertJsonPath('year', 2027)->assertJsonCount(2, 'offerings');
        $this->getJson('/api/years')->assertOk()->assertExactJson(['years' => [2027]]);
    }

    public function test_api_validation_errors_are_json(): void
    {
        $this->getJson('/api/schedule?year=2027')->assertStatus(422)->assertJsonValidationErrors('zip');
        $this->getJson('/api/schedule?year=2027&zip=00000')->assertStatus(422)->assertJsonValidationErrors('zip.0');
        $this->getJson('/api/schedule?year=1999&zip=37205')->assertStatus(422)->assertJsonValidationErrors('year');
    }
}
