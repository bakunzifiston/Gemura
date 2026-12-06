<?php

namespace App\Services\Market;

use App\Authorization\ActiveAccountContext;
use App\Enums\InventoryMovementReferenceType;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\InventorySale;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Community\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Marketplace orders. One order = one seller. Prices are snapshotted into the items.
 * Stock is reserved nowhere until the SELLER accepts (pending -> processing): then one inventory
 * sale + one sale_out movement per item are created in the same transaction, so an order never
 * duplicates a stock transaction and never oversells.
 * pending -> processing -> shipped -> delivered; only a pending order can be cancelled.
 */
class OrderService
{
    public const MAX_LINES = 50;

    public function __construct(private readonly AuditLogger $audit, private readonly StockService $stock, private readonly Notifier $notifier) {}

    /**
     * @param  list<array{product_id: string, quantity: int|string}>  $lines
     *
     * @throws ValidationException
     */
    public function place(array $lines, string $shippingAddress, User $user): Order
    {
        $buyer = app(ActiveAccountContext::class)->requireAccountId();

        if ($lines === [] || count($lines) > self::MAX_LINES) {
            $this->fail('lines', 'order_lines_invalid');
        }

        if (mb_strlen(trim($shippingAddress)) < 5) {
            $this->fail('shipping_address', 'shipping_required');
        }

        // The same product on several lines is one line.
        $qty = [];
        foreach ($lines as $line) {
            $qty[$line['product_id']] = ($qty[$line['product_id']] ?? 0) + (int) $line['quantity'];
        }

        return DB::transaction(function () use ($qty, $shippingAddress, $user, $buyer) {
            // Marketplace read: any account's LISTED, ACTIVE product, by id only.
            $products = Product::withoutGlobalScopes()->whereIn('id', array_keys($qty))
                ->where('is_listed_in_marketplace', true)->where('status', ProductStatus::Active->value)->whereNotNull('account_id')->get()->keyBy('id');

            if ($products->count() !== count($qty)) {
                $this->fail('lines', 'product_unavailable');
            }

            $sellers = $products->pluck('account_id')->unique();

            if ($sellers->count() !== 1) {
                $this->fail('lines', 'single_seller_only');
            }

            if ($sellers->first() === $buyer) {
                $this->fail('lines', 'own_product');
            }

            $total = '0.00';

            foreach ($qty as $id => $q) {
                if ($q < 1 || $q > 1000000) {
                    $this->fail('lines', 'quantity_invalid');
                }

                if ($q > (int) $products[$id]->stock_quantity) {
                    $this->fail('lines', 'stock_insufficient');
                }

                $total = bcadd($total, bcmul((string) $q, (string) $products[$id]->price, 2), 2);
            }

            $order = (new Order)->forceFill([
                'account_id' => $buyer, 'seller_id' => $sellers->first(), 'customer_id' => $user->getKey(),
                'status' => OrderStatus::Pending, 'total_amount' => $total, 'shipping_address' => trim($shippingAddress),
            ]);
            $order->save();

            foreach ($qty as $id => $q) {
                (new OrderItem)->forceFill(['order_id' => $order->getKey(), 'product_id' => $id, 'quantity' => $q, 'price' => $products[$id]->price])->save();
            }

            $this->audit->record('orders.placed', 'orders', (string) $order->getKey(), $user, ['seller_id' => $order->seller_id, 'total' => $total, 'lines' => count($qty)]);

            $this->notifier->toAccountMembers($order->seller_id, ['orders.edit', 'orders.manage'], __('market.notify.placed_title'), __('market.notify.placed_body'), exceptUserId: $user->getKey());

            return $order;
        });
    }

    /** Seller accepts: stock is taken out and the sales are recorded, atomically. */
    public function accept(Order $order, User $user): Order
    {
        return $this->advance($order, OrderStatus::Pending, OrderStatus::Processing, $user, function (Order $o) use ($user) {
            foreach ($o->orderItems()->orderBy('id')->get() as $item) {
                $product = $this->stock->lock($item->product_id);

                $sale = (new InventorySale)->forceFill([
                    'product_id' => $product->getKey(), 'order_id' => $o->getKey(), 'buyer_type' => 'customer', 'buyer_account_id' => $o->account_id,
                    'quantity' => bcadd((string) $item->quantity, '0', 2), 'unit_price' => $item->price, 'total_amount' => bcmul((string) $item->quantity, (string) $item->price, 2),
                    'amount_paid' => '0.00', 'payment_status' => 'unpaid', 'sale_date' => now(), 'created_by' => $user->getKey(),
                ]);
                $sale->save();

                $this->stock->move($product, InventoryMovementType::SaleOut, (int) $item->quantity, null, (string) $item->price, InventoryMovementReferenceType::InventorySale, $sale->getKey(), $user);
            }
        });
    }

    public function ship(Order $order, User $user): Order
    {
        return $this->advance($order, OrderStatus::Processing, OrderStatus::Shipped, $user);
    }

    public function deliver(Order $order, User $user): Order
    {
        return $this->advance($order, OrderStatus::Shipped, OrderStatus::Delivered, $user);
    }

    /** Either side may cancel while nothing has been committed (pending). */
    public function cancel(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user) {
            $order = $this->lock($order);
            $active = app(ActiveAccountContext::class)->requireAccountId();

            if ($order->account_id !== $active && $order->seller_id !== $active) {
                $this->fail('status', 'owner_only');
            }

            if ($order->status !== OrderStatus::Pending) {
                $this->fail('status', 'order_not_cancellable');
            }

            $order->forceFill(['status' => OrderStatus::Cancelled])->save();
            $this->audit->record('orders.cancelled', 'orders', (string) $order->getKey(), $user, ['by' => $active === $order->seller_id ? 'seller' : 'buyer']);
            $other = $active === $order->seller_id ? $order->account_id : $order->seller_id;
            $this->notifier->toAccountMembers($other, ['orders.view', 'orders.edit', 'orders.manage'], __('market.notify.status_title'), __('market.notify.status_body', ['status' => __('enums.OrderStatus.cancelled')]));

            return $order;
        });
    }

    /** @param  null|callable(Order): void  $effect */
    private function advance(Order $order, OrderStatus $from, OrderStatus $to, User $user, ?callable $effect = null): Order
    {
        return DB::transaction(function () use ($order, $from, $to, $user, $effect) {
            $order = $this->lock($order);

            if ($order->seller_id !== app(ActiveAccountContext::class)->requireAccountId()) {
                $this->fail('status', 'owner_only');
            }

            if ($order->status !== $from) {
                $this->fail('status', 'transition_not_allowed');
            }

            $effect?->__invoke($order);
            $order->forceFill(['status' => $to])->save();
            $this->audit->record('orders.'.$to->value, 'orders', (string) $order->getKey(), $user, ['from' => $from->value]);
            $this->notifier->toAccountMembers($order->account_id, ['orders.view', 'orders.create', 'orders.manage'], __('market.notify.status_title'), __('market.notify.status_body', ['status' => __('enums.OrderStatus.'.$to->value)]));

            return $order;
        });
    }

    private function lock(Order $order): Order
    {
        DB::table('orders')->where('id', $order->getKey())->lockForUpdate()->first();

        return Order::query()->findOrFail($order->getKey());
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$key}")]);
    }
}
