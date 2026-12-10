<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\SavePartner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\PartnerRequest;
use App\Models\Customer;
use App\Models\Supplier;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Logique commune des fiches clients et fournisseurs (mêmes écrans, libellés différents).
 */
abstract class PartnerController extends Controller
{
    /** @return class-string<Customer|Supplier> */
    abstract protected function model(): string;

    /**
     * @return array{route: string, title: string, singular: string, new: string, the: string}
     */
    abstract protected function labels(): array;

    protected function extraShowData(Customer|Supplier $partner): array
    {
        return [];
    }

    protected function query(Request $request): Builder
    {
        $class = $this->model();

        return $class::query()
            ->search($request->query('q'))
            ->when($request->query('filter') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->query('filter') === 'all', fn ($q) => $q)
            ->when(! in_array($request->query('filter'), ['inactive', 'all'], true), fn ($q) => $q->where('is_active', true))
            ->orderBy('name');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', $this->model());

        return view('partners.index', [
            'partners' => $this->query($request)->paginate($this->perPage($request))->withQueryString(),
            'labels' => $this->labels(),
            'model' => $this->model(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', $this->model());
        $labels = $this->labels();
        $partners = $this->query($request)->lazy(500);

        return Csv::download($labels['route'].'-'.now()->format('Y-m-d').'.csv',
            ['Code', 'Nom', 'Type', 'Contact', 'Téléphone', 'E-mail', 'Adresse', 'Ville', 'NINEA / NIF', 'Délai de paiement (jours)', 'Actif'],
            (function () use ($partners) {
                foreach ($partners as $p) {
                    yield [$p->code, $p->name, $p->type->label(), $p->contact_name, $p->phone, $p->email, $p->address, $p->city, $p->tax_id, $p->payment_terms, (bool) $p->is_active];
                }
            })());
    }

    public function create(): View
    {
        $this->authorize('create', $this->model());
        $class = $this->model();

        return view('partners.form', ['partner' => new $class, 'labels' => $this->labels()]);
    }

    public function store(PartnerRequest $request, SavePartner $action): RedirectResponse
    {
        $partner = $action->create($this->model(), $request->validated());
        $labels = $this->labels();

        return redirect()->route($labels['route'].'.show', $partner)->with('status', ucfirst($labels['singular'])." « {$partner->name} » créé.");
    }

    protected function showPartner(Customer|Supplier $partner): View
    {
        $this->authorize('view', $partner);

        return view('partners.show', ['partner' => $partner, 'labels' => $this->labels(), ...$this->extraShowData($partner)]);
    }

    protected function editPartner(Customer|Supplier $partner): View
    {
        $this->authorize('update', $partner);

        return view('partners.form', ['partner' => $partner, 'labels' => $this->labels()]);
    }

    protected function updatePartner(PartnerRequest $request, Customer|Supplier $partner, SavePartner $action): RedirectResponse
    {
        $action->update($partner, $request->validated());

        return redirect()->route($this->labels()['route'].'.show', $partner)->with('status', 'Fiche mise à jour.');
    }

    protected function destroyPartner(Customer|Supplier $partner, SavePartner $action): RedirectResponse
    {
        $this->authorize('delete', $partner);
        $action->archive($partner);

        return redirect()->route($this->labels()['route'].'.index')->with('status', ucfirst($this->labels()['singular']).' archivé.');
    }
}
