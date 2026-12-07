<?php

namespace App\Http\Controllers\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Crud\Definitions\MilkSaleResource;
use App\Crud\Presenter;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\MilkSale;
use App\Services\Dairy\Counterparties;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Records a milk sale from the active account's point of view: "I sold" or "I bought", and WHO the other account is.
 * Your own account is filled in for you, so there is no supplier/customer pair to get wrong.
 */
class MilkSaleCreateController extends Controller
{
    private const FIELDS = ['sale_at', 'quantity', 'unit_price', 'notes', 'milk_production_id', 'mcc_gate_delivery_id', 'mcc_manifest_line_id'];

    public function __construct(private readonly Presenter $presenter) {}

    public function create(Request $request, ActiveAccountContext $context): View
    {
        Gate::authorize('create', MilkSale::class);
        $active = $context->requireAccountId();
        $suppliers = Counterparties::suppliersOf($active);
        $customers = Counterparties::customersOf($active);
        $prefill = $request->only(['quantity', 'mcc_gate_delivery_id']) + ['other_account_id' => $request->query('other_account_id')];
        $direction = $request->query('direction', old('direction'));
        $direction = in_array($direction, ['sold', 'bought'], true) ? $direction : ($suppliers !== [] && $customers === [] ? 'bought' : 'sold');

        return $this->render($direction, $suppliers, $customers, $prefill);
    }

    public function store(Request $request, ActiveAccountContext $context): RedirectResponse
    {
        Gate::authorize('create', MilkSale::class);
        $active = $context->requireAccountId();
        $request->validate(['direction' => ['required', 'in:sold,bought'], 'other_account_id' => ['required', 'uuid']]);

        $sold = $request->input('direction') === 'sold';
        $allowed = $sold ? Counterparties::customersOf($active) : Counterparties::suppliersOf($active);

        if (! in_array($request->input('other_account_id'), $allowed, true)) {
            throw ValidationException::withMessages(['other_account_id' => __('resources.errors.no_relationship')]);
        }

        $resource = app(MilkSaleResource::class);
        $ids = $sold ? ['supplier_account_id' => $active, 'customer_account_id' => $request->input('other_account_id')] : ['supplier_account_id' => $request->input('other_account_id'), 'customer_account_id' => $active];
        $data = Validator::make(array_merge($request->only(self::FIELDS), $ids), $resource->rules())->validate();

        $sale = $resource->service()->create($resource, $data, $request->user());

        return redirect()->route('milk-sales.show', $sale->getKey())->with('status', __('crud.messages.created'));
    }

    /** @param  list<string>  $suppliers  @param  list<string>  $customers */
    private function render(string $direction, array $suppliers, array $customers, array $prefill = []): View
    {
        $active = app(ActiveAccountContext::class)->requireAccountId();
        $ids = $direction === 'sold' ? $customers : $suppliers;
        $prices = DB::table('suppliers_customers')->where('relationship_status', 'active')
            ->when($direction === 'sold', fn ($q) => $q->where('supplier_account_id', $active)->whereIn('customer_account_id', $ids)->pluck('price_per_liter', 'customer_account_id'), fn ($q) => $q->where('customer_account_id', $active)->whereIn('supplier_account_id', $ids)->pluck('price_per_liter', 'supplier_account_id'));
        $resource = app(MilkSaleResource::class);

        return view('dairy.sale-new', [
            'resource' => $resource, 'presenter' => $this->presenter, 'direction' => $direction, 'prefill' => $prefill, 'hasAny' => $suppliers !== [] || $customers !== [],
            'accounts' => Account::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']), 'prices' => $prices,
            'fields' => collect($resource->formFields(null))->filter(fn ($f) => in_array($f->key, self::FIELDS, true))->keyBy('key'),
        ]);
    }
}
