<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: milk_mcc. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milk_sales', function (Blueprint $table) {
            $table->uuid('id');
            $table->integer('legacy_id')->nullable();
            $table->uuid('supplier_account_id');
            $table->uuid('customer_account_id');
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 10, 2);
            $table->rawColumn('status', 'public."MilkSaleStatus"')->default(DB::raw('\'pending\'::public."MilkSaleStatus"'));
            $table->timestamp('sale_at', 3);
            $table->text('notes')->nullable();
            $table->uuid('recorded_by');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->decimal('amount_paid', 10, 2)->default(DB::raw('0'));
            $table->text('payment_status')->nullable()->default(DB::raw('\'unpaid\'::character varying'));
            $table->jsonb('payment_history')->nullable();
            $table->uuid('animal_id')->nullable();
            $table->uuid('milk_production_id')->nullable();
            $table->uuid('mcc_gate_delivery_id')->nullable();
            $table->uuid('mcc_manifest_line_id')->nullable();
            $table->primary('id');
            $table->index('animal_id', 'milk_sales_animal_id_idx');
            $table->index('created_at', 'milk_sales_created_at_idx');
            $table->index('customer_account_id', 'milk_sales_customer_account_id_idx');
            $table->index('mcc_gate_delivery_id', 'milk_sales_mcc_gate_delivery_id_idx');
            $table->index('mcc_manifest_line_id', 'milk_sales_mcc_manifest_line_id_idx');
            $table->index('milk_production_id', 'milk_sales_milk_production_id_idx');
            $table->index('payment_status', 'milk_sales_payment_status_idx');
            $table->index('recorded_by', 'milk_sales_recorded_by_idx');
            $table->index('sale_at', 'milk_sales_sale_at_idx');
            $table->index('status', 'milk_sales_status_idx');
            $table->index('supplier_account_id', 'milk_sales_supplier_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX milk_sales_legacy_id_key ON public.milk_sales USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX milk_sales_mcc_gate_delivery_id_key ON public.milk_sales USING btree (mcc_gate_delivery_id)');
        DB::statement('CREATE UNIQUE INDEX milk_sales_mcc_manifest_line_id_key ON public.milk_sales USING btree (mcc_manifest_line_id)');

        Schema::create('mcc_gate_deliveries', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('mcc_account_id');
            $table->rawColumn('source_type', 'public."MccDeliverySourceType"');
            $table->uuid('source_account_id');
            $table->decimal('gate_volume_litres', 12, 3);
            $table->timestamp('arrived_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('recorded_by_user_id');
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
        });
        DB::statement('CREATE INDEX mcc_gate_deliveries_mcc_account_id_arrived_at_idx ON public.mcc_gate_deliveries USING btree (mcc_account_id, arrived_at DESC)');
        DB::statement('CREATE INDEX mcc_gate_deliveries_source_account_id_arrived_at_idx ON public.mcc_gate_deliveries USING btree (source_account_id, arrived_at DESC)');

        Schema::create('mcc_milk_manifests', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('gate_delivery_id');
            $table->uuid('mcc_account_id');
            $table->uuid('umucunda_supplier_account_id');
            $table->string('manifest_ref', 40);
            $table->rawColumn('status', 'public."MccMilkManifestStatus"')->default(DB::raw('\'draft\'::public."MccMilkManifestStatus"'));
            $table->jsonb('route_metadata')->nullable();
            $table->jsonb('gps_metadata')->nullable();
            $table->timestamp('submitted_at', 3)->nullable();
            $table->timestamp('accepted_at', 3)->nullable();
            $table->timestamp('rejected_at', 3)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index(['mcc_account_id', 'status'], 'mcc_milk_manifests_mcc_account_id_status_idx');
            $table->index('umucunda_supplier_account_id', 'mcc_milk_manifests_umucunda_supplier_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX mcc_milk_manifests_gate_delivery_id_key ON public.mcc_milk_manifests USING btree (gate_delivery_id)');
        DB::statement('CREATE UNIQUE INDEX mcc_milk_manifests_manifest_ref_key ON public.mcc_milk_manifests USING btree (manifest_ref)');

        Schema::create('mcc_manifest_lines', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('manifest_id');
            $table->uuid('farmer_supplier_account_id');
            $table->decimal('declared_litres', 12, 3);
            $table->string('container_id', 64)->nullable();
            $table->primary('id');
            $table->index('farmer_supplier_account_id', 'mcc_manifest_lines_farmer_supplier_account_id_idx');
            $table->index('manifest_id', 'mcc_manifest_lines_manifest_id_idx');
        });

        Schema::create('mcc_milk_test_results', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('mcc_gate_delivery_id');
            $table->uuid('manifest_line_id')->nullable();
            $table->rawColumn('outcome', 'public."MccMilkTestOutcome"')->default(DB::raw('\'pending\'::public."MccMilkTestOutcome"'));
            $table->text('rejection_cause')->nullable();
            $table->rawColumn('source_resolution_status', 'public."MccSourceResolutionStatus"')->nullable();
            $table->jsonb('detail')->nullable();
            $table->uuid('tested_by_user_id')->nullable();
            $table->timestamp('tested_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
        });
        DB::statement('CREATE INDEX mcc_milk_test_results_mcc_gate_delivery_id_tested_at_idx ON public.mcc_milk_test_results USING btree (mcc_gate_delivery_id, tested_at DESC)');

        Schema::create('mcc_credit_events', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('farmer_account_id');
            $table->uuid('mcc_account_id');
            $table->uuid('mcc_gate_delivery_id');
            $table->uuid('mcc_milk_manifest_id')->nullable();
            $table->uuid('mcc_milk_test_result_id')->nullable();
            $table->decimal('volume_credited_litres', 12, 3);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('mcc_gate_delivery_id', 'mcc_credit_events_mcc_gate_delivery_id_idx');
        });
        DB::statement('CREATE INDEX mcc_credit_events_farmer_account_id_created_at_idx ON public.mcc_credit_events USING btree (farmer_account_id, created_at DESC)');

        Schema::create('mcc_staff_shifts', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('mcc_account_id');
            $table->uuid('user_id');
            $table->timestamp('started_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('ended_at', 3)->nullable();
            $table->string('role_label_snapshot', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index(['user_id', 'ended_at'], 'mcc_staff_shifts_user_id_ended_at_idx');
        });
        DB::statement('CREATE INDEX mcc_staff_shifts_mcc_account_id_started_at_idx ON public.mcc_staff_shifts USING btree (mcc_account_id, started_at DESC)');

        Schema::create('mcc_operational_profiles', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->integer('expected_daily_deliveries')->nullable();
            $table->decimal('daily_milk_volume_litres', 12, 3)->nullable();
            $table->decimal('max_milk_one_day_litres', 12, 3)->nullable();
            $table->string('tank_capacity_sufficiency', 120)->nullable();
            $table->text('insufficient_capacity_plan')->nullable();
            $table->jsonb('power_supply_sources')->nullable();
            $table->decimal('generator_capacity_kva', 10, 2)->nullable();
            $table->string('mobile_connectivity', 120)->nullable();
            $table->integer('total_farmers_supplying')->nullable();
            $table->integer('new_farmers_last_3_months')->nullable();
            $table->integer('milk_transporters_count')->nullable();
            $table->decimal('average_distance_km', 10, 2)->nullable();
            $table->decimal('furthest_farm_km', 10, 2)->nullable();
            $table->string('evening_milk_pattern', 120)->nullable();
            $table->string('own_milk_transport_type', 160)->nullable();
            $table->string('record_system', 160)->nullable();
            $table->integer('avg_days_delivery_to_payment')->nullable();
            $table->decimal('average_annual_revenue_rwf', 15, 2)->nullable();
            $table->string('main_buyer_name', 255)->nullable();
            $table->text('formal_supply_agreement_details')->nullable();
            $table->uuid('source_submission_id')->nullable();
            $table->string('source_submission_code', 64)->nullable();
            $table->timestamp('captured_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('captured_at', 'mcc_operational_profiles_captured_at_idx');
            $table->index('source_submission_id', 'mcc_operational_profiles_source_submission_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX mcc_operational_profiles_account_id_key ON public.mcc_operational_profiles USING btree (account_id)');

        Schema::create('mcc_cooling_tank_profiles', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->string('tank_number', 120)->nullable();
            $table->decimal('capacity_litres', 12, 3)->nullable();
            $table->string('year_or_age', 120)->nullable();
            $table->string('condition', 60)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('account_id', 'mcc_cooling_tank_profiles_account_id_idx');
        });

        Schema::create('mcc_facility_snapshots', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->decimal('tank_used_litres', 12, 3)->nullable();
            $table->decimal('tank_used_pct', 6, 2)->nullable();
            $table->decimal('cooling_temperature_c', 6, 2)->nullable();
            $table->string('power_status', 60)->nullable();
            $table->string('generator_status', 60)->nullable();
            $table->decimal('generator_fuel_pct', 6, 2)->nullable();
            $table->timestamp('observed_at', 3)->nullable();
            $table->string('source', 60)->nullable();
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('observed_at', 'mcc_facility_snapshots_observed_at_idx');
        });
        DB::statement('CREATE UNIQUE INDEX mcc_facility_snapshots_account_id_key ON public.mcc_facility_snapshots USING btree (account_id)');

        Schema::create('milk_productions', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->uuid('farm_id')->nullable();
            $table->uuid('animal_id')->nullable();
            $table->date('production_date');
            $table->decimal('quantity_litres', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->string('session', 32)->nullable();
            $table->primary('id');
            $table->index('account_id', 'milk_productions_account_id_idx');
            $table->index('animal_id', 'milk_productions_animal_id_idx');
            $table->index('farm_id', 'milk_productions_farm_id_idx');
            $table->index('production_date', 'milk_productions_production_date_idx');
        });

        Schema::create('milk_rejection_reasons', function (Blueprint $table) {
            $table->uuid('id');
            $table->text('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('is_active', 'milk_rejection_reasons_is_active_idx');
            $table->index('sort_order', 'milk_rejection_reasons_sort_order_idx');
        });
        DB::statement('CREATE UNIQUE INDEX milk_rejection_reasons_name_key ON public.milk_rejection_reasons USING btree (name)');

        Schema::create('mcc_onboarding_submissions', function (Blueprint $table) {
            $table->uuid('id');
            $table->string('submission_code', 64);
            $table->string('business_name', 255);
            $table->string('common_name', 255)->nullable();
            $table->string('manager_first_name', 120);
            $table->string('manager_last_name', 120);
            $table->string('manager_phone', 50);
            $table->string('manager_id_number', 120);
            $table->string('location_province_id', 120)->nullable();
            $table->string('location_district_id', 120)->nullable();
            $table->string('location_sector_id', 120)->nullable();
            $table->string('location_cell_id', 120)->nullable();
            $table->string('location_village_id', 120)->nullable();
            $table->string('final_decision', 32);
            $table->integer('pass_count')->default(0);
            $table->jsonb('section_payload');
            $table->string('google_sheet_status', 40)->default(DB::raw('\'not_configured\'::character varying'));
            $table->jsonb('google_sheet_response')->nullable();
            $table->text('google_sheet_error')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->rawColumn('review_status', 'public."MccOnboardingReviewStatus"')->default(DB::raw('\'pending\'::public."MccOnboardingReviewStatus"'));
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at', 3)->nullable();
            $table->uuid('reviewed_by_user_id')->nullable();
            $table->uuid('linked_user_id')->nullable();
            $table->uuid('linked_account_id')->nullable();
            $table->primary('id');
            $table->index('created_at', 'mcc_onboarding_submissions_created_at_idx');
            $table->index('final_decision', 'mcc_onboarding_submissions_final_decision_idx');
            $table->index('linked_user_id', 'mcc_onboarding_submissions_linked_user_id_idx');
            $table->index('review_status', 'mcc_onboarding_submissions_review_status_idx');
            $table->index('reviewed_by_user_id', 'mcc_onboarding_submissions_reviewed_by_user_id_idx');
            $table->index('submission_code', 'mcc_onboarding_submissions_submission_code_idx');
        });
        DB::statement('CREATE UNIQUE INDEX mcc_onboarding_submissions_submission_code_key ON public.mcc_onboarding_submissions USING btree (submission_code)');

        Schema::create('supplier_transfers', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('supplier_user_id');
            $table->uuid('mcc_account_id');
            $table->decimal('own_liters', 10, 2);
            $table->decimal('external_liters', 10, 2);
            $table->decimal('total_liters', 10, 2);
            $table->rawColumn('status', 'public."SupplierTransferStatus"')->default(DB::raw('\'submitted\'::public."SupplierTransferStatus"'));
            $table->text('rejection_reason')->nullable();
            $table->decimal('accepted_liters', 10, 2)->nullable();
            $table->decimal('rejected_liters', 10, 2)->nullable();
            $table->uuid('milk_sale_id')->nullable();
            $table->text('notes')->nullable();
            $table->text('supplier_notes')->nullable();
            $table->timestamp('submitted_at', 3);
            $table->timestamp('processed_at', 3)->nullable();
            $table->uuid('processed_by')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index(['mcc_account_id', 'status'], 'supplier_transfers_mcc_account_id_status_idx');
            $table->index('submitted_at', 'supplier_transfers_submitted_at_idx');
            $table->index('supplier_user_id', 'supplier_transfers_supplier_user_id_idx');
        });

        Schema::create('supplier_milk_onboardings', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('user_id');
            $table->jsonb('payload');
            $table->uuid('mcc_account_id')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('mcc_account_id', 'supplier_milk_onboardings_mcc_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX supplier_milk_onboardings_user_id_key ON public.supplier_milk_onboardings USING btree (user_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_milk_onboardings');
        Schema::dropIfExists('supplier_transfers');
        Schema::dropIfExists('mcc_onboarding_submissions');
        Schema::dropIfExists('milk_rejection_reasons');
        Schema::dropIfExists('milk_productions');
        Schema::dropIfExists('mcc_facility_snapshots');
        Schema::dropIfExists('mcc_cooling_tank_profiles');
        Schema::dropIfExists('mcc_operational_profiles');
        Schema::dropIfExists('mcc_staff_shifts');
        Schema::dropIfExists('mcc_credit_events');
        Schema::dropIfExists('mcc_milk_test_results');
        Schema::dropIfExists('mcc_manifest_lines');
        Schema::dropIfExists('mcc_milk_manifests');
        Schema::dropIfExists('mcc_gate_deliveries');
        Schema::dropIfExists('milk_sales');
    }
};
