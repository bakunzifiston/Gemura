<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * The data-health page only reports: it never assigns an owner or a role.
 */
class DataHealthTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    public function test_it_lists_mccs_without_a_manager_and_changes_nothing(): void
    {
        $account = $this->makeAccount(['name' => 'Ownerless Dairy MCC']);
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['account_type' => 'mcc']);
        $this->enroll($user, $account, $this->makeRole('suprole', ['farms.view']));
        $lonely = $this->makeUser();
        $staff = $this->platformUser(['platform.accounts.view']);
        $roleBefore = DB::table('user_accounts')->where('account_id', $account->id)->value('platform_role_id');

        $this->actingAs($staff)->get('/platform/data-health')->assertOk()
            ->assertSee('Ownerless Dairy MCC')->assertSee(__('admin.health.users_no_account'));

        $this->assertSame($roleBefore, DB::table('user_accounts')->where('account_id', $account->id)->value('platform_role_id'));
        $this->assertDatabaseMissing('user_accounts', ['user_id' => $lonely->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform.data_health_viewed']);
    }

    public function test_individual_accounts_are_not_listed_but_several_members_without_a_manager_are(): void
    {
        $role = $this->makeRole('suprole2', ['farms.view']);
        $solo = $this->makeAccount(['name' => 'Solo Farmer Account']);
        $soloUser = $this->makeUser();
        DB::table('users')->where('id', $soloUser->id)->update(['account_type' => 'farmer']);
        $this->enroll($soloUser, $solo, $role);

        $group = $this->makeAccount(['name' => 'Group Without Boss']);
        foreach ([1, 2] as $_) {
            $member = $this->makeUser();
            DB::table('users')->where('id', $member->id)->update(['account_type' => 'farmer']);
            $this->enroll($member, $group, $role);
        }

        $orphan = $this->makeAccount(['name' => 'Orphan With Data']);
        $recorder = $this->makeUser()->id;
        DB::table('milk_sales')->insert(['id' => (string) Str::uuid(), 'supplier_account_id' => $orphan->id, 'customer_account_id' => $solo->id, 'quantity' => '5.00', 'unit_price' => 400, 'recorded_by' => $recorder, 'status' => 'accepted', 'sale_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->actingAs($this->platformUser(['platform.accounts.view']))->get('/platform/data-health')->assertOk();
        $response->assertSee('Group Without Boss')->assertSee('Orphan With Data')->assertDontSee('Solo Farmer Account');
    }

    public function test_it_needs_the_accounts_permission(): void
    {
        $this->actingAs($this->platformUser(['platform.users.view']))->get('/platform/data-health')->assertForbidden();
    }
}
