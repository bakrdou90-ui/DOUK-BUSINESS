<?php

namespace App\Queries;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Recherche globale (barre du haut) : clients, fournisseurs, produits, devis et commandes,
 * factures, paiements et personnel de l'entreprise active, selon les permissions de l'utilisateur.
 */
class GlobalSearch
{
    public const MIN_LENGTH = 2;

    /**
     * @return Collection<int, array{label: string, more: string|null, items: list<array{title: string, subtitle: string, url: string}>}>
     */
    public function run(User $user, string $term, int $limit = 6): Collection
    {
        $term = trim($term);
        if (mb_strlen($term) < self::MIN_LENGTH) {
            return collect();
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $groups = collect();

        if ($user->can('sales.view')) {
            $groups->push($this->group('Clients', route('customers.index', ['q' => $term]),
                Customer::query()->where(fn (Builder $q) => $this->match($q, ['name', 'code', 'contact_name', 'phone', 'email', 'tax_id'], $like))
                    ->orderBy('name')->limit($limit)->get(),
                fn (Customer $c) => [$c->name, trim($c->code.' · '.($c->phone ?? '').' · '.($c->city ?? ''), ' ·'), route('customers.show', $c)]));

            $groups->push($this->group('Devis et commandes', null,
                Sale::query()->with('customer')->where(fn (Builder $q) => $this->match($q, ['number', 'customer_reference'], $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like)))
                    ->latest('issued_on')->latest('id')->limit($limit)->get(),
                fn (Sale $s) => [
                    $s->number.' — '.($s->customer?->name ?? 'Client comptoir'),
                    ($s->isQuote() ? 'Devis' : 'Commande').' · '.$s->status->label().' · '.Format::money($s->total).' · '.Format::date($s->issued_on),
                    route($s->isQuote() ? 'sales.quotes.show' : 'sales.orders.show', $s),
                ]));
        }

        if ($user->can('purchases.view')) {
            $groups->push($this->group('Fournisseurs', route('suppliers.index', ['q' => $term]),
                Supplier::query()->where(fn (Builder $q) => $this->match($q, ['name', 'code', 'contact_name', 'phone', 'email', 'tax_id'], $like))
                    ->orderBy('name')->limit($limit)->get(),
                fn (Supplier $s) => [$s->name, trim($s->code.' · '.($s->phone ?? '').' · '.($s->city ?? ''), ' ·'), route('suppliers.show', $s)]));

            $groups->push($this->group('Commandes fournisseurs', null,
                PurchaseOrder::query()->with('supplier')->where(fn (Builder $q) => $this->match($q, ['number', 'supplier_reference'], $like)
                    ->orWhereHas('supplier', fn (Builder $c) => $c->where('name', 'like', $like)))
                    ->latest('ordered_on')->latest('id')->limit($limit)->get(),
                fn (PurchaseOrder $o) => [
                    $o->number.' — '.$o->supplier?->name,
                    $o->status->label().' · '.Format::money($o->total).' · '.Format::date($o->ordered_on),
                    route('purchases.orders.show', $o),
                ]));
        }

        if ($user->can('products.view')) {
            $groups->push($this->group('Produits', route('products.index', ['q' => $term]),
                Product::query()->where(fn (Builder $q) => $this->match($q, ['name', 'sku'], $like)->orWhere('barcode', $term))
                    ->orderBy('name')->limit($limit)->get(),
                fn (Product $p) => [$p->name, trim(($p->sku ?? '').' · '.Format::money($p->sale_price), ' ·'), route('products.show', $p)]));
        }

        $invoiceKinds = array_values(array_filter([
            $user->can('sales.view') ? ['customer_invoice', 'customer_credit_note'] : null,
            $user->can('purchases.view') ? ['supplier_invoice'] : null,
        ]));
        if ($invoiceKinds !== []) {
            $groups->push($this->group('Factures', null,
                Invoice::query()->with(['customer', 'supplier'])->whereIn('kind', array_merge(...$invoiceKinds))
                    ->where(fn (Builder $q) => $this->match($q, ['number', 'reference'], $like)
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like))
                        ->orWhereHas('supplier', fn (Builder $c) => $c->where('name', 'like', $like)))
                    ->latest('issued_on')->latest('id')->limit($limit)->get(),
                fn (Invoice $i) => [
                    ($i->number ?? 'Brouillon').' — '.($i->customer?->name ?? $i->supplier?->name ?? ''),
                    $i->kind->label().' · '.$i->status->label().' · '.Format::money($i->total).' · '.Format::date($i->issued_on),
                    route($i->kind->routePrefix().'.show', $i),
                ]));
        }

        if ($user->can('finance.view')) {
            $groups->push($this->group('Paiements', null,
                Payment::query()->with(['customer', 'supplier'])->where(fn (Builder $q) => $this->match($q, ['number', 'reference', 'payee'], $like))
                    ->latest('paid_on')->latest('id')->limit($limit)->get(),
                fn (Payment $p) => [
                    $p->number.' — '.($p->customer?->name ?? $p->supplier?->name ?? $p->payee ?? ''),
                    Format::money($p->amount, $p->currency).' · '.Format::date($p->paid_on),
                    route('finance.payments.show', $p),
                ]));
        }

        if ($user->can('hr.view')) {
            $groups->push($this->group('Personnel', route('hr.employees.index', ['q' => $term]),
                Employee::query()->search($term)->orderBy('last_name')->limit($limit)->get(),
                fn (Employee $e) => [$e->fullName(), trim($e->code.' · '.($e->job_title ?? ''), ' ·'), route('hr.employees.show', $e)]));
        }

        return $groups->filter(fn (array $group) => $group['items'] !== [])->values();
    }

    /** @param list<string> $columns */
    private function match(Builder $query, array $columns, string $like): Builder
    {
        foreach ($columns as $i => $column) {
            $i === 0 ? $query->where($column, 'like', $like) : $query->orWhere($column, 'like', $like);
        }

        return $query;
    }

    /**
     * @param  callable(mixed): array{0: string, 1: string, 2: string}  $map
     * @return array{label: string, more: string|null, items: list<array{title: string, subtitle: string, url: string}>}
     */
    private function group(string $label, ?string $more, Collection $records, callable $map): array
    {
        return [
            'label' => $label,
            'more' => $more,
            'items' => $records->map(function ($record) use ($map) {
                [$title, $subtitle, $url] = $map($record);

                return ['title' => $title, 'subtitle' => $subtitle, 'url' => $url];
            })->all(),
        ];
    }
}
