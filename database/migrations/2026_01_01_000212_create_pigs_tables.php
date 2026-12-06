<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: pigs. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pig_batches', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('account_id');
            $table->uuid('farm_id')->nullable();
            $table->uuid('breed_id')->nullable();
            $table->text('name');
            $table->text('code')->nullable();
            $table->date('started_at');
            $table->integer('opening_head_count');
            $table->integer('current_head_count');
            $table->rawColumn('status', 'public."PigBatchStatus"')->default(DB::raw('\'active\'::public."PigBatchStatus"'));
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('account_id', 'pig_batches_account_id_idx');
            $table->index('farm_id', 'pig_batches_farm_id_idx');
        });

        Schema::create('pig_batch_weights', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('batch_id');
            $table->date('weighed_date');
            $table->decimal('avg_weight_kg', 8, 2);
            $table->decimal('min_weight_kg', 8, 2)->nullable();
            $table->decimal('max_weight_kg', 8, 2)->nullable();
            $table->integer('animals_weighed')->nullable();
            $table->string('weight_band', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
        });
        DB::statement('CREATE UNIQUE INDEX pig_batch_weights_batch_id_weighed_date_key ON public.pig_batch_weights USING btree (batch_id, weighed_date)');

        Schema::create('pig_farrowings', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('account_id');
            $table->uuid('farm_id')->nullable();
            $table->uuid('pig_batch_id')->nullable();
            $table->uuid('sow_animal_id')->nullable();
            $table->date('farrowing_date');
            $table->integer('live_born')->default(0);
            $table->integer('stillborn')->default(0);
            $table->integer('mummified')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('account_id', 'pig_farrowings_account_id_idx');
            $table->index('farm_id', 'pig_farrowings_farm_id_idx');
            $table->index('pig_batch_id', 'pig_farrowings_pig_batch_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pig_farrowings');
        Schema::dropIfExists('pig_batch_weights');
        Schema::dropIfExists('pig_batches');
    }
};
