<?php

namespace App\Http\Controllers\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Crud\Definitions\SupplierCustomerResource;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\PlatformRole;
use App\Models\SupplierCustomer;
use App\Services\Dairy\AccountFinder;
use App\Services\Dairy\SupplierCustomerService;
use App\Services\Dairy\SupplierRegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Adds a supplier or a customer to the active account: find the account, agree the price, link. */
class RelationshipController extends Controller
{
    public function add(): View
    {
        Gate::authorize('create', SupplierCustomer::class);

        return view('dairy.relationship-add', ['results' => null, 'term' => '', 'direction' => 'supplier']);
    }

    public function find(Request $request, AccountFinder $finder, ActiveAccountContext $context): View
    {
        Gate::authorize('create', SupplierCustomer::class);
        $data = $request->validate(['term' => ['required', 'string', 'min:3', 'max:100'], 'direction' => ['required', 'in:supplier,customer']]);
        Gate::authorize('register', [SupplierCustomer::class, $data['direction']]);

        return view('dairy.relationship-add', ['results' => $finder->find($data['term'], $context->requireAccountId()), 'term' => $data['term'], 'direction' => $data['direction']]);
    }

    public function store(Request $request, SupplierCustomerService $service): RedirectResponse
    {
        Gate::authorize('create', SupplierCustomer::class);
        $data = $request->validate([
            'account_id' => ['required', 'uuid'], 'direction' => ['required', 'in:supplier,customer'],
            'price_per_liter' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'average_supply_quantity' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
        ]);
        Gate::authorize('register', [SupplierCustomer::class, $data['direction']]);

        $other = Account::query()->find($data['account_id']);
        abort_if($other === null, 404);

        $service->register($request->user(), $other, $data['direction'], (string) $data['price_per_liter'], isset($data['average_supply_quantity']) ? (string) $data['average_supply_quantity'] : null);

        return redirect()->route('supplier-relationships.index')->with('status', __('dairy.relationship.added'));
    }

