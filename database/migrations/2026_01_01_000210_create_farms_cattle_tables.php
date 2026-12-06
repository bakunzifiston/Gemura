<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: farms_cattle. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->text('name');
            $table->text('code')->nullable();
            $table->text('description')->nullable();
            $table->text('location')->nullable();
            $table->rawColumn('status', 'public."FarmStatus"')->default(DB::raw('\'active\'::public."FarmStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('location_id')->nullable();
            $table->primary('id');
            $table->unique('code', 'farms_code_key');
            $table->index('account_id', 'farms_account_id_idx');
            $table->index('location_id', 'farms_location_id_idx');
            $table->index('status', 'farms_status_idx');
        });

        Schema::create('farm_species_focus', function (Blueprint $table) {
            $table->uuid('farm_id');
            $table->uuid('species_id');
            $table->rawColumn('modes', 'public."FarmProductionMode"[]')->nullable();
            $table->primary(['farm_id', 'species_id']);
            $table->index('species_id', 'farm_species_focus_species_id_idx');
        });

        Schema::create('species', function (Blueprint $table) {
            $table->uuid('id');
            $table->string('code', 50);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestampTz('created_at', 6)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('code', 'species_code_idx');
        });
        DB::statement('CREATE UNIQUE INDEX species_code_key ON public.species USING btree (code)');

        Schema::create('breeds', function (Blueprint $table) {
            $table->uuid('id');
            $table->text('name');
            $table->text('code');
            $table->text('description')->nullable();
            $table->timestampTz('created_at', 6)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('species_id');
            $table->primary('id');
            $table->index('code', 'breeds_code_idx');
            $table->index('species_id', 'breeds_species_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX breeds_code_key ON public.breeds USING btree (code)');

        Schema::create('animals', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->text('tag_number');
            $table->text('name')->nullable();
            $table->rawColumn('gender', 'public."AnimalGender"');
            $table->timestamp('date_of_birth', 3);
            $table->rawColumn('source', 'public."AnimalSource"');
            $table->timestamp('purchase_date', 3)->nullable();
            $table->decimal('purchase_price', 10, 2)->nullable();
            $table->uuid('mother_id')->nullable();
            $table->uuid('father_id')->nullable();
            $table->rawColumn('status', 'public."AnimalStatus"')->default(DB::raw('\'active\'::public."AnimalStatus"'));
            $table->text('photo_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('farm_id')->nullable();
            $table->uuid('breed_id');
            $table->uuid('species_id');
            $table->primary('id');
            $table->index('account_id', 'animals_account_id_idx');
            $table->index('breed_id', 'animals_breed_id_idx');
            $table->index('farm_id', 'animals_farm_id_idx');
            $table->index('gender', 'animals_gender_idx');
            $table->index('species_id', 'animals_species_id_idx');
            $table->index('status', 'animals_status_idx');
        });
        DB::statement('CREATE UNIQUE INDEX animals_account_id_tag_number_key ON public.animals USING btree (account_id, tag_number)');

        Schema::create('animal_weights', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('animal_id');
            $table->decimal('weight_kg', 6, 2);
            $table->timestamp('recorded_at', 3);
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('animal_id', 'animal_weights_animal_id_idx');
            $table->index('recorded_at', 'animal_weights_recorded_at_idx');
        });

        Schema::create('animal_health', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('animal_id');
            $table->rawColumn('event_type', 'public."HealthEventType"');
            $table->timestamp('event_date', 3);
            $table->text('description');
            $table->text('diagnosis')->nullable();
            $table->text('treatment')->nullable();
            $table->text('medicine_name')->nullable();
            $table->text('dosage')->nullable();
            $table->text('administered_by')->nullable();
            $table->timestamp('next_due_date', 3)->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->text('vet_first_name')->nullable();
            $table->text('vet_last_name')->nullable();
            $table->text('vet_phone')->nullable();
            $table->uuid('vet_user_id')->nullable();
            $table->primary('id');
            $table->index('animal_id', 'animal_health_animal_id_idx');
            $table->index('event_date', 'animal_health_event_date_idx');
            $table->index('event_type', 'animal_health_event_type_idx');
            $table->index('next_due_date', 'animal_health_next_due_date_idx');
            $table->index('vet_user_id', 'animal_health_vet_user_id_idx');
        });

        Schema::create('animal_breeding', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('animal_id');
            $table->date('breeding_date');
            $table->rawColumn('method', 'public."BreedingMethod"');
            $table->uuid('bull_animal_id')->nullable();
            $table->text('bull_name')->nullable();
            $table->text('semen_code')->nullable();
            $table->date('expected_calving_date')->nullable();
            $table->rawColumn('outcome', 'public."BreedingOutcome"')->nullable()->default(DB::raw('\'unknown\'::public."BreedingOutcome"'));
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->date('heat_date')->nullable();
            $table->primary('id');
            $table->index('animal_id', 'animal_breeding_animal_id_idx');
            $table->index('breeding_date', 'animal_breeding_breeding_date_idx');
            $table->index('expected_calving_date', 'animal_breeding_expected_calving_date_idx');
        });

        Schema::create('animal_calving', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('mother_id');
            $table->date('calving_date');
            $table->uuid('calf_id')->nullable();
            $table->rawColumn('outcome', 'public."CalvingOutcome"');
            $table->rawColumn('gender', 'public."AnimalGender"')->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->unique('calf_id', 'animal_calving_calf_id_key');
            $table->index('calf_id', 'animal_calving_calf_id_idx');
            $table->index('calving_date', 'animal_calving_calving_date_idx');
            $table->index('mother_id', 'animal_calving_mother_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_calving');
        Schema::dropIfExists('animal_breeding');
        Schema::dropIfExists('animal_health');
        Schema::dropIfExists('animal_weights');
        Schema::dropIfExists('animals');
        Schema::dropIfExists('breeds');
        Schema::dropIfExists('species');
        Schema::dropIfExists('farm_species_focus');
        Schema::dropIfExists('farms');
    }
};
