<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: marketplace. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->text('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('stock_quantity')->default(0);
            $table->rawColumn('status', 'public."ProductStatus"')->default(DB::raw('\'active\'::public."ProductStatus"'));
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->uuid('account_id')->nullable();
            $table->boolean('is_listed_in_marketplace')->default(false);
            $table->integer('min_stock_level')->nullable();
            $table->uuid('inventory_item_id')->nullable();
            $table->primary('id');
            $table->index('account_id', 'products_account_id_idx');
            $table->index('created_at', 'products_created_at_idx');
            $table->index('inventory_item_id', 'products_inventory_item_id_idx');
            $table->index('is_listed_in_marketplace', 'products_is_listed_in_marketplace_idx');
            $table->index('status', 'products_status_idx');
        });
        DB::statement('CREATE UNIQUE INDEX products_legacy_id_key ON public.products USING btree (legacy_id)');

        Schema::create('product_categories', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('product_id');
            $table->uuid('category_id');
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('category_id', 'product_categories_category_id_idx');
            $table->index('product_id', 'product_categories_product_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX product_categories_legacy_id_key ON public.product_categories USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX product_categories_product_id_category_id_key ON public.product_categories USING btree (product_id, category_id)');

        Schema::create('product_images', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('product_id');
            $table->text('image_url');
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('is_primary', 'product_images_is_primary_idx');
            $table->index('product_id', 'product_images_product_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX product_images_legacy_id_key ON public.product_images USING btree (legacy_id)');

        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->text('name');
            $table->text('description')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('name', 'categories_name_idx');
        });
        DB::statement('CREATE UNIQUE INDEX categories_legacy_id_key ON public.categories USING btree (legacy_id)');
        DB::statement('CREATE UNIQUE INDEX categories_name_key ON public.categories USING btree (name)');

        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('customer_id')->nullable();
            $table->uuid('seller_id')->nullable();
            $table->uuid('account_id');
            $table->decimal('total_amount', 10, 2);
            $table->rawColumn('status', 'public."OrderStatus"')->default(DB::raw('\'pending\'::public."OrderStatus"'));
            $table->text('shipping_address')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('account_id', 'orders_account_id_idx');
            $table->index('created_at', 'orders_created_at_idx');
            $table->index('customer_id', 'orders_customer_id_idx');
            $table->index('seller_id', 'orders_seller_id_idx');
            $table->index('status', 'orders_status_idx');
        });
        DB::statement('CREATE UNIQUE INDEX orders_legacy_id_key ON public.orders USING btree (legacy_id)');

        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id');
            $table->bigInteger('legacy_id')->nullable();
            $table->uuid('order_id');
            $table->uuid('product_id');
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->primary('id');
            $table->index('order_id', 'order_items_order_id_idx');
            $table->index('product_id', 'order_items_product_id_idx');
        });
        DB::statement('CREATE UNIQUE INDEX order_items_legacy_id_key ON public.order_items USING btree (legacy_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('products');
    }
};
