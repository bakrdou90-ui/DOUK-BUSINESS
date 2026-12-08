<?php

namespace App\Http\Controllers\Company;

use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\MemberStoreRequest;
use App\Http\Requests\Company\MemberUpdateRequest;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Membres de l'entreprise active.
 */
class MemberController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(): View
    {
        Gate::authorize('members.view');

        $members = $this->current->get()->users()->orderBy('name')->paginate(20);

        return view('companies.members.index', ['members' => $members, 'company' => $this->current->get()]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('members.manage');

        return view('companies.members.create', [
            'roles' => CompanyRole::assignableBy($request->user()->roleIn($this->current->get()), $request->user()->isSuperAdmin()),
        ]);
    }

    public function store(MemberStoreRequest $request): RedirectResponse
    {
        $company = $this->current->get();
        $user = User::where('email', $request->email)->first();
        $created = false;

        if (! $user) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Str::password(32),
                'locale' => 'fr',
            ]);
            $created = true;
        } elseif ($company->users()->whereKey($user->id)->exists()) {
            return back()->withInput()->withErrors(['email' => 'Cet utilisateur est déjà membre de l\'entreprise.']);
        }

        $company->addMember($user, CompanyRole::from($request->role));

        if ($created) {
            // Le nouveau membre choisit lui-même son mot de passe via le lien reçu par e-mail.
            Password::sendResetLink(['email' => $user->email]);
        }

        $message = $created
            ? "Compte créé pour {$user->name}. Un e-mail lui a été envoyé pour choisir son mot de passe."
            : "{$user->name} a été ajouté à l'entreprise.";

        return redirect()->route('members.index')->with('status', $message);
    }

    public function edit(Request $request, CompanyMembership $member): View
    {
        Gate::authorize('members.manage');
        $this->ensureBelongsToCurrentCompany($member);

        return view('companies.members.edit', [
            'member' => $member,
            'memberUser' => User::findOrFail($member->user_id),
            'roles' => CompanyRole::assignableBy($request->user()->roleIn($this->current->get()), $request->user()->isSuperAdmin()),
        ]);
    }

    public function update(MemberUpdateRequest $request, CompanyMembership $member): RedirectResponse
    {
        $this->ensureBelongsToCurrentCompany($member);
        $this->guardOwnerChanges($request, $member);

        $newRole = CompanyRole::from($request->role);
        $active = $request->boolean('is_active');

        if ($member->role === CompanyRole::Owner && ($newRole !== CompanyRole::Owner || ! $active) && $this->ownerCount() <= 1) {
            return back()->withErrors(['role' => 'L\'entreprise doit conserver au moins un propriétaire actif.']);
        }

        if ($member->user_id === $request->user()->id && ! $active) {
            return back()->withErrors(['is_active' => 'Vous ne pouvez pas désactiver votre propre accès.']);
        }

        $member->role = $newRole;
        $member->is_active = $active;
        $member->save();

        return redirect()->route('members.index')->with('status', 'Membre mis à jour.');
    }

    public function destroy(Request $request, CompanyMembership $member): RedirectResponse
    {
        Gate::authorize('members.manage');
        $this->ensureBelongsToCurrentCompany($member);
        $this->guardOwnerChanges($request, $member);

        if ($member->user_id === $request->user()->id) {
            return back()->with('error', 'Vous ne pouvez pas vous retirer vous-même de l\'entreprise.');
        }

        if ($member->role === CompanyRole::Owner && $this->ownerCount() <= 1) {
            return back()->with('error', 'Impossible de retirer le dernier propriétaire.');
        }

        $member->delete();
        User::whereKey($member->user_id)->where('current_company_id', $member->company_id)->update(['current_company_id' => null]);

        return redirect()->route('members.index')->with('status', 'Membre retiré de l\'entreprise. Son compte et ses données sont conservés.');
    }

    private function ensureBelongsToCurrentCompany(CompanyMembership $member): void
    {
        abort_unless($member->company_id === $this->current->id(), 404);
    }

    /** Seul un propriétaire (ou le super administrateur) peut modifier un propriétaire. */
    private function guardOwnerChanges(Request $request, CompanyMembership $member): void
    {
        $actorRole = $request->user()->roleIn($this->current->get());

        abort_if(
            $member->role === CompanyRole::Owner && ! $request->user()->isSuperAdmin() && $actorRole !== CompanyRole::Owner,
            403,
            'Seul un propriétaire peut modifier un autre propriétaire.'
        );
    }

    private function ownerCount(): int
    {
        return CompanyMembership::where('company_id', $this->current->id())
            ->where('role', CompanyRole::Owner->value)
            ->where('is_active', true)
            ->count();
    }
}
