<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Offering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_require_login(): void
    {
        $this->get('/admin/offerings')->assertRedirect('/admin/login');
        $this->get('/admin/cities')->assertRedirect('/admin/login');
        $this->post('/admin/offerings', [])->assertRedirect('/admin/login');
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'secret-pass'])->assertRedirect('/admin/offerings');
        $this->post('/admin/logout')->assertRedirect('/');
        $this->get('/admin/offerings')->assertRedirect('/admin/login');
    }

    public function test_manage_offerings(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/offerings', ['sabbath_date' => '2028-01-01', 'name' => 'Local Church Budget'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('offerings', ['sabbath_date' => '2028-01-01', 'name' => 'Local Church Budget']);

        // Friday is rejected; the offering is keyed to the Sabbath.
        $this->post('/admin/offerings', ['sabbath_date' => '2028-01-07', 'name' => 'X'])->assertSessionHasErrors('sabbath_date');

        $offering = Offering::first();
        $this->put("/admin/offerings/{$offering->id}", ['sabbath_date' => '2028-01-01', 'name' => 'Religious Liberty']);
        $this->assertSame('Religious Liberty', $offering->fresh()->name);

        $this->delete("/admin/offerings/{$offering->id}");
        $this->assertDatabaseCount('offerings', 0);
    }

    public function test_bulk_add_validates_and_upserts(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/offerings/bulk', ['lines' => "2028-01-01, A\nnot a date, B"])->assertSessionHasErrors('lines');
        $this->assertDatabaseCount('offerings', 0);

        $this->post('/admin/offerings/bulk', ['lines' => "2028-01-01, A\n1/8/2028, B, with comma"]);
        $this->post('/admin/offerings/bulk', ['lines' => '2028-01-01, A2']);
        $this->assertDatabaseCount('offerings', 2);
        $this->assertDatabaseHas('offerings', ['sabbath_date' => '2028-01-01', 'name' => 'A2']);
        $this->assertDatabaseHas('offerings', ['sabbath_date' => '2028-01-08', 'name' => 'B, with comma']);
    }

    public function test_manage_cities(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/cities', ['name' => 'Charlotte', 'state' => 'nc', 'latitude' => 35.2, 'longitude' => -80.8, 'timezone' => 'America/New_York', 'is_default' => 1])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cities', ['name' => 'Charlotte', 'state' => 'NC', 'is_default' => 1]);

        $this->post('/admin/cities', ['name' => 'Bad', 'state' => 'NC', 'latitude' => 35, 'longitude' => -80, 'timezone' => 'Mars/Base'])->assertSessionHasErrors('timezone');

        $city = City::first();
        $this->put("/admin/cities/{$city->id}", ['name' => 'Charlotte', 'state' => 'NC', 'latitude' => 35.2, 'longitude' => -80.8, 'timezone' => 'America/New_York']);
        $this->assertFalse($city->fresh()->is_default);
    }

    public function test_settings_change_the_schedule_heading(): void
    {
        $this->actingAs(User::factory()->create());
        Offering::create(['sabbath_date' => '2027-01-02', 'name' => 'A']);
        City::create(['name' => 'Charlotte', 'state' => 'NC', 'latitude' => 35.2, 'longitude' => -80.8, 'timezone' => 'America/New_York', 'is_default' => true]);

        $this->put('/admin/settings', ['org_name' => 'Test Conference', 'schedule_title' => 'Times for {year}']);
        $this->get('/schedule?year=2027')->assertSee('Test Conference')->assertSee('Times for 2027');
    }
}
