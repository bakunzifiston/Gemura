<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.accounts
 */
class Account extends Model
{
    use HasUuids;

    protected $table = 'accounts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'code',
        'name',
        'type',
        'parent_id',
        'status',
        'created_by',
        'updated_by',
        'bank_name',
        'bank_account_number',
        'operational_location_id',
        'operational_district_id',
        'regional_supervisor_user_id',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'type' => AccountType::class,
            'status' => AccountStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function operationalDistrict(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'operational_district_id', 'id');
    }

    public function operationalLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'operational_location_id', 'id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id', 'id');
    }

    public function regionalSupervisorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'regional_supervisor_user_id', 'id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    public function accountMemberships(): HasMany
    {
        return $this->hasMany(AccountMembership::class, 'account_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id', 'id');
    }

    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class, 'account_id', 'id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'account_id', 'id');
    }

    public function chargeApplications(): HasMany
    {
        return $this->hasMany(ChargeApplication::class, 'supplier_account_id', 'id');
    }

    public function chargeSuppliers(): HasMany
    {
        return $this->hasMany(ChargeSupplier::class, 'supplier_account_id', 'id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class, 'customer_account_id', 'id');
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, 'account_id', 'id');
    }

    public function inventorySales(): HasMany
    {
        return $this->hasMany(InventorySale::class, 'buyer_account_id', 'id');
    }

    public function loansByBorrowerAccount(): HasMany
    {
        return $this->hasMany(Loan::class, 'borrower_account_id', 'id');
    }

    public function loansByLenderAccount(): HasMany
    {
        return $this->hasMany(Loan::class, 'lender_account_id', 'id');
    }

    public function mccCoolingTankProfiles(): HasMany
    {
        return $this->hasMany(MccCoolingTankProfile::class, 'account_id', 'id');
    }

    public function mccCreditEventsByFarmerAccount(): HasMany
    {
        return $this->hasMany(MccCreditEvent::class, 'farmer_account_id', 'id');
    }

    public function mccCreditEventsByMccAccount(): HasMany
    {
        return $this->hasMany(MccCreditEvent::class, 'mcc_account_id', 'id');
    }

    public function mccFacilitySnapshots(): HasMany
    {
        return $this->hasMany(MccFacilitySnapshot::class, 'account_id', 'id');
    }

    public function mccGateDeliveriesByMccAccount(): HasMany
    {
        return $this->hasMany(MccGateDelivery::class, 'mcc_account_id', 'id');
    }

    public function mccGateDeliveriesBySourceAccount(): HasMany
    {
        return $this->hasMany(MccGateDelivery::class, 'source_account_id', 'id');
    }

    public function mccManifestLines(): HasMany
    {
        return $this->hasMany(MccManifestLine::class, 'farmer_supplier_account_id', 'id');
    }

    public function mccMilkManifestsByMccAccount(): HasMany
    {
        return $this->hasMany(MccMilkManifest::class, 'mcc_account_id', 'id');
    }

    public function mccMilkManifestsByUmucundaSupplierAccount(): HasMany
    {
        return $this->hasMany(MccMilkManifest::class, 'umucunda_supplier_account_id', 'id');
    }

    public function mccOnboardingSubmissions(): HasMany
    {
        return $this->hasMany(MccOnboardingSubmission::class, 'linked_account_id', 'id');
    }

    public function mccOperationalProfiles(): HasMany
    {
        return $this->hasMany(MccOperationalProfile::class, 'account_id', 'id');
    }

    public function mccStaffShifts(): HasMany
    {
        return $this->hasMany(MccStaffShift::class, 'mcc_account_id', 'id');
    }

    public function milkProductions(): HasMany
    {
        return $this->hasMany(MilkProduction::class, 'account_id', 'id');
    }

    public function milkSalesByCustomerAccount(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'customer_account_id', 'id');
    }

    public function milkSalesBySupplierAccount(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'supplier_account_id', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'account_id', 'id');
    }

    public function payrollPayslips(): HasMany
    {
        return $this->hasMany(PayrollPayslip::class, 'supplier_account_id', 'id');
    }

    public function payrollRuns(): HasMany
    {
        return $this->hasMany(PayrollRun::class, 'account_id', 'id');
    }

    public function payrollSuppliers(): HasMany
    {
        return $this->hasMany(PayrollSupplier::class, 'supplier_account_id', 'id');
    }

    public function pigBatches(): HasMany
    {
        return $this->hasMany(PigBatch::class, 'account_id', 'id');
    }

    public function pigFarrowings(): HasMany
    {
        return $this->hasMany(PigFarrowing::class, 'account_id', 'id');
    }

    public function poultryFlocks(): HasMany
    {
        return $this->hasMany(PoultryFlock::class, 'account_id', 'id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'account_id', 'id');
    }

    public function supplierTransfers(): HasMany
    {
        return $this->hasMany(SupplierTransfer::class, 'mcc_account_id', 'id');
    }

    public function suppliersCustomersByCustomerAccount(): HasMany
    {
        return $this->hasMany(SupplierCustomer::class, 'customer_account_id', 'id');
    }

    public function suppliersCustomersBySupplierAccount(): HasMany
    {
        return $this->hasMany(SupplierCustomer::class, 'supplier_account_id', 'id');
    }

    public function userAccountsByAccount(): HasMany
    {
        return $this->hasMany(UserAccount::class, 'account_id', 'id');
    }

    public function userAccountsByLinkedUmucundaSupplierAccount(): HasMany
    {
        return $this->hasMany(UserAccount::class, 'linked_umucunda_supplier_account_id', 'id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'default_account_id', 'id');
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class, 'account_id', 'id');
    }

    /**
     * Milk collection centres: a tenant account that has an MCC manager, an MCC operational profile or gate deliveries.
     *
     * @param  Builder<Account>  $query
     */
    /**
     * Inactive collection centres. Deactivating an account leaves it with no active members, so the usual
     * evidence is gone: accept an MCC member of any status, or an account that never had a member at all
     * (nothing says it is not an MCC, so it is listed rather than hidden).
     */
    public function scopeInactiveCollectionCentres(Builder $query): Builder
    {
        return $query->where('accounts.type', AccountType::Tenant)->where('accounts.status', AccountStatus::Inactive)->where(fn ($q) => $q
            ->whereExists(fn ($s) => $s->from('user_accounts as ua')->join('users as u', 'u.id', '=', 'ua.user_id')->whereColumn('ua.account_id', 'accounts.id')->where('u.account_type', 'mcc'))
            ->orWhereExists(fn ($s) => $s->from('mcc_operational_profiles as o')->whereColumn('o.account_id', 'accounts.id'))
            ->orWhereExists(fn ($s) => $s->from('mcc_gate_deliveries as g')->whereColumn('g.mcc_account_id', 'accounts.id'))
            ->orWhereExists(fn ($s) => $s->from('mcc_onboarding_submissions as m')->whereColumn('m.linked_account_id', 'accounts.id'))
            ->orWhereNotExists(fn ($s) => $s->from('user_accounts as ua')->whereColumn('ua.account_id', 'accounts.id')));
    }

    public function scopeCollectionCentres(Builder $query): Builder
    {
        return $query->where('accounts.type', AccountType::Tenant)->where(fn ($q) => $q
            ->whereExists(fn ($s) => $s->from('user_accounts as ua')->join('users as u', 'u.id', '=', 'ua.user_id')->whereColumn('ua.account_id', 'accounts.id')->where('ua.status', 'active')->where('u.account_type', 'mcc'))
            ->orWhereExists(fn ($s) => $s->from('mcc_operational_profiles as o')->whereColumn('o.account_id', 'accounts.id'))
            ->orWhereExists(fn ($s) => $s->from('mcc_gate_deliveries as g')->whereColumn('g.mcc_account_id', 'accounts.id'))
            ->orWhereExists(fn ($s) => $s->from('mcc_onboarding_submissions as m')->whereColumn('m.linked_account_id', 'accounts.id')->where('m.review_status', 'approved')));
    }
}
