<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesInvoiceData;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;
    use CreatesInvoiceData;

    private function supplierWithData(): User
    {
        $user = $this->makeSupplier();
        $invoice = $this->makeInvoice($user);

        app(PaymentRecorder::class)->record($user, $invoice->id, [
            'method' => 'cash', 'amount' => '40.00', 'paid_on' => '2026-12-03',
        ]);

        return $user;
    }

    public function test_user_with_invoices_and_payments_can_delete_the_account(): void
    {
        $user = $this->supplierWithData();

        $response = $this->actingAs($user)->delete('/profile', ['password' => 'password', 'confirmation' => 'DELETE']);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/');
        $this->assertGuest();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, Customer::count());
    }

    public function test_deleting_one_account_does_not_touch_another_suppliers_data(): void
    {
        $leaving = $this->supplierWithData();
        $staying = $this->supplierWithData();

        $this->actingAs($leaving)->delete('/profile', ['password' => 'password', 'confirmation' => 'DELETE']);

        $this->assertDatabaseHas('users', ['id' => $staying->id]);
        $this->assertSame(1, Invoice::where('user_id', $staying->id)->count());
        $this->assertSame(1, Payment::where('user_id', $staying->id)->count());
        $this->assertSame(1, Customer::where('user_id', $staying->id)->count());
        $this->assertSame(0, Invoice::where('user_id', $leaving->id)->count());
    }

    public function test_wrong_password_does_not_delete_anything(): void
    {
        $user = $this->supplierWithData();

        $response = $this->actingAs($user)->delete('/profile', ['password' => 'wrong-password']);

        $response->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertSame(1, Invoice::count());
    }

    
    public function test_account_is_not_deleted_without_typing_delete(): void
    {
        $user = $this->supplierWithData();

        foreach ([null, '', 'delete', 'DELETE ME', 'yes'] as $typed) {
            $response = $this->actingAs($user)->delete('/profile', [
                'password'     => 'password',
                'confirmation' => $typed,
            ]);

            $response->assertSessionHasErrorsIn('userDeletion', 'confirmation');
            $this->assertDatabaseHas('users', ['id' => $user->id]);
        }

        $this->assertSame(1, Invoice::count());
    }
}