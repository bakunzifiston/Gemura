<?php

namespace Tests\Feature\Dairy;

use App\Models\AuditLog;
use App\Models\MccCoolingTankProfile;
use App\Models\MccFacilitySnapshot;
use App\Models\MccOperationalProfile;
use App\Models\MccStaffShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class MccOperationsTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function staff(array $w, array $codes, string $role = 'staff')
    {
        return $this->memberOf($w['mcc'], $codes, $role);
    }

    // ------------------------------------------------------------------ shifts

    public function test_managers_start_shifts_for_members_and_the_role_is_snapshotted(): void
    {
        $w = $this->mccWorld();
        $clerk = $this->staff($w, ['mcc_floor_operations'], 'receptionist');

        $this->postAs($w['mccUser'], $w['mcc'], 'staff-shifts', ['user_id' => $clerk->id, 'started_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();

        $shift = $this->unscoped(fn () => MccStaffShift::query()->sole());
        $this->assertSame([$clerk->id, $w['mcc']->id], [$shift->user_id, $shift->mcc_account_id]);
        $this->assertStringStartsWith('receptionist', $shift->role_label_snapshot);
    }

    public function test_shift_rules(): void
    {
        $w = $this->mccWorld();
        $clerk = $this->staff($w, ['mcc_floor_operations'], 'clerk');
        $at = now()->subHours(3)->format('Y-m-d\TH:i');
        $start = fn ($u, $payload) => $this->postAs($u, $w['mcc'], 'staff-shifts', array_merge(['started_at' => $at], $payload));

        $start($w['mccUser'], ['user_id' => $w['f1User']->id])->assertSessionHasErrors('user_id'); // not a member of the MCC
        $start($w['mccUser'], ['user_id' => $clerk->id, 'ended_at' => now()->subHours(4)->format('Y-m-d\TH:i')])->assertSessionHasErrors(['ended_at' => __('resources.errors.end_before_start')]);
        $start($w['mccUser'], ['user_id' => $clerk->id, 'started_at' => now()->addHours(2)->format('Y-m-d\TH:i')])->assertSessionHasErrors('started_at');
        $start($w['mccUser'], ['user_id' => $clerk->id])->assertSessionHasNoErrors();
        $start($w['mccUser'], ['user_id' => $clerk->id])->assertSessionHasErrors(['user_id' => __('resources.errors.shift_open')]);
    }

    public function test_floor_staff_manage_only_their_own_shift(): void
    {
        $w = $this->mccWorld();
        $a = $this->staff($w, ['mcc_floor_operations'], 'a');
        $b = $this->staff($w, ['mcc_floor_operations'], 'b');
        $at = now()->subHour()->format('Y-m-d\TH:i');

        $this->postAs($a, $w['mcc'], 'staff-shifts', ['user_id' => $b->id, 'started_at' => $at])->assertSessionHasErrors(['user_id' => __('resources.errors.own_shift_only')]);
        $this->postAs($a, $w['mcc'], 'staff-shifts', ['user_id' => $a->id, 'started_at' => $at])->assertSessionHasNoErrors();
        $this->postAs($w['mccUser'], $w['mcc'], 'staff-shifts', ['user_id' => $b->id, 'started_at' => $at]);
        $theirs = $this->unscoped(fn () => MccStaffShift::query()->where('user_id', $b->id)->sole());
        $mine = $this->unscoped(fn () => MccStaffShift::query()->where('user_id', $a->id)->sole());

        $this->inAccount($a, $w['mcc'])->post("/staff-shifts/{$theirs->id}/end")->assertSessionHasErrors(['user_id' => __('resources.errors.own_shift_only')]);
        $this->post("/staff-shifts/{$mine->id}/end")->assertSessionHasNoErrors();
        $this->assertNotNull($this->unscoped(fn () => $mine->fresh()->ended_at));
        $this->post("/staff-shifts/{$mine->id}/end")->assertSessionHasErrors(['ended_at' => __('resources.errors.shift_closed')]);
        $this->delete("/staff-shifts/{$mine->id}")->assertForbidden(); // deleting needs mcc_manage_operations
        $this->assertSame(1, AuditLog::query()->where('action', 'staff-shifts.ended')->count());
    }

    public function test_shifts_of_one_mcc_are_invisible_to_others(): void
    {
        $w = $this->mccWorld();
        [$mcc2, $mcc2User] = $this->dairyParty('Second MCC', self::MCC_CODES);
        $this->postAs($w['mccUser'], $w['mcc'], 'staff-shifts', ['user_id' => $w['mccUser']->id, 'started_at' => now()->subHour()->format('Y-m-d\TH:i')]);
        $id = $this->unscoped(fn () => MccStaffShift::query()->sole()->id);

        $this->inAccount($mcc2User, $mcc2)->get("/staff-shifts/{$id}")->assertNotFound();
        $this->post("/staff-shifts/{$id}/end")->assertNotFound();
        $this->getJson('/staff-shifts')->assertJsonCount(0, 'data');
        $this->get('/staff-shifts/create')->assertOk()->assertDontSee($w['mccUser']->name === 'Test User' ? 'zzz-never' : $w['mccUser']->email);
    }

    // ----------------------------------------------------------------- profile

    public function test_the_operational_profile_exists_once_per_account(): void
    {
        $w = $this->mccWorld();
        $payload = ['daily_milk_volume_litres' => '1500.5', 'max_milk_one_day_litres' => '2400', 'total_farmers_supplying' => 320, 'power_supply_sources' => '{"grid":true,"solar_kw":5}'];

        $this->postAs($w['mccUser'], $w['mcc'], 'operational-profile', $payload)->assertSessionHasNoErrors();
        $profile = $this->unscoped(fn () => MccOperationalProfile::query()->sole());
        $this->assertTrue($profile->power_supply_sources['grid']);
        $this->assertNotNull($profile->captured_at);

        $this->postAs($w['mccUser'], $w['mcc'], 'operational-profile', $payload)->assertSessionHasErrors(['daily_milk_volume_litres' => __('resources.errors.profile_exists')]);
        $this->put("/operational-profile/{$profile->id}", array_merge($payload, ['total_farmers_supplying' => 330]))->assertSessionHasNoErrors();
        $this->put("/operational-profile/{$profile->id}", array_merge($payload, ['max_milk_one_day_litres' => '100']))->assertSessionHasErrors(['max_milk_one_day_litres' => __('resources.errors.max_below_average')]);
        $this->put("/operational-profile/{$profile->id}", ['total_farmers_supplying' => -1])->assertSessionHasErrors('total_farmers_supplying');
        $this->delete("/operational-profile/{$profile->id}")->assertNotFound();
    }

    // ----------------------------------------------------------- tanks & status

    public function test_cooling_tanks(): void
    {
        $w = $this->mccWorld();
        $tank = fn (array $p) => $this->postAs($w['mccUser'], $w['mcc'], 'cooling-tanks', array_merge(['tank_number' => 'T1', 'capacity_litres' => '3000'], $p));

        $tank([])->assertSessionHasNoErrors();
        $tank([])->assertSessionHasErrors(['tank_number' => __('resources.errors.duplicate_record')]);
        $tank(['tank_number' => 'T2', 'capacity_litres' => '0'])->assertSessionHasErrors('capacity_litres');
        $tank(['tank_number' => 'T2', 'capacity_litres' => '2000.5', 'condition' => 'Good'])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->unscoped(fn () => MccCoolingTankProfile::query()->count()));

        // Another MCC may reuse the tank number.
        [$mcc2, $mcc2User] = $this->dairyParty('Second MCC', self::MCC_CODES);
        $this->postAs($mcc2User, $mcc2, 'cooling-tanks', ['tank_number' => 'T1', 'capacity_litres' => '500'])->assertSessionHasNoErrors();
    }

    public function test_the_facility_status_is_a_single_current_record_with_derived_tank_usage(): void
    {
        $w = $this->mccWorld();
        $this->postAs($w['mccUser'], $w['mcc'], 'cooling-tanks', ['tank_number' => 'T1', 'capacity_litres' => '3000']);
        $this->postAs($w['mccUser'], $w['mcc'], 'cooling-tanks', ['tank_number' => 'T2', 'capacity_litres' => '1000']);
        $obs = now()->subMinutes(5)->format('Y-m-d\TH:i');
        $status = fn (array $p) => $this->postAs($w['mccUser'], $w['mcc'], 'facility-status', array_merge(['observed_at' => $obs], $p));

        $status(['tank_used_litres' => '1000', 'cooling_temperature_c' => '3.8', 'power_status' => 'grid', 'generator_status' => 'standby', 'generator_fuel_pct' => '80'])->assertSessionHasNoErrors();
        $row = $this->unscoped(fn () => MccFacilitySnapshot::query()->sole());
        $this->assertSame(['25.00', '3.80'], [$row->tank_used_pct, $row->cooling_temperature_c], '1000 of 4000 litres');

        $status(['tank_used_litres' => '2000', 'power_status' => 'generator'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->unscoped(fn () => MccFacilitySnapshot::query()->count()), 'a new reading updates the current status');
        $this->assertSame(['50.00', 'generator'], $this->unscoped(fn () => MccFacilitySnapshot::query()->sole()->only(['tank_used_pct', 'power_status']) ? array_values(MccFacilitySnapshot::query()->sole()->only(['tank_used_pct', 'power_status'])) : []));
        $this->assertSame(1, AuditLog::query()->where('action', 'facility-status.updated')->count());

        $status(['tank_used_litres' => '4000.001'])->assertSessionHasErrors(['tank_used_litres' => __('resources.errors.tank_over_capacity')]);
        $status(['generator_fuel_pct' => '101'])->assertSessionHasErrors('generator_fuel_pct');
        $status(['tank_used_pct' => '-1'])->assertSessionHasErrors('tank_used_pct');
        $status(['cooling_temperature_c' => '99'])->assertSessionHasErrors('cooling_temperature_c');
        $status(['observed_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('observed_at');
    }

    public function test_mcc_configuration_pages_need_mcc_permissions(): void
    {
        $w = $this->mccWorld();
        $viewer = $this->staff($w, ['mcc_view_operations'], 'viewer');
        $floor = $this->staff($w, ['mcc_floor_operations'], 'floor');
        $this->postAs($w['mccUser'], $w['mcc'], 'cooling-tanks', ['tank_number' => 'T1', 'capacity_litres' => '3000']);
        $id = $this->unscoped(fn () => MccCoolingTankProfile::query()->sole()->id);

        $this->inAccount($viewer, $w['mcc'])->get('/cooling-tanks')->assertOk();
        $this->post('/cooling-tanks', ['tank_number' => 'X', 'capacity_litres' => '1'])->assertForbidden();
        $this->delete("/cooling-tanks/{$id}")->assertForbidden();
        $this->inAccount($floor, $w['mcc'])->get('/cooling-tanks')->assertForbidden();
        $this->inAccount($w['f1User'], $w['f1'])->get('/cooling-tanks')->assertForbidden();
    }
}
