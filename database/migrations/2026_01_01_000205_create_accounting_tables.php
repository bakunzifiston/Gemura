<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: accounting. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->uuid('id');
            $table->text('code');
            $table->text('name');
            $table->text('account_type');
            $table->uuid('parent_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('account_type', 'chart_of_accounts_account_type_idx');
            $table->index('code', 'chart_of_accounts_code_idx');
            $table->index('parent_id', 'chart_of_accounts_parent_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX chart_of_accounts_code_key ON public.chart_of_accounts USING btree (code)');

        Schema::create('accounting_transactions', function (Blueprint $table) {
            $table->uuid('id');
            $table->timestamp('transaction_date', 3);
            $table->text('reference_number')->nullable();
            $table->text('description')->nullable();
            $table->decimal('total_amount', 15, 2);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->decimal('dairy_share_pct', 5, 2)->nullable();
            $table->rawColumn('cost_tags', 'text[]')->default(DB::raw('ARRAY[]::text[]'));
            $table->uuid('farm_id')->nullable();
            $table->primary('id');
            $table->index('created_at', 'accounting_transactions_created_at_idx');
            $table->index('farm_id', 'accounting_transactions_farm_id_idx');
            $table->index('reference_number', 'accounting_transactions_reference_number_idx');
            $table->index('transaction_date', 'accounting_transactions_transaction_date_idx');
        });
        DB::statement('CREATE UNIQUE INDEX accounting_transactions_reference_number_key ON public.accounting_transactions USING btree (reference_number)');

        Schema::create('accounting_transaction_entries', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('transaction_id');
            $table->uuid('account_id');
            $table->decimal('debit_amount', 15, 2)->nullable();
            $table->decimal('credit_amount', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('account_id', 'accounting_transaction_entries_account_id_idx');
            $table->index('transaction_id', 'accounting_transaction_entries_transaction_id_idx');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id');
            $table->text('entity_type');
            $table->text('entity_id');
            $table->text('action');
            $table->uuid('user_id')->nullable();
            $table->jsonb('changes')->nullable();
            $table->text('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('action', 'audit_logs_action_idx');
            $table->index('created_at', 'audit_logs_created_at_idx');
            $table->index(['entity_type', 'entity_id'], 'audit_logs_entity_type_entity_id_idx');
            $table->index('user_id', 'audit_logs_user_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('accounting_transaction_entries');
        Schema::dropIfExists('accounting_transactions');
        Schema::dropIfExists('chart_of_accounts');
    }
};
