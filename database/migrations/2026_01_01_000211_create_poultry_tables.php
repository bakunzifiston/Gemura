<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: poultry. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poultry_flocks', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('account_id');
            $table->uuid('farm_id')->nullable();
            $table->uuid('breed_id')->nullable();
            $table->text('name');
            $table->text('code')->nullable();
            $table->date('started_at');
            $table->integer('opening_head_count');
            $table->integer('current_head_count');
            $table->rawColumn('status', 'public."PoultryFlockStatus"')->default(DB::raw('\'active\'::public."PoultryFlockStatus"'));
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('account_id', 'poultry_flocks_account_id_idx');
            $table->index('farm_id', 'poultry_flocks_farm_id_idx');
        });

        Schema::create('flock_daily_records', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('flock_id');
            $table->date('record_date');
            $table->integer('eggs_collected')->default(0);
            $table->integer('mortality_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('record_date', 'flock_daily_records_record_date_idx');
        });
        DB::statement('CREATE UNIQUE INDEX flock_daily_records_flock_id_record_date_key ON public.flock_daily_records USING btree (flock_id, record_date)');

        Schema::create('flock_movements', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('flock_id');
            $table->date('movement_date');
            $table->rawColumn('type', 'public."FlockMovementType"');
            $table->integer('quantity');
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('flock_id', 'flock_movements_flock_id_idx');
            $table->index('movement_date', 'flock_movements_movement_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flock_movements');
        Schema::dropIfExists('flock_daily_records');
        Schema::dropIfExists('poultry_flocks');
    }
};
