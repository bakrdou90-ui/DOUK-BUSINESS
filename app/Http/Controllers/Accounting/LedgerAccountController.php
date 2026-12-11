<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\LedgerAccountRequest;
use App\Models\LedgerAccount;
use App\Services\Accounting\Ledger;
use App\Support\CurrentCompany;
use App\Support\Syscohada;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Plan comptable SYSCOHADA de l'entreprise : consultation, ajout de sous-comptes, désactivation.
 */
class LedgerAccountController extends Controller
{
    public function index(Ledger $ledger): View
    {
        $this->authorize('viewAny', LedgerAccount::class);
        $ledger->setUp(app(CurrentCompany::class)->id());

        return view('accounting.accounts.index', [
            'classes' => LedgerAccount::withCount('lines')->orderBy('code')->get()->groupBy('class'),
        ]);
    }

    public function store(LedgerAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();
        LedgerAccount::create([...$data, 'class' => Syscohada::accountClass($data['code'])]);

        return back()->with('status', "Compte {$data['code']} ajouté.");
    }

    public function toggle(LedgerAccount $account): RedirectResponse
    {
        $this->authorize('update', $account);
        if (array_key_exists($account->code, Syscohada::ACCOUNTS) && in_array($account->code, [
            Syscohada::CUSTOMERS, Syscohada::SUPPLIERS, Syscohada::SALES_GOODS, Syscohada::SALES_SERVICES, Syscohada::PURCHASES_GOODS,
            Syscohada::PURCHASES_OTHER, Syscohada::VAT_COLLECTED, Syscohada::VAT_DEDUCTIBLE, Syscohada::CASH, Syscohada::BANK,
            Syscohada::MOBILE_MONEY, Syscohada::SALARIES, Syscohada::SOCIAL_CHARGES, Syscohada::STAFF_PAYABLE, Syscohada::SOCIAL_BODIES,
            Syscohada::TAX_WITHHELD, Syscohada::STAFF_ADVANCES, Syscohada::OPENING_BALANCES, Syscohada::MISC_INCOME, Syscohada::MISC_EXPENSE,
        ], true)) {
            return back()->with('error', 'Ce compte est utilisé par les écritures automatiques : il reste actif.');
        }
        $account->update(['is_active' => ! $account->is_active]);

        return back()->with('status', $account->is_active ? 'Compte réactivé.' : 'Compte désactivé.');
    }
}
