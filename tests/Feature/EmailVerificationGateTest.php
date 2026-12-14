<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmailVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    public static function appPages(): array
    {
        return [
            'dashboard'        => ['/dashboard'],
            'invoices'         => ['/invoices'],
            'new invoice'      => ['/invoices/create'],
            'customers'        => ['/customers'],
            'new customer'     => ['/customers/create'],
            'business profile' => ['/business-profile'],
        ];
    }

    private function verifyPage(): string
    {
        return route('verification.notice', absolute: false);
    }

    #[DataProvider('appPages')]
    public function test_unverified_user_is_sent_to_the_verify_page(string $url): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($url)->assertRedirect($this->verifyPage());
    }

    #[DataProvider('appPages')]
    public function test_verified_user_is_not_sent_to_the_verify_page(string $url): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get($url);

        $this->assertNotSame($this->verifyPage(), $response->headers->get('Location'));
    }

    public function test_unverified_user_cannot_post_an_invoice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/invoices', [])->assertRedirect($this->verifyPage());
    }

    public function test_unverified_user_can_still_open_their_profile_to_fix_the_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_customer_payment_page_stays_public(): void
    {
        // Token galat hai: 404, par login ya verify page par redirect nahi.
        $response = $this->get('/pay/' . str_repeat('a', 40));

        $response->assertNotFound();
    }
}