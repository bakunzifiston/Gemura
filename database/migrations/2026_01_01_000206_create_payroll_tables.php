<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: payroll. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_suppliers', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('supplier_account_id');
            $table->integer('payment_terms_days')->default(15);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('is_active', 'payroll_suppliers_is_active_idx');
            $table->index('supplier_account_id', 'payroll_suppliers_supplier_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX payroll_suppliers_supplier_account_id_key ON public.payroll_suppliers USING btree (supplier_account_id)');

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->uuid('id');
            $table->text('period_name');
            $table->timestamp('start_date', 3);
            $table->timestamp('end_date', 3);
            $table->text('status');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('end_date', 'payroll_periods_end_date_idx');
            $table->index('start_date', 'payroll_periods_start_date_idx');
            $table->index('status', 'payroll_periods_status_idx');
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('period_id')->nullable();
            $table->timestamp('run_date', 3);
            $table->decimal('total_amount', 15, 2);
            $table->text('status');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->timestamp('period_start', 3)->nullable();
            $table->timestamp('period_end', 3)->nullable();
            $table->integer('payment_terms_days')->nullable();
            $table->text('run_name')->nullable();
            $table->uuid('account_id')->nullable();
            $table->primary('id');
            $table->index('account_id', 'payroll_runs_account_id_idx');
            $table->index('period_end', 'payroll_runs_period_end_idx');
            $table->index('period_id', 'payroll_runs_period_id_idx');
            $table->index('period_start', 'payroll_runs_period_start_idx');
            $table->index('run_date', 'payroll_runs_run_date_idx');
            $table->index('status', 'payroll_runs_status_idx');
        });

        Schema::create('payroll_payslips', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('run_id');
            $table->decimal('total_deductions', 15, 2);
            $table->text('status');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('supplier_account_id');
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('net_amount', 15, 2);
            $table->integer('milk_sales_count')->default(0);
            $table->timestamp('period_start', 3);
            $table->timestamp('period_end', 3);
            $table->uuid('payroll_supplier_id')->nullable();
            $table->timestamp('payment_date', 3)->nullable();
            $table->uuid('paid_by')->nullable();
            $table->primary('id');
            $table->index('period_end', 'payroll_payslips_period_end_idx');
            $table->index('period_start', 'payroll_payslips_period_start_idx');
            $table->index('run_id', 'payroll_payslips_run_id_idx');
            $table->index('status', 'payroll_payslips_status_idx');
            $table->index('supplier_account_id', 'payroll_payslips_supplier_account_id_idx');
        });

        Schema::create('payroll_deductions', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('payslip_id');
            $table->text('deduction_type');
            $table->decimal('amount', 10, 2);
            $table->text('description')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('inventory_sale_id')->nullable();
            $table->uuid('loan_id')->nullable();
            $table->uuid('charge_id')->nullable();
            $table->primary('id');
            $table->index('charge_id', 'payroll_deductions_charge_id_idx');
            $table->index('deduction_type', 'payroll_deductions_deduction_type_idx');
            $table->index('inventory_sale_id', 'payroll_deductions_inventory_sale_id_idx');
            $table->index('loan_id', 'payroll_deductions_loan_id_idx');
            $table->index('payslip_id', 'payroll_deductions_payslip_id_idx');
        });

        Schema::create('charges', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('customer_account_id');
            $table->text('name');
            $table->text('description')->nullable();
            $table->text('kind');
            $table->text('amount_type');
            $table->decimal('amount', 10, 2);
            $table->text('recurrence')->nullable();
            $table->boolean('apply_to_all_suppliers')->default(true);
            $table->timestamp('effective_from', 3)->nullable();
            $table->timestamp('effective_to', 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('customer_account_id', 'charges_customer_account_id_idx');
            $table->index('effective_from', 'charges_effective_from_idx');
            $table->index('effective_to', 'charges_effective_to_idx');
            $table->index('is_active', 'charges_is_active_idx');
            $table->index('kind', 'charges_kind_idx');
        });

        Schema::create('charge_suppliers', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('charge_id');
            $table->uuid('supplier_account_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('charge_id', 'charge_suppliers_charge_id_idx');
            $table->index('supplier_account_id', 'charge_suppliers_supplier_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX charge_suppliers_charge_id_supplier_account_id_key ON public.charge_suppliers USING btree (charge_id, supplier_account_id)');

        Schema::create('charge_applications', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('charge_id');
            $table->uuid('supplier_account_id');
            $table->uuid('payslip_id');
            $table->decimal('amount', 10, 2);
            $table->timestamp('applied_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('charge_id', 'charge_applications_charge_id_idx');
            $table->index('payslip_id', 'charge_applications_payslip_id_idx');
            $table->index('supplier_account_id', 'charge_applications_supplier_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX charge_applications_charge_id_supplier_account_id_key ON public.charge_applications USING btree (charge_id, supplier_account_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('charge_applications');
        Schema::dropIfExists('charge_suppliers');
        Schema::dropIfExists('charges');
        Schema::dropIfExists('payroll_deductions');
        Schema::dropIfExists('payroll_payslips');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('payroll_suppliers');
    }
};
