<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBusinessProfileRequest;
use App\Support\Declaration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $profile = $user->businessProfile;

        $acceptance = $user->declarationAcceptances()
            ->where('version', Declaration::VERSION)
            ->first();

        return view('business-profile.edit', compact('profile', 'acceptance'));
    }

    public function update(UpdateBusinessProfileRequest $request)
    {
        $user = $request->user();

        // Profile aur declaration ek saath save: ek fail to dono nahi.
        DB::transaction(function () use ($request, $user) {
            $user->businessProfile()->updateOrCreate([], $request->safe()->except('declaration'));

            if ($request->boolean('declaration')) {
                $user->acceptDeclaration($request->ip());
            }
        });

        return redirect()->route('business-profile.edit')
            ->with('success', 'Business profile saved.');
    }
}