    /** The "new supplier" form: enter the person's details and the agreed price. */
    public function newSupplier(): View
    {
        Gate::authorize('create', SupplierCustomer::class);
        Gate::authorize('register', [SupplierCustomer::class, 'supplier']);

        return view('dairy.supplier-new', [
            'roles' => Gate::allows('account.members.assign_roles') && Gate::allows('account.can', 'members.create')
                ? PlatformRole::query()->where('is_active', true)->where('is_assignable', true)->where('is_system', false)->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function storeSupplier(Request $request, SupplierRegistrationService $registration): RedirectResponse
    {
        Gate::authorize('create', SupplierCustomer::class);
        Gate::authorize('register', [SupplierCustomer::class, 'supplier']);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[+0-9 ()\-]{9,20}$/'], 'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['required', 'string', 'regex:/^[A-Za-z0-9 \-]{5,20}$/'], 'address' => ['nullable', 'string', 'max:255'],
            'price_per_liter' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'cooperative_member' => ['sometimes', 'boolean'],
            'mcc_staff_access' => ['sometimes', 'boolean'], 'mcc_staff_role_id' => ['nullable', 'required_if:mcc_staff_access,1', 'uuid'],
            'bank_name' => ['nullable', 'string', 'max:100'], 'bank_account_number' => ['nullable', 'string', 'regex:/^[0-9\- ]{6,30}$/'],
        ]);

        $registration->register($request->user(), [
            'first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null,
            'national_id' => $data['national_id'], 'address' => $data['address'] ?? null, 'price_per_liter' => (string) $data['price_per_liter'],
            'cooperative_member' => (bool) ($data['cooperative_member'] ?? false), 'bank_name' => $data['bank_name'] ?? null, 'bank_account_number' => $data['bank_account_number'] ?? null,
            'mcc_staff_role_id' => ($data['mcc_staff_access'] ?? false) ? ($data['mcc_staff_role_id'] ?? null) : null,
        ]);

        return redirect()->route('supplier-relationships.index')->with('status', __('dairy.supplier_new.created'));
    }

    public function newCustomer(): View
    {
        Gate::authorize('create', SupplierCustomer::class);
        Gate::authorize('register', [SupplierCustomer::class, 'customer']);

        return view('dairy.customer-new', ['types' => SupplierRegistrationService::CUSTOMER_TYPES]);
    }

    public function storeCustomer(Request $request, SupplierRegistrationService $registration): RedirectResponse
    {
        Gate::authorize('create', SupplierCustomer::class);
        Gate::authorize('register', [SupplierCustomer::class, 'customer']);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[+0-9 ()\\-]{9,20}$/'], 'email' => ['nullable', 'email', 'max:255'],
            'type' => ['nullable', 'in:'.implode(',', SupplierRegistrationService::CUSTOMER_TYPES)],
            'price_per_liter' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'national_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9 \\-]{5,20}$/'], 'address' => ['nullable', 'string', 'max:255'],
        ]);

        $registration->register($request->user(), $data, 'customer');

        return redirect()->route('supplier-relationships.index')->with('status', __('dairy.customer_new.created'));
    }

    /** The list's "add" button: the first form the user is allowed to use. */
    public function start(): RedirectResponse
    {
        Gate::authorize('create', SupplierCustomer::class);

        return match (true) {
            Gate::allows('register', [SupplierCustomer::class, 'supplier']) => redirect()->route('supplier-relationships.new'),
            Gate::allows('register', [SupplierCustomer::class, 'customer']) => redirect()->route('supplier-relationships.new-customer'),
            default => redirect()->route('supplier-relationships.add'),
        };
    }

    /** The full edit page of a relationship: who the account is, the personal details (when managed here) and the terms. */
    public function details(string $relationship, SupplierRegistrationService $registration, ActiveAccountContext $context): View
    {
        $record = SupplierCustomer::query()->with(['supplierAccount', 'customerAccount'])->findOrFail($relationship);
        Gate::authorize('update', $record);
        $active = $context->requireAccountId();
        $iAmCustomer = $record->customer_account_id === $active; // the other account is my SUPPLIER

        return view('dairy.relationship-edit', [
            'record' => $record, 'other' => $iAmCustomer ? $record->supplierAccount : $record->customerAccount, 'role' => $iAmCustomer ? 'supplier' : 'customer',
            'person' => $registration->managedPerson($record), 'canPrice' => $iAmCustomer, 'types' => SupplierRegistrationService::CUSTOMER_TYPES,
        ]);
    }

    public function updateDetails(Request $request, string $relationship, SupplierRegistrationService $registration, SupplierCustomerService $terms, ActiveAccountContext $context): RedirectResponse
    {
        $record = SupplierCustomer::query()->findOrFail($relationship);
        Gate::authorize('update', $record);
        $iAmCustomer = $record->customer_account_id === $context->requireAccountId();
        $managed = $registration->managedPerson($record) !== null;

        $rules = [
            'relationship_status' => ['required', 'in:active,inactive'],
            'price_per_liter' => [$iAmCustomer ? 'required' : 'prohibited', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'average_supply_quantity' => [$iAmCustomer ? 'nullable' : 'prohibited', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
        ];

        if ($managed) {
            $rules += [
                'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'max:20', 'regex:/^[+0-9 ()\\-]{9,20}$/'], 'email' => ['nullable', 'email', 'max:255'],
                'national_id' => [$iAmCustomer ? 'required' : 'nullable', 'string', 'regex:/^[A-Za-z0-9 \\-]{5,20}$/'], 'address' => ['nullable', 'string', 'max:255'],
                'cooperative_member' => ['sometimes', 'boolean'], 'type' => ['nullable', 'in:'.implode(',', SupplierRegistrationService::CUSTOMER_TYPES)],
                'bank_name' => ['nullable', 'string', 'max:100'], 'bank_account_number' => ['nullable', 'string', 'regex:/^[0-9\\- ]{6,30}$/'],
            ];
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($registration, $terms, $record, $data, $managed, $iAmCustomer, $request) {
            $termData = array_intersect_key($data, array_flip(['relationship_status', 'price_per_liter', 'average_supply_quantity']));

            if ($iAmCustomer && ! array_key_exists('average_supply_quantity', $termData)) {
                $termData['average_supply_quantity'] = $record->average_supply_quantity;
            }

            $terms->update(app(SupplierCustomerResource::class), $record, $termData, $request->user());

            if ($managed) {
                $registration->updateManaged($request->user(), $record, $data);
            }
        });

        return redirect()->route('supplier-relationships.show', $record)->with('status', __('crud.messages.updated'));
    }
}
