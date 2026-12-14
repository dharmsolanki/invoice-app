<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    private function registerData(array $over = []): array
    {
        return $over + [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
            'terms'                 => '1',
        ];
    }

    public function test_privacy_page_is_public_and_shows_the_contact_details(): void
    {
        config(['legal.name' => 'Acme Software', 'legal.contact_email' => 'help@acme.test']);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Acme Software')
            ->assertSee('help@acme.test');
    }

    public function test_terms_page_is_public_and_shows_the_contact_details(): void
    {
        config(['legal.name' => 'Acme Software', 'legal.contact_email' => 'help@acme.test']);

        $this->get('/terms')
            ->assertOk()
            ->assertSee('Terms of Service')
            ->assertSee('Acme Software')
            ->assertSee('help@acme.test');
    }

    public function test_legal_pages_open_for_a_logged_in_user_too(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/terms')->assertOk();
        $this->actingAs($user)->get('/privacy')->assertOk();
    }

    public function test_register_page_links_to_both_pages(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee(route('terms'), false)
            ->assertSee(route('privacy'), false);
    }

    public function test_registration_needs_the_terms_box_ticked(): void
    {
        $data = $this->registerData();
        unset($data['terms']);

        $this->post('/register', $data)->assertSessionHasErrors('terms');

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_registration_saves_when_the_terms_were_accepted(): void
    {
        $this->post('/register', $this->registerData())->assertSessionHasNoErrors();

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertNotNull($user->terms_accepted_at);
        $this->assertTrue($user->terms_accepted_at->isToday());
    }
}