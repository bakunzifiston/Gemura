# Marketplace & inventory operations (Phase 5A)

Scope: `products`, `product_categories`, `product_images`, `categories`, `inventory_movements`, `inventory_sales`, `orders`, `order_items`, plus the `inventory_debt` payroll deduction. No schema change. (`inventory_items` stays the platform catalogue from Phase 4.) Community tables are Phase 5B.

## Tenancy
| Table | Isolation |
|---|---|
| products | `account_id` (BelongsToAccount) |
| product_categories, product_images, inventory_movements | through the parent product |
| inventory_sales | seller = owner of the product, or the buyer account (`InventorySaleScope`) |
| orders | both parties (`account_id` = buyer account, `seller_id` = seller account) |
| order_items | through the order |
| categories | global reference data (`platform.reference_data.manage`) |

The marketplace is the one deliberate cross-account read (`MarketplaceService`): listed + active products only, a fixed list of public columns, seller name, first image. Cost, other sellers' stock history and unlisted products are never exposed.

## Permissions
Inventory uses the production codes `view_inventory` / `manage_inventory`; orders use the new `orders` module: `view`, `create` (= buy), `edit` (= fulfil as seller), `manage`.

## Rules
- **Stock only moves through `StockService`**: one movement row + the new level, in one transaction, under a row lock; below zero is refused, so overselling is impossible. The product form cannot set stock. `out_of_stock` is derived (0 units → out of stock, restock → active; `inactive` is never changed automatically).
- Manual movement types: `purchase_in`, `adjustment_in`, `adjustment_out` (reason required). `sale_out` is written only by sales.
- **Inventory sale**: creating it writes the `sale_out` movement in the same transaction; buyer is a supplier/customer of the seller (existing relationship) or a named walk-in; no future dates; price defaults to the product price. Payments are `unpaid → partial → paid`, never above the total; only the seller collects. Sales are never edited or deleted (`ProductService` refuses to delete a product with history).
- **Orders**: one seller per order, 1–50 lines, not your own products, listed + active + in stock; prices are snapshotted. Stock is **not** reserved at placement. `pending → processing` (seller accepts) creates one inventory sale and one `sale_out` movement per item in the same transaction (fails whole if any item lacks stock); then `shipped → delivered`. Either party may cancel a *pending* order only. This avoids duplicating a stock transaction between orders and sales.
- **Images**: re-encoded to JPEG (EXIF stripped), private disk, ≤ 8 per product, first is primary, served only through authorized routes (owner, or marketplace route for listed active products).
- **Payroll**: an unpaid payslip can deduct an `inventory_debt` — the supplier's unpaid inventory sale from the paying account — recorded as a payment on the sale in the same transaction; once per sale per payslip; ≤ outstanding and ≤ net.

## Delegated decisions / open items
- **U25** order column semantics are assumed from production data: `account_id` = buyer account, `seller_id` = seller account, `customer_id` = ordering user.
- **U26** returns and cancellation after acceptance are unsupported (no reversal movement defined); `returned` exists in the enum but nothing sets it.
- **U27** inventory sales cannot be corrected after the fact (no reversal flow defined).
- **U28** the schema has no cost price: stock value is at *selling* price.
- **U29** legacy products have no opening movement, so their stock cannot be reconciled with movements.
- Low-stock *notifications* are delivered with the notifications centre (Phase 5B); the summary page shows low stock now.
- Product `price` snapshot only at order time; no multi-currency (RWF).

## Tests
`tests/Feature/Market/MarketplaceInventoryTest.php` (23 tests): stock integrity, oversell refusal, sales/payments, order lifecycle and atomic acceptance, cross-account isolation, marketplace visibility, images, summary, payroll `inventory_debt`. Mutation-checked: removing the stock floor or the own-product rule fails tests.
