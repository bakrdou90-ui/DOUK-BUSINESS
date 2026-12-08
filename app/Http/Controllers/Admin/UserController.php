<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestion globale des comptes utilisateurs (super administrateur).
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->withCount('companies')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.form', ['user' => new User(['locale' => 'fr'])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'phone', 'locale', 'password']));
        $user->forceFill([
            'status' => $request->status,
            'is_super_admin' => $request->boolean('is_super_admin'),
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('admin.users.index')->with('status', "Utilisateur {$user->name} créé.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.form', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $isSelf = $request->user()->is($user);

        if ($isSelf && ($request->status !== UserStatus::Active->value || ! $request->boolean('is_super_admin'))) {
            return back()->withInput()->withErrors(['status' => 'Vous ne pouvez pas suspendre votre compte ni retirer vos propres droits de super administrateur.']);
        }

        $user->fill($request->safe()->only(['name', 'email', 'phone', 'locale']));
        if ($request->filled('password')) {
            $user->password = $request->password;
        }
        $user->forceFill([
            'status' => $request->status,
            'is_super_admin' => $request->boolean('is_super_admin'),
        ])->save();

        if ($user->status === UserStatus::Suspended) {
            $user->tokens()->delete();
        }

        return redirect()->route('admin.users.index')->with('status', 'Utilisateur mis à jour.');
    }
}
