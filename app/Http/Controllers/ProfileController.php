<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password'     => ['required', 'current_password'],
            // Galti se click na ho: capital me DELETE likhna padega.
            'confirmation' => ['required', 'in:DELETE'],
        ], [
            'confirmation.required' => 'Type DELETE to confirm.',
            'confirmation.in'       => 'Type DELETE in capital letters to confirm.',
        ]);

        $user = $request->user();

        // Ek saath ya kuch nahi. Order zaroori hai: payments, phir invoices
        // (items apne aap jate hain), phir customers, phir user.
        DB::transaction(function () use ($user) {
            Payment::where('user_id', $user->id)->delete();
            Invoice::where('user_id', $user->id)->delete();
            Customer::where('user_id', $user->id)->delete();

            // Query se delete, taaki $user model "exists" rahe. Neeche logout ke waqt
            // remember_token update hoga, jo 0 row chhuega (insert nahi hoga).
            User::whereKey($user->id)->delete();
        });

        // Delete safal hone ke baad hi logout (pehle galat tha).
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
