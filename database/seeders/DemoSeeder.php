<?php

namespace Database\Seeders;

use App\Authorization\ActiveAccountContext;
use App\Authorization\PlatformBootstrapService;
use App\Models\Account;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\ChartOfAccount;
use App\Models\Farm;
use App\Models\FeedPost;
use App\Models\MccGateDelivery;
use App\Models\MilkProduction;
use App\Models\MilkSale;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlatformPermission;
use App\Models\PlatformRole;
use App\Models\Product;
use App\Models\Species;
use App\Models\SupplierCustomer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * SYNTHETIC demonstration data for LOCAL use only (php artisan db:seed --class=DemoSeeder).
 * Nothing here comes from production. Refuses to run anywhere but the "local" environment.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo#12345';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoSeeder only runs in the local environment.');
        }

        $this->roles();
        $this->call(RolePermissionGrantSeeder::class);
        $this->legacyGrants();

        app(ActiveAccountContext::class)->runUnscoped(function () {
            $this->platformAdmin();
            [$farm, $farmer] = $this->tenant('Demo Dairy Farm', 'DEMO-FARM', 'farmer@demo.test', 'Alice', 'Mukamana', 'demo_farm_owner');
            [$mcc, $mccUser] = $this->tenant('Demo Milk Collection Centre', 'DEMO-MCC', 'mcc@demo.test', 'Jean', 'Habimana', 'demo_mcc_manager');
            $this->farmData($farm, $farmer);
            $this->dairyData($farm, $mcc, $mccUser);
            $this->marketData($mcc, $mccUser);
            $this->chart();
            $this->activity($farm, $farmer, $mcc, $mccUser);
            FeedPost::query()->create(['user_id' => $farmer->id, 'content' => 'Welcome to the Gemura demo! #dairy #demo', 'hashtags' => '#dairy #demo', 'status' => 'active', 'created_by' => $farmer->id, 'updated_by' => $farmer->id]);
        });
    }

    private function roles(): void
    {
        foreach (array_keys(config('role_permissions.grants')) as $slug) {
            if (! PlatformRole::query()->where('slug', $slug)->exists()) {
                (new PlatformRole)->forceFill(['slug' => $slug, 'name' => Str::headline($slug), 'is_system' => false, 'is_assignable' => true, 'is_active' => true])->save();
            }
        }
    }

    /**
     * The production role catalogue also holds legacy codes (sales, suppliers, inventory, MCC). Two demo roles hold what a
     * dairy farmer, respectively a milk collection centre manager, would realistically hold.
     */
    private function legacyGrants(): void
    {
        $livestock = ['farms', 'animals', 'poultry', 'pigs', 'milk_production'];
        $sets = [
            'demo_farm_owner' => [
                ...array_map(fn ($m) => "{$m}.manage", $livestock), ...array_map(fn ($m) => "{$m}.export", $livestock),
                'accounting.manage', 'accounting.export', 'orders.manage', 'members.manage', 'members.assign_roles',
                'view_sales', 'create_sales', 'update_sales', 'mcc_view_own_operations', 'mcc_manage_own_operations',
            ],
            'demo_mcc_manager' => [
                'accounting.manage', 'accounting.export', 'accounting.reverse', 'payroll.manage', 'payroll.approve', 'payroll.export', 'loans.manage', 'wallets.manage', 'orders.manage', 'members.manage', 'members.assign_roles',
                'dashboard.view', 'view_sales', 'create_sales', 'update_sales', 'view_collections', 'create_collections', 'update_collections', 'view_suppliers', 'create_suppliers', 'update_suppliers', 'view_customers', 'create_customers', 'update_customers',
                'view_inventory', 'manage_inventory', 'view_analytics', 'mcc_view_operations', 'mcc_manage_operations', 'mcc_floor_operations', 'mcc_accept_manifests',
            ],
        ];

        foreach ($sets as $slug => $codes) {
            $role = PlatformRole::query()->where('slug', $slug)->first() ?? (new PlatformRole)->forceFill(['slug' => $slug, 'name' => Str::headline($slug), 'is_system' => false, 'is_assignable' => true, 'is_active' => true]);
            $role->save();

            foreach (array_unique($codes) as $code) {
                $permission = PlatformPermission::query()->firstOrCreate(['code' => $code], ['name' => $code]);
                DB::table('platform_role_permissions')->insertOrIgnore(['platform_role_id' => $role->id, 'platform_permission_id' => $permission->id]);
            }
        }
    }

    private function platformAdmin(): void
    {
        $service = app(PlatformBootstrapService::class);

        if (! $service->isBootstrapped()) {
            $service->bootstrap(['first_name' => 'Pat', 'last_name' => 'Admin', 'email' => 'admin@demo.test'], self::PASSWORD);
        }
    }

    /** @return array{0: Account, 1: User} */
    private function tenant(string $name, string $code, string $email, string $first, string $last, string $roleSlug): array
    {
        $account = Account::query()->firstOrCreate(['code' => $code], ['name' => $name, 'type' => 'tenant', 'status' => 'active']);
        $user = User::query()->where('email', $email)->first() ?? (function () use ($email, $first, $last) {
            $u = new User(['first_name' => $first, 'last_name' => $last, 'name' => "$first $last", 'email' => $email, 'phone' => '25078'.random_int(1000000, 9999999)]);
            $u->password_hash = Hash::make(self::PASSWORD);
            $u->save();

            return $u->refresh();
        })();
        $role = PlatformRole::query()->where('slug', $roleSlug)->firstOrFail();

        if (! DB::table('user_accounts')->where('user_id', $user->id)->where('account_id', $account->id)->exists()) {
            DB::table('account_memberships')->insert(['id' => (string) Str::uuid(), 'account_id' => $account->id, 'user_id' => $user->id, 'status' => 'active', 'member_since' => now(), 'updated_at' => now()]);
            DB::table('user_accounts')->insert(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'account_id' => $account->id, 'role' => $role->slug, 'platform_role_id' => $role->id, 'status' => 'active', 'created_at' => now()]);
        }

        return [$account, $user];
    }

    private function farmData(Account $farm, User $owner): void
    {
        // Reuse the existing species whatever the case of its code (recovered data uses lowercase `cattle`): never create a second "Cattle".
        $species = Species::query()->whereRaw('lower(code) = ?', ['cattle'])->first() ?? Species::query()->create(['code' => 'cattle', 'name' => 'Cattle', 'sort_order' => 10]);
        $breed = Breed::query()->firstOrCreate(['code' => 'FRIESIAN'], ['name' => 'Friesian', 'species_id' => $species->id]);
        Farm::query()->firstOrCreate(['account_id' => $farm->id, 'name' => 'Hillside Farm'], ['status' => 'active', 'location' => 'Nyagatare']);

        foreach (['Daisy' => 'RW-001', 'Bella' => 'RW-002', 'Rosa' => 'RW-003'] as $name => $tag) {
            $cow = Animal::query()->firstOrCreate(['account_id' => $farm->id, 'tag_number' => $tag], ['species_id' => $species->id, 'breed_id' => $breed->id, 'name' => $name, 'gender' => 'female', 'source' => 'purchased', 'date_of_birth' => '2021-03-01', 'status' => 'active']);

            for ($d = 29; $d >= 0; $d--) {
                MilkProduction::query()->firstOrCreate(['account_id' => $farm->id, 'animal_id' => $cow->id, 'production_date' => now()->subDays($d)->toDateString(), 'session' => 'morning'], ['quantity_litres' => random_int(80, 140) / 10]);
            }
        }
    }

    private function dairyData(Account $farm, Account $mcc, User $mccUser): void
    {
        SupplierCustomer::query()->firstOrCreate(['supplier_account_id' => $farm->id, 'customer_account_id' => $mcc->id], ['price_per_liter' => '450.00', 'relationship_status' => 'active']);

        if (! MilkSale::query()->where('supplier_account_id', $farm->id)->exists()) {
            foreach ([20, 14, 8, 3] as $i => $daysAgo) {
                MilkSale::query()->create(['supplier_account_id' => $farm->id, 'customer_account_id' => $mcc->id, 'quantity' => 150 + $i * 10, 'unit_price' => '450.00', 'sale_at' => now()->subDays($daysAgo), 'recorded_by' => $mccUser->id, 'status' => 'accepted', 'payment_status' => 'unpaid', 'amount_paid' => $i === 0 ? '67500.00' : '0.00']);
            }
        }
    }

    private function marketData(Account $mcc, User $user): void
    {
        foreach ([['Dairy meal 50kg', '28000.00', 40, 10], ['Mineral lick block', '6500.00', 3, 5], ['Milk can 20L', '15000.00', 12, 4]] as [$name, $price, $stock, $min]) {
            Product::query()->firstOrCreate(['account_id' => $mcc->id, 'name' => $name], ['price' => $price, 'stock_quantity' => $stock, 'min_stock_level' => $min, 'status' => 'active', 'is_listed_in_marketplace' => true, 'created_by' => $user->id]);
        }
    }

    /** Deliveries, orders and six months of journal entries, so charts and lists have something to show. */
    private function activity(Account $farm, User $farmer, Account $mcc, User $mccUser): void
    {
        if (! MccGateDelivery::query()->where('mcc_account_id', $mcc->id)->exists()) {
            for ($d = 24; $d >= 0; $d -= 2) {
                MccGateDelivery::query()->create(['mcc_account_id' => $mcc->id, 'source_type' => 'umucunda_a', 'source_account_id' => $farm->id, 'gate_volume_litres' => 180 + (($d * 37) % 90), 'arrived_at' => now()->subDays($d)->setTime(7, 30), 'recorded_by_user_id' => $mccUser->id]);
            }
        }

        $meal = Product::query()->where('account_id', $mcc->id)->where('name', 'Dairy meal 50kg')->first();

        if ($meal && ! Order::query()->where('account_id', $farm->id)->exists()) {
            foreach (['pending' => 2, 'delivered' => 5] as $status => $qty) {
                $order = (new Order)->forceFill(['account_id' => $farm->id, 'seller_id' => $mcc->id, 'customer_id' => $farmer->id, 'status' => $status, 'total_amount' => bcmul((string) $qty, '28000.00', 2), 'shipping_address' => 'Nyagatare, Eastern Province']);
                $order->save();
                (new OrderItem)->forceFill(['order_id' => $order->id, 'product_id' => $meal->id, 'quantity' => $qty, 'price' => '28000.00'])->save();
            }
        }

        $ids = ChartOfAccount::query()->pluck('id', 'code');

        foreach ([$farm, $mcc] as $account) {
            if (DB::table('accounting_transactions')->where('account_id', $account->id)->exists()) {
                continue;
            }

            for ($m = 5; $m >= 0; $m--) {
                $when = now()->startOfMonth()->subMonths($m)->addDays(9);
                $revenue = 400000 + (($m * 53000) % 160000);
                $expense = 150000 + (($m * 31000) % 90000);

                foreach ([['4000', '1000', $revenue, 'Milk sales'], ['1000', '5000', $expense, 'Feed purchase']] as [$dr, $cr, $amount, $text]) {
                    $id = (string) Str::uuid();
                    DB::table('accounting_transactions')->insert(['id' => $id, 'account_id' => $account->id, 'transaction_date' => $when, 'description' => $text, 'reference_number' => 'D-'.Str::upper(Str::random(8)), 'total_amount' => $amount]);
                    $revenueSide = $text === 'Milk sales';
                    DB::table('accounting_transaction_entries')->insert([
                        ['id' => (string) Str::uuid(), 'transaction_id' => $id, 'account_id' => $ids[$revenueSide ? '1000' : '5000'], 'debit_amount' => $amount, 'credit_amount' => 0],
                        ['id' => (string) Str::uuid(), 'transaction_id' => $id, 'account_id' => $ids[$revenueSide ? '4000' : '1000'], 'debit_amount' => 0, 'credit_amount' => $amount],
                    ]);
                }
            }
        }
    }

    private function chart(): void
    {
        foreach ([['1000', 'Cash', 'Asset'], ['1010', 'Bank', 'Asset'], ['2000', 'Payables', 'Liability'], ['3000', 'Owner capital', 'Equity'], ['4000', 'Milk sales', 'Revenue'], ['5000', 'Feed', 'Expense'], ['5100', 'Veterinary', 'Expense']] as [$code, $name, $type]) {
            ChartOfAccount::query()->firstOrCreate(['code' => $code], ['name' => $name, 'account_type' => $type, 'is_active' => true]);
        }
    }
}
