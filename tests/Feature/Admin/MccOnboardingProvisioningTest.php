<?php

namespace Tests\Feature\Admin;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\MccOnboardingSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Platform staff record a new MCC; approving it creates the account and gives its manager access.
 */
class MccOnboardingProvisioningTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function answers(): array
    {
        return [
            1 => ['top' => ['businessName' => 'Rwamagana Dairy', 'commonName' => 'RD', 'registrationNumber' => '101', 'ownershipStructure' => 'Farmer cooperative (registered)', 'operationalStatus' => 'Yes — fully operational', 'managerFirstName' => 'Aline', 'managerLastName' => 'Uwase', 'managerPhone' => '0788123456', 'managerIdNumber' => '1199980012345678', 'operatorDisability' => 'No'], 'section1Location' => $this->chain()],
            2 => ['section2' => ['coolingTanks' => [['tankNumber' => 'Tank 1', 'capacityLitres' => '3000', 'yearOrAge' => '2', 'condition' => 'Good']], 'dailyMilkVolume' => '2500', 'tankCapacitySufficiency' => 'Yes - sufficient', 'powerSupplySelections' => ['Mains electricity (RECO/REG)'], 'mobileConnectivity' => 'Strong 4G / LTE']],
            3 => ['section3' => ['totalFarmersSupplying' => '70', 'newFarmersLast3Months' => '2', 'averageDistanceKm' => '8', 'furthestFarmKm' => '15', 'milkTransportersCount' => '10', 'ownMilkTransportType' => 'Yes - insulated tank truck', 'eveningMilkPattern' => 'Yes - morning and evening']],
            4 => ['section4' => ['rejectionRatePercent' => '1', 'qualityTestsSelections' => ['Alcohol test'], 'testingEquipmentSelections' => ['Thermometer']]],
            5 => ['section5' => ['staffTotalIncludingManager' => '8', 'staffWomenCount' => '3', 'staffAged1835' => '5', 'staffWomen1835' => '2', 'staffWithDisability' => '0', 'coopMembersTotal' => '200', 'coopMembersWomen' => '50', 'coopMembersAged1835' => '40', 'coopMembersWomen1835' => '10']],
            6 => ['section6' => ['digitalDeviceAccess' => ['Smartphone'], 'recordSystem' => 'Paper only', 'staffTrainingStatus' => 'Yes - some trained', 'employmentContractsStatus' => 'Some have contracts', 'milkSalesDestinations' => ['Independent collector'], 'mainBuyerName' => 'Inyange', 'farmerPaymentMethods' => ['Bank transfer'], 'avgDaysDeliveryToPayment' => '15', 'averageAnnualRevenueRwf' => '680000000', 'digitalLedgerWillingness' => 'Yes - fully willing']],
            7 => ['section7' => ['assessment' => array_fill_keys(config('mcc_onboarding.assessment'), 'pass')]],
        ];
    }

    private function chain(): array
    {
        $ids = [];
        $parent = null;
        foreach (['provinceId' => 'PROVINCE', 'districtId' => 'DISTRICT', 'sectorId' => 'SECTOR', 'cellId' => 'CELL', 'villageId' => 'VILLAGE'] as $level => $type) {
            $ids[$level] = (string) Str::uuid();
            DB::table('locations')->insert(['id' => $ids[$level], 'code' => Str::random(12), 'name' => ucfirst($type).' x', 'location_type' => $type, 'parent_id' => $parent]);
            $parent = $ids[$level];
        }

        return $ids;
    }

    /** Walks the wizard step by step like a browser would; returns the last response. */
    private function fill(User $staff, ?array $answers = null)
    {
        $response = null;
        foreach ($answers ?? $this->answers() as $step => $input) {
            $response = $this->actingAs($staff)->post("/platform/onboarding/new/{$step}", $input + ['go' => 'next']);
        }

        return $response;
    }

    private function record(User $staff): MccOnboardingSubmission
    {
        $this->fill($staff)->assertSessionHasNoErrors();

        return MccOnboardingSubmission::query()->where('business_name', 'Rwamagana Dairy')->firstOrFail();
    }

    public function test_the_wizard_shows_steps_progress_and_keeps_the_draft_between_steps(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $this->actingAs($staff)->get('/platform/onboarding/new')->assertOk()->assertSee(__('mcc_wizard.step_of', ['step' => 1, 'total' => 7]))->assertSee('0/');
        $this->actingAs($staff)->get('/platform/onboarding/new/8')->assertNotFound();
        foreach (range(1, 7) as $n) {
            $this->actingAs($staff)->get("/platform/onboarding/new/{$n}")->assertOk();
            $this->actingAs($staff)->withSession(['locale' => 'rw'])->get("/platform/onboarding/new/{$n}")->assertOk();
        }

        $this->actingAs($staff)->post('/platform/onboarding/new/6', ['section6' => ['recordSystem' => 'Paper only', 'digitalDeviceAccess' => ['Smartphone', 'Fax'], 'staffTrainingStatus' => 'made up'], 'go' => 'next'])->assertRedirect('/platform/onboarding/new/7');
        $page = $this->actingAs($staff)->get('/platform/onboarding/new/6')->assertOk()->assertSee(__('mcc_wizard.clear'));
        $page->assertSee('Smartphone')->assertSee('Paper only');
        $this->assertSame(['Smartphone'], session('mcc_onboarding_draft')['section6']['digitalDeviceAccess'], 'unknown options are dropped');
        $this->assertSame('', session('mcc_onboarding_draft')['section6']['staffTrainingStatus']);

        $this->actingAs($staff)->delete('/platform/onboarding/new')->assertRedirect();
        $this->assertNull(session('mcc_onboarding_draft'));
    }

    public function test_the_last_step_refuses_an_incomplete_draft_and_creates_nothing(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $this->actingAs($staff)->post('/platform/onboarding/new/7', $this->answers()[7] + ['go' => 'next'])->assertSessionHasErrors('draft');
        $this->assertSame(0, MccOnboardingSubmission::query()->count());
    }

    public function test_a_finished_wizard_records_a_pending_application_with_the_assessment(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $answers = $this->answers();
        $answers[7]['section7']['assessment']['amlClear'] = 'fail';
        $answers[7]['section7']['assessment']['powerBackup'] = 'fail';
        $this->fill($staff, $answers)->assertSessionHasNoErrors();

        $sub = MccOnboardingSubmission::query()->where('business_name', 'Rwamagana Dairy')->firstOrFail();
        $this->assertSame(['pending', 'CONDITIONAL', 6], [$sub->review_status->value, $sub->final_decision, $sub->pass_count]);
        $this->assertSame('3000', $sub->section_payload['section2']['coolingTanks'][0]['capacityLitres']);
        $this->assertSame('Aline', $sub->manager_first_name);
        $this->assertNotNull($sub->location_village_id);
        $this->assertNull($sub->linked_account_id);
        $this->assertFalse(Account::query()->where('name', 'Rwamagana Dairy')->exists());
        $this->assertNull(session('mcc_onboarding_draft'), 'draft cleared after submit');
        $this->assertTrue(AuditLog::query()->where('action', 'platform.onboarding_created')->exists());
    }

    public function test_a_location_that_is_not_a_real_chain_is_refused(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $answers = $this->answers();
        $answers[1]['section1Location']['villageId'] = $this->chain()['villageId']; // a village from another chain
        $this->fill($staff, $answers)->assertSessionHasErrors('draft');
        $this->assertSame(0, MccOnboardingSubmission::query()->count());
    }

    public function test_the_location_lists_load_level_by_level(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $ids = $this->chain();
        $this->actingAs($staff)->getJson('/platform/onboarding/locations')->assertOk()->assertJsonFragment(['id' => $ids['provinceId']]);
        $this->actingAs($staff)->getJson('/platform/onboarding/locations?parent='.$ids['provinceId'])->assertOk()->assertJsonFragment(['id' => $ids['districtId']])->assertJsonMissing(['id' => $ids['provinceId']]);
    }

    public function test_approval_creates_the_account_and_a_manager_with_a_one_time_password(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $this->makeRole('manager', ['mcc_view_operations'], ['slug' => 'manager']);
        $sub = $this->record($staff);

        $res = $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'approved'])->assertSessionHasNoErrors();
        $password = session('temporary_password');
        $this->assertNotEmpty($password);

        $sub->refresh();
        $account = Account::query()->findOrFail($sub->linked_account_id);
        $user = User::query()->findOrFail($sub->linked_user_id);
        $this->assertSame(['Rwamagana Dairy', 'tenant', 'active'], [$account->name, $account->type->value, $account->status->value]);
        $this->assertSame('0788123456', $user->phone);
        $this->assertTrue(Hash::check($password, $user->password_hash));
        $this->assertDatabaseHas('user_accounts', ['user_id' => $user->id, 'account_id' => $account->id, 'role' => 'manager', 'status' => 'active']);
        $this->assertDatabaseHas('account_memberships', ['user_id' => $user->id, 'account_id' => $account->id, 'status' => 'active']);

        // approving again does not create a second account
        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'approved']);
        $this->assertSame(1, Account::query()->where('name', 'Rwamagana Dairy')->count());
    }

    public function test_an_existing_user_with_the_same_phone_is_reused_and_keeps_their_password(): void
    {
        $existing = $this->makeUser(['phone' => '0788123456'], 'KeepMe-123');
        $staff = $this->platformUser(['platform.onboarding.review']);
        $this->makeRole('manager', ['mcc_view_operations'], ['slug' => 'manager']);
        $sub = $this->record($staff);

        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'approved'])->assertSessionHasNoErrors();

        $this->assertNull(session('temporary_password'));
        $this->assertSame($existing->id, $sub->fresh()->linked_user_id);
        $this->assertTrue(Hash::check('KeepMe-123', $existing->fresh()->password_hash));
    }

    public function test_rejecting_creates_nothing_and_other_staff_cannot_use_it(): void
    {
        $staff = $this->platformUser(['platform.onboarding.review']);
        $sub = $this->record($staff);

        $this->actingAs($staff)->post("/platform/onboarding/{$sub->id}/review", ['review_status' => 'rejected', 'review_notes' => 'Incomplete documents']);
        $this->assertNull($sub->fresh()->linked_account_id);
        $this->assertFalse(Account::query()->where('name', 'Rwamagana Dairy')->exists());

        $other = $this->platformUser(['platform.users.view']);
        $this->actingAs($other)->get('/platform/onboarding/new')->assertForbidden();
        $this->actingAs($other)->post('/platform/onboarding/new/1', ['go' => 'next'])->assertForbidden();
    }
}
