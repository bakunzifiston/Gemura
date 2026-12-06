<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\Product;
use App\Services\Community\Notifier;
use Illuminate\Console\Command;

/** One notification per low product until the previous one has been read. */
class NotifyLowStock extends Command
{
    protected $signature = 'gemura:inventory:low-stock';

    protected $description = 'Notifies inventory managers of products at or below their low-stock level';

    public function handle(Notifier $notifier): int
    {
        $sent = 0;
        $products = Product::withoutGlobalScopes()->whereNotNull('account_id')->whereNotNull('min_stock_level')->whereColumn('stock_quantity', '<=', 'min_stock_level')->where('status', '!=', 'inactive')->get();

        foreach ($products as $product) {
            $message = __('community.notify.low_stock_body', ['product' => $product->name, 'stock' => $product->stock_quantity]);
            $already = Notification::withoutGlobalScopes()->where('status', 'unread')->where('message', $message)->exists();

            if (! $already) {
                $sent += $notifier->toAccountMembers($product->account_id, ['manage_inventory', 'view_inventory'], __('community.notify.low_stock_title'), $message, NotificationType::Warning);
            }
        }

        $this->info("Notifications sent: {$sent}");

        return self::SUCCESS;
    }
}
