<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\SecureAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PasswordRequest;
use App\Http\Requests\Account\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('account.profile', [
            'user' => $user,
            'tokens' => $user->tokens()->latest('last_used_at')->get(),
            'otherSessions' => config('session.driver') === 'database'
                ? DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->count()
                : 0,
            'memberships' => $user->companies()->orderBy('name')->get(),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'Profil mis à jour.');
    }

    public function password(PasswordRequest $request, SecureAccount $action): RedirectResponse
    {
        $action->changePassword($request->user(), $request->validated('password'), $request->session()->getId());

        return back()->with('status', 'Mot de passe modifié. Vos autres sessions et appareils mobiles ont été déconnectés.');
    }

    public function closeSessions(Request $request, SecureAccount $action): RedirectResponse
    {
        $count = $action->closeOtherSessions($request->user(), $request->session()->getId());

        return back()->with('status', $count > 0 ? "{$count} autre(s) session(s) fermée(s)." : 'Aucune autre session ouverte.');
    }

    public function revokeToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->firstOrFail()->delete();

        return back()->with('status', 'Appareil déconnecté.');
    }
}
