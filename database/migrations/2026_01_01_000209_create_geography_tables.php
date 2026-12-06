<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: geography. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->uuid('id');
            $table->string('code', 30);
            $table->string('name', 255);
            $table->rawColumn('location_type', 'public."LocationType"');
            $table->uuid('parent_id')->nullable();
            $table->primary('id');
            $table->unique('code', 'locations_code_key');
            $table->index('location_type', 'locations_location_type_idx');
            $table->index('parent_id', 'locations_parent_id_idx');
        });

        Schema::create('regional_supervisor_districts', function (Blueprint $table) {
            $table->uuid('id')->default(DB::raw('gen_random_uuid()'));
            $table->uuid('user_id');
            $table->uuid('district_location_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('district_location_id', 'regional_supervisor_districts_district_location_id_idx');
            $table->index('user_id', 'regional_supervisor_districts_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX regional_supervisor_districts_user_id_district_location_id_key ON public.regional_supervisor_districts USING btree (user_id, district_location_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('regional_supervisor_districts');
        Schema::dropIfExists('locations');
    }
};
