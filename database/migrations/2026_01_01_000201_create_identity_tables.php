<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: identity. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->text('code')->nullable();
            $table->text('name');
            $table->rawColumn('type', 'public."AccountType"')->default(DB::raw('\'tenant\'::public."AccountType"'));
            $table->uuid('parent_id')->nullable();
            $table->rawColumn('status', 'public."AccountStatus"')->default(DB::raw('\'active\'::public."AccountStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->text('bank_name')->nullable();
            $table->text('bank_account_number')->nullable();
            $table->uuid('operational_location_id')->nullable();
            $table->uuid('operational_district_id')->nullable();
            $table->uuid('regional_supervisor_user_id')->nullable();
            $table->primary('id');
            $table->index('code', 'accounts_code_idx');
            $table->index('created_at', 'accounts_created_at_idx');
            $table->index('operational_district_id', 'accounts_operational_district_id_idx');
            $table->index('operational_location_id', 'accounts_operational_location_id_idx');
            $table->index('parent_id', 'accounts_parent_id_idx');
            $table->index('regional_supervisor_user_id', 'accounts_regional_supervisor_user_id_idx');
            $table->index('status', 'accounts_status_idx');
            $table->index('type', 'accounts_type_idx');
        });
        DB::statement('CREATE UNIQUE INDEX accounts_code_key ON public.accounts USING btree (code)');
        DB::statement('CREATE UNIQUE INDEX accounts_legacy_id_key ON public.accounts USING btree (legacy_id)');

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->text('code')->nullable();
            $table->text('name');
            $table->text('phone')->nullable();
            $table->text('email')->nullable();
            $table->text('nid')->nullable();
            $table->text('address')->nullable();
            $table->text('password_hash');
            $table->text('token')->nullable();
            $table->timestamp('last_login', 3)->nullable();
            $table->text('last_login_ip')->nullable();
            $table->text('last_login_device')->nullable();
            $table->rawColumn('status', 'public."UserStatus"')->default(DB::raw('\'active\'::public."UserStatus"'));
            $table->uuid('default_account_id')->nullable();
            $table->text('province')->nullable();
            $table->text('district')->nullable();
            $table->text('sector')->nullable();
            $table->text('cell')->nullable();
            $table->text('village')->nullable();
            $table->text('id_number')->nullable();
            $table->text('id_front_photo_url')->nullable();
            $table->text('id_back_photo_url')->nullable();
            $table->text('selfie_photo_url')->nullable();
            $table->rawColumn('kyc_status', 'public."KycStatus"')->default(DB::raw('\'pending\'::public."KycStatus"'));
            $table->timestamp('kyc_verified_at', 3)->nullable();
            $table->uuid('kyc_verified_by')->nullable();
            $table->text('kyc_rejection_reason')->nullable();
            $table->rawColumn('account_type', 'public."UserAccountType"')->default(DB::raw('\'mcc\'::public."UserAccountType"'));
            $table->integer('referred_by')->nullable();
            $table->integer('onboarded_by')->nullable();
            $table->text('referral_code')->nullable();
            $table->integer('referral_count')->default(0);
            $table->integer('onboarded_count')->default(0);
            $table->integer('total_points')->default(0);
            $table->integer('available_points')->default(0);
            $table->rawColumn('registration_type', 'public."RegistrationType"')->default(DB::raw('\'self\'::public."RegistrationType"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->integer('immis_member_id')->nullable();
            $table->timestamp('immis_linked_at', 3)->nullable();
            $table->text('first_name');
            $table->text('last_name');
            $table->string('supplier_segment', 32)->nullable();
            $table->primary('id');
            $table->index('account_type', 'users_account_type_idx');
            $table->index('code', 'users_code_idx');
            $table->index('created_at', 'users_created_at_idx');
            $table->index('default_account_id', 'users_default_account_id_idx');
            $table->index('email', 'users_email_idx');
            $table->index('kyc_status', 'users_kyc_status_idx');
            $table->index('last_login', 'users_last_login_idx');
            $table->index('phone', 'users_phone_idx');
            $table->index('status', 'users_status_idx');
        });
        DB::statement('CREATE UNIQUE INDEX users_code_key ON public.users USING btree (code)');
        DB::statement('CREATE UNIQUE INDEX users_immis_member_id_key ON public.users USING btree (immis_member_id)');
        DB::statement('CREATE UNIQUE INDEX users_legacy_id_key ON public.users USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX users_phone_key ON public.users USING btree (phone)');
        DB::statement('CREATE UNIQUE INDEX users_referral_code_key ON public.users USING btree (referral_code)');

        Schema::create('platform_permissions', function (Blueprint $table) {
            $table->uuid('id');
            $table->string('code', 100);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('category', 100)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('category', 'platform_permissions_category_idx');
        });
        DB::statement('CREATE UNIQUE INDEX platform_permissions_code_key ON public.platform_permissions USING btree (code)');

        Schema::create('platform_roles', function (Blueprint $table) {
            $table->uuid('id');
            $table->string('slug', 64);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_assignable')->default(true);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('is_active', 'platform_roles_is_active_idx');
        });
        DB::statement('CREATE UNIQUE INDEX platform_roles_slug_key ON public.platform_roles USING btree (slug)');

        Schema::create('platform_role_permissions', function (Blueprint $table) {
            $table->uuid('platform_role_id');
            $table->uuid('platform_permission_id');
            $table->primary(['platform_role_id', 'platform_permission_id']);
            $table->index('platform_permission_id', 'platform_role_permissions_platform_permission_id_idx');
        });

        Schema::create('user_accounts', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('user_id');
            $table->uuid('account_id');
            $table->string('role', 64)->default(DB::raw('\'supplier\'::character varying'));
            $table->jsonb('permissions')->nullable();
            $table->rawColumn('status', 'public."UserAccountStatus"')->default(DB::raw('\'active\'::public."UserAccountStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('platform_role_id')->nullable();
            $table->uuid('linked_umucunda_supplier_account_id')->nullable();
            $table->primary('id');
            $table->index('account_id', 'user_accounts_account_id_idx');
            $table->index('linked_umucunda_supplier_account_id', 'user_accounts_linked_umucunda_supplier_account_id_idx');
            $table->index('platform_role_id', 'user_accounts_platform_role_id_idx');
            $table->index('role', 'user_accounts_role_idx');
            $table->index('status', 'user_accounts_status_idx');
            $table->index('user_id', 'user_accounts_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX user_accounts_legacy_id_key ON public.user_accounts USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX user_accounts_user_id_account_id_key ON public.user_accounts USING btree (user_id, account_id)');

        Schema::create('account_memberships', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('account_id');
            $table->uuid('user_id');
            $table->rawColumn('status', 'public."AccountMembershipStatus"')->default(DB::raw('\'active\'::public."AccountMembershipStatus"'));
            $table->timestamp('member_since', 3)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->primary('id');
            $table->index('account_id', 'account_memberships_account_id_idx');
            $table->index('status', 'account_memberships_status_idx');
            $table->index('user_id', 'account_memberships_user_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX account_memberships_account_id_user_id_key ON public.account_memberships USING btree (account_id, user_id)');

        Schema::create('suppliers_customers', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('supplier_account_id');
            $table->uuid('customer_account_id');
            $table->decimal('price_per_liter', 10, 2);
            $table->decimal('average_supply_quantity', 10, 2)->default(DB::raw('0'));
            $table->rawColumn('relationship_status', 'public."RelationshipStatus"')->default(DB::raw('\'active\'::public."RelationshipStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->primary('id');
            $table->index('customer_account_id', 'suppliers_customers_customer_account_id_idx');
            $table->index('relationship_status', 'suppliers_customers_relationship_status_idx');
            $table->index('supplier_account_id', 'suppliers_customers_supplier_account_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX suppliers_customers_legacy_id_key ON public.suppliers_customers USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX suppliers_customers_supplier_account_id_customer_account_id_key ON public.suppliers_customers USING btree (supplier_account_id, customer_account_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers_customers');
        Schema::dropIfExists('account_memberships');
        Schema::dropIfExists('user_accounts');
        Schema::dropIfExists('platform_role_permissions');
        Schema::dropIfExists('platform_roles');
        Schema::dropIfExists('platform_permissions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('accounts');
    }
};
