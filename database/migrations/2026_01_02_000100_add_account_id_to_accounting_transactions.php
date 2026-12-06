<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENHANCEMENT ENH-1 (declared in database/reference/schema_enhancements.json).
 *
 * The source schema gives ledger transactions no owner, so books of different accounts cannot be
 * isolated reliably (created_by is ambiguous for users with several accounts). This adds a NULLABLE
 * owner column: purely additive, ignored by anything that does not know it, and rows without it are
 * invisible to every account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_transactions', function (Blueprint $table) {
            $table->uuid('account_id')->nullable();
            $table->index('account_id', 'accounting_transactions_account_id_idx');
            $table->foreign('account_id', 'accounting_transactions_account_id_fkey')
                ->references('id')->on('accounts')->onUpdate('cascade')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_transactions', function (Blueprint $table) {
            $table->dropForeign('accounting_transactions_account_id_fkey');
            $table->dropIndex('accounting_transactions_account_id_idx');
            $table->dropColumn('account_id');
        });
    }
};
