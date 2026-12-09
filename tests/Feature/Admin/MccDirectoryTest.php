<?php

namespace Tests\Feature\Admin;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\MccOnboardingSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Platform "Directory": the MCCs, and the inactive MCCs, as filtered views of the account directory.
 */
class MccDirectoryTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function mcc(string $name, string $status): void
    {
        $account = $this->makeAccount(['name' => $name]);
        DB::table('accounts')->where('id', $account->id)->update(['status' => $status]);
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['account_type' => 'mcc']);
        $this->enroll($user, $account, $this->makeRole('mgr'.$name, ['mcc_view_operations']));
    }

    public function test_the_directory_lists_active_and_inactive_mccs_separately_and_not_other_accounts(): void
    {
        $this->mcc('Active Dairy MCC', 'active');
        $this->mcc('Closed Dairy MCC', 'inactive');
        $farm = $this->makeAccount(['name' => 'Plain Farm']);
        $farmUser = $this->makeUser();
        DB::table('users')->where('id', $farmUser->id)->update(['account_type' => 'farmer']);
        $this->enroll($farmUser, $farm, $this->makeRole('farmrole', ['farms.view']));
        $staff = $this->platformUser(['platform.accounts.view']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertOk()->assertSee('Active Dairy MCC')->assertDontSee('Closed Dairy MCC')->assertDontSee('Plain Farm');
        $this->actingAs($staff)->get('/platform/accounts?directory=mcc_inactive')->assertOk()->assertSee('Closed Dairy MCC')->assertDontSee('Active Dairy MCC')->assertDontSee('Plain Farm');
        $this->actingAs($staff)->get('/platform/accounts')->assertOk()->assertSee('Plain Farm');
        $this->actingAs($staff)->get('/platform/accounts?directory=nonsense')->assertSessionHasErrors('directory');
    }

    public function test_the_directory_shows_counts_and_litres_per_mcc_and_exports_them_as_csv(): void
    {
        $this->mcc('Count Dairy MCC', 'active');
        $mcc = Account::query()->where('name', 'Count Dairy MCC')->firstOrFail();
        $farm = $this->makeAccount(['name' => 'Supplying Farm']);
        $buyer = $this->makeAccount(['name' => 'Buying Shop']);
        $now = now();
        DB::table('suppliers_customers')->insert([
            ['id' => (string) Str::uuid(), 'supplier_account_id' => $farm->id, 'customer_account_id' => $mcc->id, 'price_per_liter' => 400, 'relationship_status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => (string) Str::uuid(), 'supplier_account_id' => $mcc->id, 'customer_account_id' => $buyer->id, 'price_per_liter' => 500, 'relationship_status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ]);
        $recorder = $this->makeUser()->id;
        $sale = fn (string $from, string $to, string $qty, string $status) => DB::table('milk_sales')->insert(['id' => (string) Str::uuid(), 'supplier_account_id' => $from, 'customer_account_id' => $to, 'quantity' => $qty, 'unit_price' => 400, 'recorded_by' => $recorder, 'status' => $status, 'sale_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        $sale($farm->id, $mcc->id, '120.00', 'accepted');
        $sale($farm->id, $mcc->id, '999.00', 'rejected');
        $sale($mcc->id, $buyer->id, '75.00', 'accepted');
        $staff = $this->platformUser(['platform.accounts.view']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc&per_page=10')->assertOk()->assertSee('1 MCCs found')->assertSeeInOrder(['Count Dairy MCC', '120', '75'])->assertDontSee('999');

        $csv = $this->actingAs($staff)->get('/platform/accounts?directory=mcc&export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Count Dairy MCC', $csv);
        $this->assertStringContainsString(',1,1,1,75,120,', $csv);
        $this->actingAs($staff)->get('/platform/accounts?directory=mcc&per_page=7')->assertSessionHasErrors('per_page');
    }

    public function test_inactive_mccs_include_deactivated_accounts_whose_members_are_gone_but_not_inactive_farms(): void
    {
        DB::table('accounts')->where('id', $this->makeAccount(['name' => 'Memberless Shell'])->id)->update(['status' => 'inactive']);
        $closedFarm = $this->makeAccount(['name' => 'Closed Farm']);
        DB::table('accounts')->where('id', $closedFarm->id)->update(['status' => 'inactive']);
        $farmUser = $this->makeUser();
        DB::table('users')->where('id', $farmUser->id)->update(['account_type' => 'farmer']);
        $this->enroll($farmUser, $closedFarm, $this->makeRole('farmrole2', ['farms.view']));
        $staff = $this->platformUser(['platform.accounts.view']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc_inactive')->assertOk()->assertSee('Memberless Shell')->assertDontSee('Closed Farm');
    }

    public function test_an_mcc_page_shows_its_analysis_only_with_the_analytics_permission(): void
    {
        $this->mcc('Analysis Dairy MCC', 'active');
        $mcc = Account::query()->where('name', 'Analysis Dairy MCC')->firstOrFail();
        $farm = $this->makeAccount(['name' => 'Delivering Farm']);
        $recorder = $this->makeUser()->id;
        $when = now()->subDay();
        DB::table('milk_sales')->insert(['id' => (string) Str::uuid(), 'supplier_account_id' => $farm->id, 'customer_account_id' => $mcc->id, 'quantity' => '321.00', 'unit_price' => 400, 'recorded_by' => $recorder, 'status' => 'accepted', 'sale_at' => $when, 'created_at' => $when, 'updated_at' => $when]);

        $analyst = $this->platformUser(['platform.accounts.view', 'platform.analytics.view']);
        $this->actingAs($analyst)->get('/platform/accounts/'.$mcc->id.'?month='.$when->format('Y-m'))->assertOk()->assertSee(__('dashboard.mcc.title'))->assertSee('321')->assertSee('data-chart', false)->assertDontSee('Delivering Farm');
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform.mcc_analytics_viewed', 'entity_id' => $mcc->id]);

        $plain = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($plain)->get('/platform/accounts/'.$mcc->id)->assertOk()->assertDontSee(__('dashboard.mcc.title'));
        $this->actingAs($analyst)->get('/platform/accounts/'.$farm->id)->assertOk()->assertDontSee(__('dashboard.mcc.title'));
    }

    public function test_the_district_column_falls_back_to_the_onboarding_record_and_the_member_profile(): void
    {
        $this->mcc('Onboarded Dairy MCC', 'active');
        $this->mcc('Profile Dairy MCC', 'active');
        $this->mcc('Unknown Dairy MCC', 'active');
        $onboarded = Account::query()->where('name', 'Onboarded Dairy MCC')->firstOrFail();
        MccOnboardingSubmission::create(['submission_code' => 'MCC-D1', 'business_name' => 'Onboarded Dairy MCC', 'manager_first_name' => 'A', 'manager_last_name' => 'B', 'manager_phone' => '0788111111', 'manager_id_number' => '1199880011111111', 'final_decision' => 'Pass', 'location_district_id' => 'Gicumbi', 'section_payload' => [], 'linked_account_id' => $onboarded->id]);
        $profile = Account::query()->where('name', 'Profile Dairy MCC')->firstOrFail();
        $member = DB::table('user_accounts')->where('account_id', $profile->id)->value('user_id');
        DB::table('users')->where('id', $member)->update(['district' => 'Nyanza']);
        $staff = $this->platformUser(['platform.accounts.view']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertOk()->assertSeeInOrder(['Onboarded Dairy MCC', 'Gicumbi'])->assertSeeInOrder(['Profile Dairy MCC', 'Nyanza']);
    }

    public function test_every_mcc_can_be_edited_with_or_without_an_onboarding_record(): void
    {
        $this->mcc('No Record MCC', 'active');
        $account = Account::query()->where('name', 'No Record MCC')->firstOrFail();
        $district = (string) Str::uuid();
        DB::table('locations')->insert(['id' => $district, 'code' => 'D-T1', 'name' => 'Testdistrict', 'location_type' => 'DISTRICT']);
        $staff = $this->platformUser(['platform.accounts.view', 'platform.accounts.manage']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertOk()->assertSee('/platform/accounts/'.$account->id.'/edit', false);
        $this->actingAs($staff)->get('/platform/accounts/'.$account->id.'/edit')->assertOk()->assertSee('Testdistrict');
        $this->actingAs($staff)->put('/platform/accounts/'.$account->id, ['name' => 'Renamed MCC', 'operational_district_id' => $district])->assertRedirect();
        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'name' => 'Renamed MCC', 'operational_district_id' => $district]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform.account_edited', 'entity_id' => $account->id]);
        $this->actingAs($staff)->put('/platform/accounts/'.$account->id, ['name' => 'X', 'operational_district_id' => (string) Str::uuid()])->assertSessionHasErrors(['name', 'operational_district_id']);

        $viewer = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($viewer)->get('/platform/accounts/'.$account->id.'/edit')->assertForbidden();
    }

    public function test_an_mcc_approved_through_onboarding_is_listed_even_when_its_member_is_a_supplier(): void
    {
        $account = $this->makeAccount(['name' => 'Onboarded Coop']);
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['account_type' => 'supplier']);
        $this->enroll($user, $account, $this->makeRole('suprole', ['farms.view']));
        $staff = $this->platformUser(['platform.accounts.view']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertOk()->assertDontSee('Onboarded Coop');

        MccOnboardingSubmission::create(['submission_code' => 'MCC-A1', 'business_name' => 'Onboarded Coop', 'manager_first_name' => 'A', 'manager_last_name' => 'B', 'manager_phone' => '0788222222', 'manager_id_number' => '1199880022222222', 'final_decision' => 'Pass', 'section_payload' => [], 'linked_account_id' => $account->id, 'review_status' => 'approved']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertOk()->assertSee('Onboarded Coop');
    }

    public function test_demo_accounts_are_marked_in_the_directory(): void
    {
        $this->mcc('Demo Marked MCC', 'active');
        DB::table('accounts')->where('name', 'Demo Marked MCC')->update(['code' => 'DEMO-MCC']);
        $this->mcc('Real Marked MCC', 'active');
        $staff = $this->platformUser(['platform.accounts.view']);

        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertOk()->assertSeeInOrder(['Demo Marked MCC', __('admin.demo_record')])->assertSee('Real Marked MCC');
    }

    public function test_the_sidebar_has_the_directory_group_for_staff_only(): void
    {
        $staff = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($staff)->get('/platform/dashboard')->assertOk()->assertSee(__('nav.groups.directory'))->assertSee('directory=mcc_inactive', false);

        $other = $this->platformUser(['platform.users.view']);
        $this->actingAs($other)->get('/platform/users')->assertOk()->assertDontSee(__('nav.groups.directory'));
    }

    private function onboarded(): array
    {
        $this->makeRole('manager', ['mcc_view_operations'], ['slug' => 'manager']);
        $staff = $this->platformUser(['platform.accounts.view', 'platform.onboarding.review']);
        $sub = MccOnboardingSubmission::create([
            'submission_code' => 'MCC-9', 'business_name' => 'Gishari Dairy', 'manager_first_name' => 'Jean', 'manager_last_name' => 'Habimana', 'manager_phone' => '0788000000', 'manager_id_number' => '1199880012345678',
            'final_decision' => 'PASS', 'pass_count' => 7, 'review_status' => 'pending',
            'section_payload' => ['businessName' => 'Gishari Dairy', 'managerFirstName' => 'Jean', 'managerLastName' => 'Habimana', 'managerPhone' => '0788000000', 'managerIdNumber' => '1199880012345678', 'registrationNumber' => 'REG-77',
                'section2' => ['dailyMilkVolume' => '5800', 'coolingTanks' => [['tankNumber' => 'Tank 1', 'capacityLitres' => '3000', 'yearOrAge' => '2', 'condition' => 'Good']], 'powerSupplySelections' => ['Solar power system'], 'legacyOnlyKey' => 'keep-me'],
                'section6' => ['mainBuyerName' => 'Inyange'], 'section7' => ['assessment' => ['amlClear' => 'pass'], 'notes' => ['amlClear' => 'old note']]],
        ]);
        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'approved'])->assertSessionHasNoErrors();

        return [$staff, $sub->fresh()];
    }

    public function test_the_mcc_page_shows_everything_onboarded_with_the_id_masked_and_an_edit_link(): void
    {
        [$staff, $sub] = $this->onboarded();

        $this->actingAs($staff)->get('/platform/accounts/'.$sub->linked_account_id)->assertOk()
            ->assertSee('REG-77')->assertSee('Inyange')->assertSee('5800')->assertSee('Tank 1 — 3000 L')->assertSee('Solar power system')
            ->assertDontSee('1199880012345678')->assertSee('678')->assertSee(route('platform.onboarding.edit', $sub->id), false);
        $this->actingAs($staff)->get('/platform/accounts?directory=mcc')->assertSee(route('platform.onboarding.edit', $sub->id), false);
        $this->actingAs($staff)->get("/platform/onboarding/{$sub->id}")->assertOk()->assertSee('REG-77')->assertSee('Inyange');

        $onlyAccounts = $this->platformUser(['platform.accounts.view']);
        $this->actingAs($onlyAccounts)->get('/platform/accounts/'.$sub->linked_account_id)->assertOk()->assertDontSee('REG-77');
        $this->actingAs($onlyAccounts)->get("/platform/onboarding/{$sub->id}/edit")->assertForbidden();
    }

    public function test_editing_changes_any_answer_keeps_what_the_form_does_not_carry_and_follows_into_the_account(): void
    {
        [$staff, $sub] = $this->onboarded();
        $page = $this->actingAs($staff)->get("/platform/onboarding/{$sub->id}/edit")->assertOk();
        $page->assertSee('REG-77')->assertDontSee('1199880012345678')->assertSee('••••••••••••', false);

        $this->actingAs($staff)->put("/platform/onboarding/{$sub->id}", [
            'top' => ['businessName' => 'Gishari Dairy Ltd', 'managerFirstName' => 'Jean', 'managerLastName' => 'Habimana', 'managerPhone' => '0788111222', 'managerIdNumber' => '', 'registrationNumber' => 'REG-88'],
            'section2' => ['dailyMilkVolume' => '6100', 'coolingTanks' => [['tankNumber' => 'Tank 1', 'capacityLitres' => '4000']], 'powerSupplySelections' => ['Solar power system', 'Nonsense']],
            'section7' => ['assessment' => ['amlClear' => 'fail'], 'notes' => 'checked on site'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $fresh = $sub->fresh();
        $this->assertSame(['Gishari Dairy Ltd', '0788111222', '1199880012345678'], [$fresh->business_name, $fresh->manager_phone, $fresh->manager_id_number], 'blank ID keeps the stored one');
        $this->assertSame('REG-88', $fresh->section_payload['registrationNumber']);
        $this->assertSame('6100', $fresh->section_payload['section2']['dailyMilkVolume']);
        $this->assertSame('4000', $fresh->section_payload['section2']['coolingTanks'][0]['capacityLitres']);
        $this->assertSame(['Solar power system'], $fresh->section_payload['section2']['powerSupplySelections']);
        $this->assertSame('keep-me', $fresh->section_payload['section2']['legacyOnlyKey']);
        $this->assertSame('old note', $fresh->section_payload['section7']['notes']['amlClear']);
        $this->assertSame('checked on site', $fresh->section_payload['section7']['notes']['reviewer']);
        $this->assertSame('Gishari Dairy Ltd', Account::query()->findOrFail($fresh->linked_account_id)->name);

        $log = AuditLog::query()->where('action', 'platform.onboarding_edited')->firstOrFail();
        $this->assertStringContainsString('registrationNumber', json_encode($log->metadata ?? $log->context ?? $log->getAttributes()));
        $this->assertStringNotContainsString('REG-88', json_encode($log->getAttributes()));

        $this->actingAs($staff)->put("/platform/onboarding/{$sub->id}", ['top' => ['businessName' => 'X', 'managerFirstName' => 'A', 'managerLastName' => 'B', 'managerPhone' => 'abc']])->assertSessionHasErrors('draft');
    }

    public function test_older_records_that_store_place_names_and_coordinates_open_and_keep_them_on_edit(): void
    {
        [$staff, $sub] = $this->onboarded();
        $payload = $sub->section_payload;
        $payload['section1Location'] = ['provinceId' => 'Eastern', 'districtId' => 'Bugesera', 'sectorId' => '', 'cellId' => '', 'villageId' => '', 'latitude' => '-1.94', 'longitude' => '30.09'];
        $sub->forceFill(['section_payload' => $payload, 'location_district_id' => 'Bugesera'])->save();

        $this->actingAs($staff)->get("/platform/onboarding/{$sub->id}")->assertOk()->assertSee('Eastern › Bugesera')->assertSee('-1.94');
        $this->actingAs($staff)->get('/platform/accounts/'.$sub->linked_account_id)->assertOk()->assertSee('Eastern › Bugesera');
        $this->actingAs($staff)->get("/platform/onboarding/{$sub->id}/edit")->assertOk()->assertSee('Eastern › Bugesera');

        $this->actingAs($staff)->put("/platform/onboarding/{$sub->id}", ['top' => ['businessName' => 'Gishari Dairy', 'managerFirstName' => 'Jean', 'managerLastName' => 'Habimana', 'managerPhone' => '0788000000']])->assertSessionHasNoErrors();
        $location = $sub->fresh()->section_payload['section1Location'];
        $this->assertSame(['Eastern', 'Bugesera'], [$location['provinceId'], $location['districtId']]);
    }
}
