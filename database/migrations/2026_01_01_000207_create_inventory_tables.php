<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module: inventory. Tables are created without foreign keys; see 2026_01_01_000900_add_foreign_keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_item_categories', function (Blueprint $table) {
            $table->uuid('id');
            $table->text('name');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('sort_order', 'inventory_item_categories_sort_order_idx');
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('category_id');
            $table->text('name');
            $table->text('code')->nullable();
            $table->text('unit')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->primary('id');
            $table->index('category_id', 'inventory_items_category_id_idx');
            $table->index('is_active', 'inventory_items_is_active_idx');
            $table->index('sort_order', 'inventory_items_sort_order_idx');
        });

        Schema::create('inventory_sales', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('product_id');
            $table->uuid('order_id')->nullable();
            $table->rawColumn('buyer_type', 'public."InventorySaleBuyerType"');
            $table->uuid('buyer_account_id')->nullable();
            $table->text('buyer_name')->nullable();
            $table->text('buyer_phone')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('amount_paid', 10, 2)->default(DB::raw('0'));
            $table->rawColumn('payment_status', 'public."InventorySalePaymentStatus"')->default(DB::raw('\'unpaid\'::public."InventorySalePaymentStatus"'));
            $table->timestamp('sale_date', 3);
            $table->text('notes')->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at', 3);
            $table->uuid('created_by')->nullable();
            $table->primary('id');
            $table->index('buyer_account_id', 'inventory_sales_buyer_account_id_idx');
            $table->index('buyer_type', 'inventory_sales_buyer_type_idx');
            $table->index('order_id', 'inventory_sales_order_id_idx');
            $table->index('payment_status', 'inventory_sales_payment_status_idx');
            $table->index('product_id', 'inventory_sales_product_id_idx');
            $table->index('sale_date', 'inventory_sales_sale_date_idx');
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('product_id');
            $table->rawColumn('movement_type', 'public."InventoryMovementType"');
            $table->integer('quantity');
            $table->rawColumn('reference_type', 'public."InventoryMovementReferenceType"');
            $table->uuid('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->timestamp('created_at', 3)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->uuid('created_by')->nullable();
            $table->timestampTz('movement_date', 6)->default(DB::raw('now()'));
            $table->primary('id');
            $table->index('created_at', 'inventory_movements_created_at_idx');
            $table->index('movement_date', 'inventory_movements_movement_date_idx');
            $table->index('movement_type', 'inventory_movements_movement_type_idx');
            $table->index('product_id', 'inventory_movements_product_id_idx');
            $table->index('reference_type', 'inventory_movements_reference_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_sales');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_item_categories');
    }
};
