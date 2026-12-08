<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENHANCEMENT ENH-2 (declared in database/reference/schema_enhancements.json).
 *
 * Says HOW the owner of a ledger transaction (ENH-1 account_id) was established, so reports never present an inferred owner as
 * verified. NULL = recorded by this application for the account itself (verified at creation). Recovered transactions carry
 * sale_record / payroll_record / loan_record / inventory_record (confirmed from another record) or creator_sole_account /
 * creator_default (inferred from the user who created them). Additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_transactions', function (Blueprint $table) {
            $table->string('ownership_basis', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_transactions', function (Blueprint $table) {
            $table->dropColumn('ownership_basis');
        });
    }
};
