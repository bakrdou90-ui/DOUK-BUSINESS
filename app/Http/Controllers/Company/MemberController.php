<?php

namespace App\Http\Controllers\Company;

use App\Actions\Company\AddMember;
use App\Actions\Company\ManageMembership;
use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\MemberStoreRequest;
use App\Http\Requests\Company\MemberUpdateRequest;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Membres de l'entreprise active.
 */
class MemberController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(): View
    {
        $this->authorize('viewAny', CompanyMembership::class);

        return view('companies.members.index', [
            'members' => $this->current->get()->users()->orderBy('name')->paginate(20),
            'company' => $this->current->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', CompanyMembership::class);

        return view('companies.members.create', ['roles' => $this->assignableRoles($request->user())]);
    }

    public function store(MemberStoreRequest $request, AddMember $action): RedirectResponse
    {
        ['user' => $user, 'created' => $created] = $action->handle(
            $this->current->get(),
            $request->validated('email'),
            $request->validated('name'),
            CompanyRole::from($request->validated('role')),
        );

        return redirect()->route('members.index')->with('status', $created
            ? "Compte créé pour {$user->name}. Un e-mail lui a été envoyé pour choisir son mot de passe."
            : "{$user->name} a été ajouté à l'entreprise.");
    }

    public function edit(Request $request, CompanyMembership $member): View
    {
        $this->authorize('update', $member);

        return view('companies.members.edit', [
            'member' => $member,
            'memberUser' => User::findOrFail($member->user_id),
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function update(MemberUpdateRequest $request, CompanyMembership $member, ManageMembership $action): RedirectResponse
    {
        $action->update($member, $request->user(), CompanyRole::from($request->validated('role')), $request->boolean('is_active'));

        return redirect()->route('members.index')->with('status', 'Membre mis à jour.');
    }

    public function destroy(Request $request, CompanyMembership $member, ManageMembership $action): RedirectResponse
    {
        $this->authorize('delete', $member);
        $action->remove($member, $request->user());

        return redirect()->route('members.index')->with('status', 'Membre retiré de l\'entreprise. Son compte et ses données sont conservés.');
    }

    /** @return list<CompanyRole> */
    private function assignableRoles(User $user): array
    {
        return CompanyRole::assignableBy($user->roleIn($this->current->get()), $user->isSuperAdmin());
    }
}
