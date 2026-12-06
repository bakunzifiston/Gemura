<?php

namespace Tests\Support;

use App\Models\Account;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;
use App\Models\MilkSale;
use App\Models\SupplierCustomer;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * An MCC (buyer), a farmer (supplier) and a stranger, each with realistic legacy-role permissions.
 */
trait BuildsDairyData
{
    use BuildsFarmData;

    protected const MCC_CODES = [
        'view_sales', 'create_sales', 'update_sales', 'view_suppliers', 'create_suppliers', 'update_suppliers',
        'view_collections', 'create_collections', 'update_collections',
        'mcc_view_operations', 'mcc_manage_operations', 'mcc_floor_operations', 'mcc_accept_manifests',
    ];

    protected const FARMER_CODES = [
        'view_sales', 'create_sales', 'update_sales', 'view_suppliers', 'mcc_view_own_operations', 'mcc_manage_own_operations',
        'milk_production.manage', 'animals.manage', 'farms.manage',
    ];

    /** @return array{0: Account, 1: User} */
    protected function dairyParty(string $name, array $codes): array
    {
        $account = $this->makeAccount(['name' => $name]);

        return [$account, $this->memberOf($account, $codes, 'role-'.strtolower($name))];
    }

    protected function relate(Account $mcc, Account $farmer, string $price = '450.00', string $status = 'active'): SupplierCustomer
    {
        return $this->unscoped(fn () => SupplierCustomer::create([
            'supplier_account_id' => $farmer->id, 'customer_account_id' => $mcc->id, 'price_per_liter' => $price, 'relationship_status' => $status,
        ]));
    }

    protected function saleBetween(Account $farmer, Account $mcc, User $recorder, array $overrides = []): MilkSale
    {
        return $this->unscoped(fn () => MilkSale::create(array_merge([
            'supplier_account_id' => $farmer->id, 'customer_account_id' => $mcc->id, 'quantity' => '100.00', 'unit_price' => '450.00',
            'sale_at' => now()->subHour(), 'recorded_by' => $recorder->id, 'status' => 'accepted', 'payment_status' => 'unpaid', 'amount_paid' => '0.00',
        ], $overrides)));
    }

    /**
     * An MCC, a route operator (umucunda) and two farmers, all suppliers of the MCC, with their users.
     *
     * @return array<string, mixed>
     */
    protected function mccWorld(): array
    {
        [$mcc, $mccUser] = $this->dairyParty('Nyagatare MCC', self::MCC_CODES);
        [$op, $opUser] = $this->dairyParty('Route Operator', self::FARMER_CODES);
        [$f1, $f1User] = $this->dairyParty('Farmer One', self::FARMER_CODES);
        [$f2, $f2User] = $this->dairyParty('Farmer Two', self::FARMER_CODES);
        [$outsider, $outsiderUser] = $this->dairyParty('Outsider', self::FARMER_CODES);

        foreach ([$op, $f1, $f2] as $supplier) {
            $this->relate($mcc, $supplier);
        }

        return compact('mcc', 'mccUser', 'op', 'opUser', 'f1', 'f1User', 'f2', 'f2User', 'outsider', 'outsiderUser');
    }

    protected function delivery(Account $mcc, Account $source, User $recorder, string $litres = '100.000', string $type = 'umucunda_a'): MccGateDelivery
    {
        return $this->unscoped(fn () => MccGateDelivery::create([
            'mcc_account_id' => $mcc->id, 'source_account_id' => $source->id, 'source_type' => $type, 'gate_volume_litres' => $litres,
            'arrived_at' => now()->subHour(), 'recorded_by_user_id' => $recorder->id,
        ]));
    }

    /**
     * @param  list<array{0: Account, 1: string, 2?: string}>  $lines  [farmer, litres, container]
     */
    protected function manifestFor(MccGateDelivery $delivery, array $lines, string $status = 'draft'): MccMilkManifest
    {
        return $this->unscoped(function () use ($delivery, $lines, $status) {
            $manifest = MccMilkManifest::create([
                'gate_delivery_id' => $delivery->id, 'mcc_account_id' => $delivery->mcc_account_id, 'umucunda_supplier_account_id' => $delivery->source_account_id,
                'manifest_ref' => 'MF-TEST-'.strtoupper(Str::random(6)), 'status' => $status,
            ]);

            foreach ($lines as $i => $line) {
                MccManifestLine::create(['manifest_id' => $manifest->id, 'farmer_supplier_account_id' => $line[0]->id, 'declared_litres' => $line[1], 'container_id' => $line[2] ?? 'C'.($i + 1)]);
            }

            return $manifest;
        });
    }

    protected function testOn(MccGateDelivery $delivery, string $outcome, ?MccManifestLine $line = null, ?string $cause = null): MccMilkTestResult
    {
        return $this->unscoped(fn () => MccMilkTestResult::create([
            'mcc_gate_delivery_id' => $delivery->id, 'manifest_line_id' => $line?->id, 'outcome' => $outcome,
            'rejection_cause' => $cause, 'tested_at' => now(), 'tested_by_user_id' => null,
        ]));
    }
}
