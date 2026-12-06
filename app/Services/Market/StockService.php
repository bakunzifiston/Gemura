<?php

namespace App\Services\Market;

use App\Enums\InventoryMovementReferenceType;
use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only way stock changes. Every change is one movement row plus the new stock level, in one
 * transaction, under a lock on the product. Stock can never go below zero, so nothing can be oversold.
 */
class StockService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Records a movement. The caller must already hold a transaction and the product lock (see lock()).
     *
     * @throws ValidationException
     */
    public function move(Product $product, InventoryMovementType $type, int $quantity, ?string $description, ?string $unitPrice, InventoryMovementReferenceType $referenceType, ?string $referenceId, User $user): InventoryMovement
    {
        if ($quantity < 1) {
            $this->fail('quantity', 'quantity_invalid');
        }

        $delta = match ($type) {
            InventoryMovementType::AdjustmentIn, InventoryMovementType::PurchaseIn, InventoryMovementType::TransferIn => $quantity,
            default => -$quantity,
        };
        $after = (int) $product->stock_quantity + $delta;

        if ($after < 0) {
            $this->fail('quantity', 'stock_insufficient');
        }

        $movement = (new InventoryMovement)->forceFill([
            'product_id' => $product->getKey(), 'movement_type' => $type, 'quantity' => $quantity, 'description' => $description,
            'unit_price' => $unitPrice, 'reference_type' => $referenceType, 'reference_id' => $referenceId,
            'movement_date' => now(), 'created_by' => $user->getKey(),
        ]);
        $movement->save();

        $status = $product->status;
        if ($after === 0 && $status === ProductStatus::Active) {
            $status = ProductStatus::OutOfStock;
        } elseif ($after > 0 && $status === ProductStatus::OutOfStock) {
            $status = ProductStatus::Active;
        }

        $product->forceFill(['stock_quantity' => $after, 'status' => $status, 'updated_by' => $user->getKey()])->save();

        $this->audit->record('inventory.stock_moved', 'products', (string) $product->getKey(), $user, [
            'type' => $type->value, 'quantity' => $quantity, 'stock_before' => $after - $delta, 'stock_after' => $after, 'reference' => $referenceType->value,
        ]);

        return $movement;
    }

    /** A manual stock correction or purchase. */
    public function adjust(Product $product, InventoryMovementType $type, int $quantity, string $reason, ?string $unitPrice, User $user): Product
    {
        if (! in_array($type, [InventoryMovementType::AdjustmentIn, InventoryMovementType::AdjustmentOut, InventoryMovementType::PurchaseIn], true)) {
            $this->fail('type', 'movement_type_unsupported');
        }

        if (mb_strlen(trim($reason)) < 3) {
            $this->fail('reason', 'reason_required');
        }

        return DB::transaction(function () use ($product, $type, $quantity, $reason, $unitPrice, $user) {
            $product = $this->lock($product->getKey());
            $this->move($product, $type, $quantity, trim($reason), $unitPrice, $type === InventoryMovementType::PurchaseIn ? InventoryMovementReferenceType::Purchase : InventoryMovementReferenceType::StockAdjustment, null, $user);

            return $product->refresh();
        });
    }

    /** Row lock + fresh state (scoped to the seller's account). */
    public function lock(string $productId): Product
    {
        DB::table('products')->where('id', $productId)->lockForUpdate()->first();

        return Product::query()->findOrFail($productId);
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
