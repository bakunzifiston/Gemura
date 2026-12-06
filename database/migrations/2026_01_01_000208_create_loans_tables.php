<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: loans. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('lender_account_id');
            $table->text('borrower_type');
            $table->uuid('borrower_account_id')->nullable();
            $table->text('borrower_name')->nullable();
            $table->decimal('principal', 15, 2);
            $table->decimal('amount_repaid', 15, 2)->default(DB::raw('0'));
            $table->text('currency')->default(DB::raw('\'RWF\'::text'));
            $table->text('status')->default(DB::raw('\'active\'::text'));
            $table->timestamp('disbursement_date', 3);
            $table->timestamp('due_date', 3)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('borrower_account_id', 'loans_borrower_account_id_idx');
            $table->index('borrower_type', 'loans_borrower_type_idx');
            $table->index('disbursement_date', 'loans_disbursement_date_idx');
            $table->index('lender_account_id', 'loans_lender_account_id_idx');
            $table->index('status', 'loans_status_idx');
        });

        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('loan_id');
            $table->decimal('amount', 15, 2);
            $table->timestamp('repayment_date', 3);
            $table->text('notes')->nullable();
            $table->text('source')->default(DB::raw('\'direct\'::text'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('loan_id', 'loan_repayments_loan_id_idx');
            $table->index('repayment_date', 'loan_repayments_repayment_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('loans');
    }
};
