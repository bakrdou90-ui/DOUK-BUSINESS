<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\ExchangeRateRequest;
use App\Models\ExchangeRate;
use App\Models\TreasuryAccount;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExchangeRateController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ExchangeRate::class);
        $rates = ExchangeRate::latest('valid_on')->orderBy('currency')->limit(200)->get();

        return view('finance.rates.index', [
            'rates' => $rates,
            'latest' => $rates->unique('currency')->values(),
            'currencies' => TreasuryAccount::distinct()->pluck('currency')->merge(['EUR', 'USD', 'GBP', 'CNY', 'XAF', 'MAD', 'NGN', 'GHS'])->unique()->values(),
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    /** Un taux par devise et par jour : une nouvelle saisie le même jour remplace l'ancienne. */
    public function store(ExchangeRateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        ExchangeRate::updateOrCreate(['currency' => $data['currency'], 'valid_on' => $data['valid_on']], ['rate' => $data['rate']]);

        return back()->with('status', "Taux {$data['currency']} enregistré.");
    }

    public function destroy(ExchangeRate $rate): RedirectResponse
    {
        $this->authorize('delete', $rate);
        $rate->delete();

        return back()->with('status', 'Taux supprimé (les opérations déjà saisies gardent leur taux).');
    }
}
