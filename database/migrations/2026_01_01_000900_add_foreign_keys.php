<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * All 154-equivalent foreign keys (those among the 79 application tables), with the original names and rules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_memberships', function (Blueprint $table) {
            $table->foreign('account_id', 'account_memberships_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('created_by', 'account_memberships_created_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('updated_by', 'account_memberships_updated_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('user_id', 'account_memberships_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('accounting_transaction_entries', function (Blueprint $table) {
            $table->foreign('account_id', 'accounting_transaction_entries_account_id_fkey')->references('id')->on('chart_of_accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('transaction_id', 'accounting_transaction_entries_transaction_id_fkey')->references('id')->on('accounting_transactions')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('accounts', function (Blueprint $table) {
            $table->foreign('created_by', 'accounts_created_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('operational_district_id', 'accounts_operational_district_id_fkey')->references('id')->on('locations')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('operational_location_id', 'accounts_operational_location_id_fkey')->references('id')->on('locations')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('parent_id', 'accounts_parent_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('regional_supervisor_user_id', 'accounts_regional_supervisor_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('updated_by', 'accounts_updated_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('animal_breeding', function (Blueprint $table) {
            $table->foreign('animal_id', 'animal_breeding_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('bull_animal_id', 'animal_breeding_bull_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('animal_calving', function (Blueprint $table) {
            $table->foreign('calf_id', 'animal_calving_calf_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('mother_id', 'animal_calving_mother_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('animal_health', function (Blueprint $table) {
            $table->foreign('animal_id', 'animal_health_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('vet_user_id', 'animal_health_vet_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('animal_weights', function (Blueprint $table) {
            $table->foreign('animal_id', 'animal_weights_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('animals', function (Blueprint $table) {
            $table->foreign('account_id', 'animals_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('breed_id', 'animals_breed_id_fkey')->references('id')->on('breeds')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('farm_id', 'animals_farm_id_fkey')->references('id')->on('farms')->onUpdate('set null')->onDelete('set null');
            $table->foreign('father_id', 'animals_father_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('mother_id', 'animals_mother_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('species_id', 'animals_species_id_fkey')->references('id')->on('species')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('api_keys', function (Blueprint $table) {
            $table->foreign('account_id', 'api_keys_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('created_by_user_id', 'api_keys_created_by_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('breeds', function (Blueprint $table) {
            $table->foreign('species_id', 'breeds_species_id_fkey')->references('id')->on('species')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('charge_applications', function (Blueprint $table) {
            $table->foreign('charge_id', 'charge_applications_charge_id_fkey')->references('id')->on('charges')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('payslip_id', 'charge_applications_payslip_id_fkey')->references('id')->on('payroll_payslips')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('supplier_account_id', 'charge_applications_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('charge_suppliers', function (Blueprint $table) {
            $table->foreign('charge_id', 'charge_suppliers_charge_id_fkey')->references('id')->on('charges')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('supplier_account_id', 'charge_suppliers_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('charges', function (Blueprint $table) {
            $table->foreign('customer_account_id', 'charges_customer_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            $table->foreign('parent_id', 'chart_of_accounts_parent_id_fkey')->references('id')->on('chart_of_accounts')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('farm_species_focus', function (Blueprint $table) {
            $table->foreign('farm_id', 'farm_species_focus_farm_id_fkey')->references('id')->on('farms')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('species_id', 'farm_species_focus_species_id_fkey')->references('id')->on('species')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('farms', function (Blueprint $table) {
            $table->foreign('account_id', 'farms_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('location_id', 'farms_location_id_fkey')->references('id')->on('locations')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('feed_comments', function (Blueprint $table) {
            $table->foreign('parent_comment_id', 'feed_comments_parent_comment_id_fkey')->references('id')->on('feed_comments')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('post_id', 'feed_comments_post_id_fkey')->references('id')->on('feed_posts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('user_id', 'feed_comments_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('feed_interactions', function (Blueprint $table) {
            $table->foreign('post_id', 'feed_interactions_post_id_fkey')->references('id')->on('feed_posts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('story_id', 'feed_interactions_story_id_fkey')->references('id')->on('feed_stories')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('user_id', 'feed_interactions_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('feed_post_categories', function (Blueprint $table) {
            $table->foreign('category_id', 'feed_post_categories_category_id_fkey')->references('id')->on('categories')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('post_id', 'feed_post_categories_post_id_fkey')->references('id')->on('feed_posts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('feed_posts', function (Blueprint $table) {
            $table->foreign('user_id', 'feed_posts_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('feed_stories', function (Blueprint $table) {
            $table->foreign('user_id', 'feed_stories_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('flock_daily_records', function (Blueprint $table) {
            $table->foreign('flock_id', 'flock_daily_records_flock_id_fkey')->references('id')->on('poultry_flocks')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('flock_movements', function (Blueprint $table) {
            $table->foreign('flock_id', 'flock_movements_flock_id_fkey')->references('id')->on('poultry_flocks')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->foreign('category_id', 'inventory_items_category_id_fkey')->references('id')->on('inventory_item_categories')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreign('created_by', 'inventory_movements_created_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('product_id', 'inventory_movements_product_id_fkey')->references('id')->on('products')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('inventory_sales', function (Blueprint $table) {
            $table->foreign('buyer_account_id', 'inventory_sales_buyer_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('created_by', 'inventory_sales_created_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('order_id', 'inventory_sales_order_id_fkey')->references('id')->on('orders')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('product_id', 'inventory_sales_product_id_fkey')->references('id')->on('products')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('loan_repayments', function (Blueprint $table) {
            $table->foreign('loan_id', 'loan_repayments_loan_id_fkey')->references('id')->on('loans')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('loans', function (Blueprint $table) {
            $table->foreign('borrower_account_id', 'loans_borrower_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('lender_account_id', 'loans_lender_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('locations', function (Blueprint $table) {
            $table->foreign('parent_id', 'locations_parent_id_fkey')->references('id')->on('locations')->onUpdate('restrict')->onDelete('restrict');
        });
        Schema::table('mcc_cooling_tank_profiles', function (Blueprint $table) {
            $table->foreign('account_id', 'mcc_cooling_tank_profiles_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('mcc_credit_events', function (Blueprint $table) {
            $table->foreign('farmer_account_id', 'mcc_credit_events_farmer_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('mcc_account_id', 'mcc_credit_events_mcc_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('mcc_gate_delivery_id', 'mcc_credit_events_mcc_gate_delivery_id_fkey')->references('id')->on('mcc_gate_deliveries')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('mcc_milk_manifest_id', 'mcc_credit_events_mcc_milk_manifest_id_fkey')->references('id')->on('mcc_milk_manifests')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('mcc_milk_test_result_id', 'mcc_credit_events_mcc_milk_test_result_id_fkey')->references('id')->on('mcc_milk_test_results')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('mcc_facility_snapshots', function (Blueprint $table) {
            $table->foreign('account_id', 'mcc_facility_snapshots_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('mcc_gate_deliveries', function (Blueprint $table) {
            $table->foreign('mcc_account_id', 'mcc_gate_deliveries_mcc_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('recorded_by_user_id', 'mcc_gate_deliveries_recorded_by_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('source_account_id', 'mcc_gate_deliveries_source_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('mcc_manifest_lines', function (Blueprint $table) {
            $table->foreign('farmer_supplier_account_id', 'mcc_manifest_lines_farmer_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('manifest_id', 'mcc_manifest_lines_manifest_id_fkey')->references('id')->on('mcc_milk_manifests')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('mcc_milk_manifests', function (Blueprint $table) {
            $table->foreign('gate_delivery_id', 'mcc_milk_manifests_gate_delivery_id_fkey')->references('id')->on('mcc_gate_deliveries')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('mcc_account_id', 'mcc_milk_manifests_mcc_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('umucunda_supplier_account_id', 'mcc_milk_manifests_umucunda_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('mcc_milk_test_results', function (Blueprint $table) {
            $table->foreign('manifest_line_id', 'mcc_milk_test_results_manifest_line_id_fkey')->references('id')->on('mcc_manifest_lines')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('mcc_gate_delivery_id', 'mcc_milk_test_results_mcc_gate_delivery_id_fkey')->references('id')->on('mcc_gate_deliveries')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('tested_by_user_id', 'mcc_milk_test_results_tested_by_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('mcc_onboarding_submissions', function (Blueprint $table) {
            $table->foreign('linked_account_id', 'mcc_onboarding_submissions_linked_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('linked_user_id', 'mcc_onboarding_submissions_linked_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('reviewed_by_user_id', 'mcc_onboarding_submissions_reviewed_by_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('mcc_operational_profiles', function (Blueprint $table) {
            $table->foreign('account_id', 'mcc_operational_profiles_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('mcc_staff_shifts', function (Blueprint $table) {
            $table->foreign('mcc_account_id', 'mcc_staff_shifts_mcc_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('user_id', 'mcc_staff_shifts_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('milk_productions', function (Blueprint $table) {
            $table->foreign('account_id', 'milk_productions_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('animal_id', 'milk_productions_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('farm_id', 'milk_productions_farm_id_fkey')->references('id')->on('farms')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('milk_sales', function (Blueprint $table) {
            $table->foreign('animal_id', 'milk_sales_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('customer_account_id', 'milk_sales_customer_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('mcc_gate_delivery_id', 'milk_sales_mcc_gate_delivery_id_fkey')->references('id')->on('mcc_gate_deliveries')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('mcc_manifest_line_id', 'milk_sales_mcc_manifest_line_id_fkey')->references('id')->on('mcc_manifest_lines')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('milk_production_id', 'milk_sales_milk_production_id_fkey')->references('id')->on('milk_productions')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('recorded_by', 'milk_sales_recorded_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('supplier_account_id', 'milk_sales_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreign('user_id', 'notifications_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('order_id', 'order_items_order_id_fkey')->references('id')->on('orders')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('product_id', 'order_items_product_id_fkey')->references('id')->on('products')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('account_id', 'orders_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('password_resets', function (Blueprint $table) {
            $table->foreign('user_id', 'password_resets_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('payroll_deductions', function (Blueprint $table) {
            $table->foreign('charge_id', 'payroll_deductions_charge_id_fkey')->references('id')->on('charges')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('inventory_sale_id', 'payroll_deductions_inventory_sale_id_fkey')->references('id')->on('inventory_sales')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('loan_id', 'payroll_deductions_loan_id_fkey')->references('id')->on('loans')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('payslip_id', 'payroll_deductions_payslip_id_fkey')->references('id')->on('payroll_payslips')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('payroll_payslips', function (Blueprint $table) {
            $table->foreign('payroll_supplier_id', 'payroll_payslips_payroll_supplier_id_fkey')->references('id')->on('payroll_suppliers')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('run_id', 'payroll_payslips_run_id_fkey')->references('id')->on('payroll_runs')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('supplier_account_id', 'payroll_payslips_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
        });
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->foreign('account_id', 'payroll_runs_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('period_id', 'payroll_runs_period_id_fkey')->references('id')->on('payroll_periods')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('payroll_suppliers', function (Blueprint $table) {
            $table->foreign('supplier_account_id', 'payroll_suppliers_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('pig_batch_weights', function (Blueprint $table) {
            $table->foreign('batch_id', 'pig_batch_weights_batch_id_fkey')->references('id')->on('pig_batches')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('pig_batches', function (Blueprint $table) {
            $table->foreign('account_id', 'pig_batches_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('breed_id', 'pig_batches_breed_id_fkey')->references('id')->on('breeds')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('farm_id', 'pig_batches_farm_id_fkey')->references('id')->on('farms')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('pig_farrowings', function (Blueprint $table) {
            $table->foreign('account_id', 'pig_farrowings_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('farm_id', 'pig_farrowings_farm_id_fkey')->references('id')->on('farms')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('pig_batch_id', 'pig_farrowings_pig_batch_id_fkey')->references('id')->on('pig_batches')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('sow_animal_id', 'pig_farrowings_sow_animal_id_fkey')->references('id')->on('animals')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('platform_role_permissions', function (Blueprint $table) {
            $table->foreign('platform_permission_id', 'platform_role_permissions_platform_permission_id_fkey')->references('id')->on('platform_permissions')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('platform_role_id', 'platform_role_permissions_platform_role_id_fkey')->references('id')->on('platform_roles')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('poultry_flocks', function (Blueprint $table) {
            $table->foreign('account_id', 'poultry_flocks_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('breed_id', 'poultry_flocks_breed_id_fkey')->references('id')->on('breeds')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('farm_id', 'poultry_flocks_farm_id_fkey')->references('id')->on('farms')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('product_categories', function (Blueprint $table) {
            $table->foreign('category_id', 'product_categories_category_id_fkey')->references('id')->on('categories')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('product_id', 'product_categories_product_id_fkey')->references('id')->on('products')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('product_images', function (Blueprint $table) {
            $table->foreign('product_id', 'product_images_product_id_fkey')->references('id')->on('products')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->foreign('account_id', 'products_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('inventory_item_id', 'products_inventory_item_id_fkey')->references('id')->on('inventory_items')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('regional_supervisor_districts', function (Blueprint $table) {
            $table->foreign('district_location_id', 'regional_supervisor_districts_district_location_id_fkey')->references('id')->on('locations')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('user_id', 'regional_supervisor_districts_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('supplier_milk_onboardings', function (Blueprint $table) {
            $table->foreign('user_id', 'supplier_milk_onboardings_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('supplier_transfers', function (Blueprint $table) {
            $table->foreign('mcc_account_id', 'supplier_transfers_mcc_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('milk_sale_id', 'supplier_transfers_milk_sale_id_fkey')->references('id')->on('milk_sales')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('supplier_user_id', 'supplier_transfers_supplier_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('suppliers_customers', function (Blueprint $table) {
            $table->foreign('customer_account_id', 'suppliers_customers_customer_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('supplier_account_id', 'suppliers_customers_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_accounts', function (Blueprint $table) {
            $table->foreign('account_id', 'user_accounts_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('linked_umucunda_supplier_account_id', 'user_accounts_linked_umucunda_supplier_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('platform_role_id', 'user_accounts_platform_role_id_fkey')->references('id')->on('platform_roles')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('user_id', 'user_accounts_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_bookmarks', function (Blueprint $table) {
            $table->foreign('post_id', 'user_bookmarks_post_id_fkey')->references('id')->on('feed_posts')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('user_id', 'user_bookmarks_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_onboardings', function (Blueprint $table) {
            $table->foreign('user_id', 'user_onboardings_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_points', function (Blueprint $table) {
            $table->foreign('user_id', 'user_points_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_referrals', function (Blueprint $table) {
            $table->foreign('referred_id', 'user_referrals_referred_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('referrer_id', 'user_referrals_referrer_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_relationships', function (Blueprint $table) {
            $table->foreign('follower_id', 'user_relationships_follower_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('following_id', 'user_relationships_following_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('user_rewards', function (Blueprint $table) {
            $table->foreign('user_id', 'user_rewards_user_id_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('created_by', 'users_created_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('default_account_id', 'users_default_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('updated_by', 'users_updated_by_fkey')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
        Schema::table('wallets', function (Blueprint $table) {
            $table->foreign('account_id', 'wallets_account_id_fkey')->references('id')->on('accounts')->onUpdate('cascade')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropForeign('wallets_account_id_fkey');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_created_by_fkey');
            $table->dropForeign('users_default_account_id_fkey');
            $table->dropForeign('users_updated_by_fkey');
        });
        Schema::table('user_rewards', function (Blueprint $table) {
            $table->dropForeign('user_rewards_user_id_fkey');
        });
        Schema::table('user_relationships', function (Blueprint $table) {
            $table->dropForeign('user_relationships_follower_id_fkey');
            $table->dropForeign('user_relationships_following_id_fkey');
        });
        Schema::table('user_referrals', function (Blueprint $table) {
            $table->dropForeign('user_referrals_referred_id_fkey');
            $table->dropForeign('user_referrals_referrer_id_fkey');
        });
        Schema::table('user_points', function (Blueprint $table) {
            $table->dropForeign('user_points_user_id_fkey');
        });
        Schema::table('user_onboardings', function (Blueprint $table) {
            $table->dropForeign('user_onboardings_user_id_fkey');
        });
        Schema::table('user_bookmarks', function (Blueprint $table) {
            $table->dropForeign('user_bookmarks_post_id_fkey');
            $table->dropForeign('user_bookmarks_user_id_fkey');
        });
        Schema::table('user_accounts', function (Blueprint $table) {
            $table->dropForeign('user_accounts_account_id_fkey');
            $table->dropForeign('user_accounts_linked_umucunda_supplier_account_id_fkey');
            $table->dropForeign('user_accounts_platform_role_id_fkey');
            $table->dropForeign('user_accounts_user_id_fkey');
        });
        Schema::table('suppliers_customers', function (Blueprint $table) {
            $table->dropForeign('suppliers_customers_customer_account_id_fkey');
            $table->dropForeign('suppliers_customers_supplier_account_id_fkey');
        });
        Schema::table('supplier_transfers', function (Blueprint $table) {
            $table->dropForeign('supplier_transfers_mcc_account_id_fkey');
            $table->dropForeign('supplier_transfers_milk_sale_id_fkey');
            $table->dropForeign('supplier_transfers_supplier_user_id_fkey');
        });
        Schema::table('supplier_milk_onboardings', function (Blueprint $table) {
            $table->dropForeign('supplier_milk_onboardings_user_id_fkey');
        });
        Schema::table('regional_supervisor_districts', function (Blueprint $table) {
            $table->dropForeign('regional_supervisor_districts_district_location_id_fkey');
            $table->dropForeign('regional_supervisor_districts_user_id_fkey');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign('products_account_id_fkey');
            $table->dropForeign('products_inventory_item_id_fkey');
        });
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropForeign('product_images_product_id_fkey');
        });
        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropForeign('product_categories_category_id_fkey');
            $table->dropForeign('product_categories_product_id_fkey');
        });
        Schema::table('poultry_flocks', function (Blueprint $table) {
            $table->dropForeign('poultry_flocks_account_id_fkey');
            $table->dropForeign('poultry_flocks_breed_id_fkey');
            $table->dropForeign('poultry_flocks_farm_id_fkey');
        });
        Schema::table('platform_role_permissions', function (Blueprint $table) {
            $table->dropForeign('platform_role_permissions_platform_permission_id_fkey');
            $table->dropForeign('platform_role_permissions_platform_role_id_fkey');
        });
        Schema::table('pig_farrowings', function (Blueprint $table) {
            $table->dropForeign('pig_farrowings_account_id_fkey');
            $table->dropForeign('pig_farrowings_farm_id_fkey');
            $table->dropForeign('pig_farrowings_pig_batch_id_fkey');
            $table->dropForeign('pig_farrowings_sow_animal_id_fkey');
        });
        Schema::table('pig_batches', function (Blueprint $table) {
            $table->dropForeign('pig_batches_account_id_fkey');
            $table->dropForeign('pig_batches_breed_id_fkey');
            $table->dropForeign('pig_batches_farm_id_fkey');
        });
        Schema::table('pig_batch_weights', function (Blueprint $table) {
            $table->dropForeign('pig_batch_weights_batch_id_fkey');
        });
        Schema::table('payroll_suppliers', function (Blueprint $table) {
            $table->dropForeign('payroll_suppliers_supplier_account_id_fkey');
        });
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropForeign('payroll_runs_account_id_fkey');
            $table->dropForeign('payroll_runs_period_id_fkey');
        });
        Schema::table('payroll_payslips', function (Blueprint $table) {
            $table->dropForeign('payroll_payslips_payroll_supplier_id_fkey');
            $table->dropForeign('payroll_payslips_run_id_fkey');
            $table->dropForeign('payroll_payslips_supplier_account_id_fkey');
        });
        Schema::table('payroll_deductions', function (Blueprint $table) {
            $table->dropForeign('payroll_deductions_charge_id_fkey');
            $table->dropForeign('payroll_deductions_inventory_sale_id_fkey');
            $table->dropForeign('payroll_deductions_loan_id_fkey');
            $table->dropForeign('payroll_deductions_payslip_id_fkey');
        });
        Schema::table('password_resets', function (Blueprint $table) {
            $table->dropForeign('password_resets_user_id_fkey');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign('orders_account_id_fkey');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign('order_items_order_id_fkey');
            $table->dropForeign('order_items_product_id_fkey');
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign('notifications_user_id_fkey');
        });
        Schema::table('milk_sales', function (Blueprint $table) {
            $table->dropForeign('milk_sales_animal_id_fkey');
            $table->dropForeign('milk_sales_customer_account_id_fkey');
            $table->dropForeign('milk_sales_mcc_gate_delivery_id_fkey');
            $table->dropForeign('milk_sales_mcc_manifest_line_id_fkey');
            $table->dropForeign('milk_sales_milk_production_id_fkey');
            $table->dropForeign('milk_sales_recorded_by_fkey');
            $table->dropForeign('milk_sales_supplier_account_id_fkey');
        });
        Schema::table('milk_productions', function (Blueprint $table) {
            $table->dropForeign('milk_productions_account_id_fkey');
            $table->dropForeign('milk_productions_animal_id_fkey');
            $table->dropForeign('milk_productions_farm_id_fkey');
        });
        Schema::table('mcc_staff_shifts', function (Blueprint $table) {
            $table->dropForeign('mcc_staff_shifts_mcc_account_id_fkey');
            $table->dropForeign('mcc_staff_shifts_user_id_fkey');
        });
        Schema::table('mcc_operational_profiles', function (Blueprint $table) {
            $table->dropForeign('mcc_operational_profiles_account_id_fkey');
        });
        Schema::table('mcc_onboarding_submissions', function (Blueprint $table) {
            $table->dropForeign('mcc_onboarding_submissions_linked_account_id_fkey');
            $table->dropForeign('mcc_onboarding_submissions_linked_user_id_fkey');
            $table->dropForeign('mcc_onboarding_submissions_reviewed_by_user_id_fkey');
        });
        Schema::table('mcc_milk_test_results', function (Blueprint $table) {
            $table->dropForeign('mcc_milk_test_results_manifest_line_id_fkey');
            $table->dropForeign('mcc_milk_test_results_mcc_gate_delivery_id_fkey');
            $table->dropForeign('mcc_milk_test_results_tested_by_user_id_fkey');
        });
        Schema::table('mcc_milk_manifests', function (Blueprint $table) {
            $table->dropForeign('mcc_milk_manifests_gate_delivery_id_fkey');
            $table->dropForeign('mcc_milk_manifests_mcc_account_id_fkey');
            $table->dropForeign('mcc_milk_manifests_umucunda_supplier_account_id_fkey');
        });
        Schema::table('mcc_manifest_lines', function (Blueprint $table) {
            $table->dropForeign('mcc_manifest_lines_farmer_supplier_account_id_fkey');
            $table->dropForeign('mcc_manifest_lines_manifest_id_fkey');
        });
        Schema::table('mcc_gate_deliveries', function (Blueprint $table) {
            $table->dropForeign('mcc_gate_deliveries_mcc_account_id_fkey');
            $table->dropForeign('mcc_gate_deliveries_recorded_by_user_id_fkey');
            $table->dropForeign('mcc_gate_deliveries_source_account_id_fkey');
        });
        Schema::table('mcc_facility_snapshots', function (Blueprint $table) {
            $table->dropForeign('mcc_facility_snapshots_account_id_fkey');
        });
        Schema::table('mcc_credit_events', function (Blueprint $table) {
            $table->dropForeign('mcc_credit_events_farmer_account_id_fkey');
            $table->dropForeign('mcc_credit_events_mcc_account_id_fkey');
            $table->dropForeign('mcc_credit_events_mcc_gate_delivery_id_fkey');
            $table->dropForeign('mcc_credit_events_mcc_milk_manifest_id_fkey');
            $table->dropForeign('mcc_credit_events_mcc_milk_test_result_id_fkey');
        });
        Schema::table('mcc_cooling_tank_profiles', function (Blueprint $table) {
            $table->dropForeign('mcc_cooling_tank_profiles_account_id_fkey');
        });
        Schema::table('locations', function (Blueprint $table) {
            $table->dropForeign('locations_parent_id_fkey');
        });
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign('loans_borrower_account_id_fkey');
            $table->dropForeign('loans_lender_account_id_fkey');
        });
        Schema::table('loan_repayments', function (Blueprint $table) {
            $table->dropForeign('loan_repayments_loan_id_fkey');
        });
        Schema::table('inventory_sales', function (Blueprint $table) {
            $table->dropForeign('inventory_sales_buyer_account_id_fkey');
            $table->dropForeign('inventory_sales_created_by_fkey');
            $table->dropForeign('inventory_sales_order_id_fkey');
            $table->dropForeign('inventory_sales_product_id_fkey');
        });
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropForeign('inventory_movements_created_by_fkey');
            $table->dropForeign('inventory_movements_product_id_fkey');
        });
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign('inventory_items_category_id_fkey');
        });
        Schema::table('flock_movements', function (Blueprint $table) {
            $table->dropForeign('flock_movements_flock_id_fkey');
        });
        Schema::table('flock_daily_records', function (Blueprint $table) {
            $table->dropForeign('flock_daily_records_flock_id_fkey');
        });
        Schema::table('feed_stories', function (Blueprint $table) {
            $table->dropForeign('feed_stories_user_id_fkey');
        });
        Schema::table('feed_posts', function (Blueprint $table) {
            $table->dropForeign('feed_posts_user_id_fkey');
        });
        Schema::table('feed_post_categories', function (Blueprint $table) {
            $table->dropForeign('feed_post_categories_category_id_fkey');
            $table->dropForeign('feed_post_categories_post_id_fkey');
        });
        Schema::table('feed_interactions', function (Blueprint $table) {
            $table->dropForeign('feed_interactions_post_id_fkey');
            $table->dropForeign('feed_interactions_story_id_fkey');
            $table->dropForeign('feed_interactions_user_id_fkey');
        });
        Schema::table('feed_comments', function (Blueprint $table) {
            $table->dropForeign('feed_comments_parent_comment_id_fkey');
            $table->dropForeign('feed_comments_post_id_fkey');
            $table->dropForeign('feed_comments_user_id_fkey');
        });
        Schema::table('farms', function (Blueprint $table) {
            $table->dropForeign('farms_account_id_fkey');
            $table->dropForeign('farms_location_id_fkey');
        });
        Schema::table('farm_species_focus', function (Blueprint $table) {
            $table->dropForeign('farm_species_focus_farm_id_fkey');
            $table->dropForeign('farm_species_focus_species_id_fkey');
        });
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            $table->dropForeign('chart_of_accounts_parent_id_fkey');
        });
        Schema::table('charges', function (Blueprint $table) {
            $table->dropForeign('charges_customer_account_id_fkey');
        });
        Schema::table('charge_suppliers', function (Blueprint $table) {
            $table->dropForeign('charge_suppliers_charge_id_fkey');
            $table->dropForeign('charge_suppliers_supplier_account_id_fkey');
        });
        Schema::table('charge_applications', function (Blueprint $table) {
            $table->dropForeign('charge_applications_charge_id_fkey');
            $table->dropForeign('charge_applications_payslip_id_fkey');
            $table->dropForeign('charge_applications_supplier_account_id_fkey');
        });
        Schema::table('breeds', function (Blueprint $table) {
            $table->dropForeign('breeds_species_id_fkey');
        });
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropForeign('api_keys_account_id_fkey');
            $table->dropForeign('api_keys_created_by_user_id_fkey');
        });
        Schema::table('animals', function (Blueprint $table) {
            $table->dropForeign('animals_account_id_fkey');
            $table->dropForeign('animals_breed_id_fkey');
            $table->dropForeign('animals_farm_id_fkey');
            $table->dropForeign('animals_father_id_fkey');
            $table->dropForeign('animals_mother_id_fkey');
            $table->dropForeign('animals_species_id_fkey');
        });
        Schema::table('animal_weights', function (Blueprint $table) {
            $table->dropForeign('animal_weights_animal_id_fkey');
        });
        Schema::table('animal_health', function (Blueprint $table) {
            $table->dropForeign('animal_health_animal_id_fkey');
            $table->dropForeign('animal_health_vet_user_id_fkey');
        });
        Schema::table('animal_calving', function (Blueprint $table) {
            $table->dropForeign('animal_calving_calf_id_fkey');
            $table->dropForeign('animal_calving_mother_id_fkey');
        });
        Schema::table('animal_breeding', function (Blueprint $table) {
            $table->dropForeign('animal_breeding_animal_id_fkey');
            $table->dropForeign('animal_breeding_bull_animal_id_fkey');
        });
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropForeign('accounts_created_by_fkey');
            $table->dropForeign('accounts_operational_district_id_fkey');
            $table->dropForeign('accounts_operational_location_id_fkey');
            $table->dropForeign('accounts_parent_id_fkey');
            $table->dropForeign('accounts_regional_supervisor_user_id_fkey');
            $table->dropForeign('accounts_updated_by_fkey');
        });
        Schema::table('accounting_transaction_entries', function (Blueprint $table) {
            $table->dropForeign('accounting_transaction_entries_account_id_fkey');
            $table->dropForeign('accounting_transaction_entries_transaction_id_fkey');
        });
        Schema::table('account_memberships', function (Blueprint $table) {
            $table->dropForeign('account_memberships_account_id_fkey');
            $table->dropForeign('account_memberships_created_by_fkey');
            $table->dropForeign('account_memberships_updated_by_fkey');
            $table->dropForeign('account_memberships_user_id_fkey');
        });
    }
};
