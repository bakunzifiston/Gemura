# Database Enum Reference

Sources: `Gemura ERD.svg` and the schema section of `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12 dump). Only schema was analysed; no row data is reproduced in these documents (only per-table row counts).

42 PostgreSQL enum types exist. **None of the enum-typed columns are drawn in the ERD** (see DATABASE_ANALYSIS.md §4). Laravel has no native PostgreSQL enum support in the schema builder; they must be created with `DB::statement('CREATE TYPE …')` to preserve behaviour.

## AccountMembershipStatus

Values: `pending`, `active`, `inactive`

Used by: `account_memberships.status`

## AccountStatus

Values: `active`, `inactive`

Used by: `accounts.status`

## AccountType

Values: `tenant`, `branch`, `admin`

Used by: `accounts.type`

## AnimalGender

Values: `male`, `female`

Used by: `animal_calving.gender`, `animals.gender`

## AnimalSource

Values: `born_on_farm`, `purchased`, `donated`, `other`

Used by: `animals.source`

## AnimalStatus

Values: `active`, `lactating`, `dry`, `pregnant`, `sick`, `sold`, `dead`, `culled`

Used by: `animals.status`

## BreedingMethod

Values: `natural`, `artificial_insemination`

Used by: `animal_breeding.method`

## BreedingOutcome

Values: `pregnant`, `not_pregnant`, `unknown`

Used by: `animal_breeding.outcome`

## CalvingOutcome

Values: `live`, `stillborn`, `aborted`

Used by: `animal_calving.outcome`

## FarmProductionMode

Values: `dairy`, `meat`, `eggs`, `breeding`

Used by: `farm_species_focus.modes`

## FarmStatus

Values: `active`, `inactive`, `archived`

Used by: `farms.status`

## FeedPostStatus

Values: `active`, `inactive`, `deleted`

Used by: `feed_comments.status`, `feed_posts.status`

## FeedStoryStatus

Values: `active`, `inactive`, `expired`

Used by: `feed_stories.status`

## FlockMovementType

Values: `intake`, `sale`, `transfer_out`, `transfer_in`, `adjustment`

Used by: `flock_movements.type`

## HealthEventType

Values: `vaccination`, `treatment`, `deworming`, `examination`, `surgery`, `injury`, `illness`, `other`

Used by: `animal_health.event_type`

## InteractionType

Values: `like`, `share`, `comment`, `bookmark`

Used by: `feed_interactions.interaction_type`

## InventoryMovementReferenceType

Values: `inventory_sale`, `stock_adjustment`, `purchase`, `transfer`

Used by: `inventory_movements.reference_type`

## InventoryMovementType

Values: `sale_out`, `adjustment_in`, `adjustment_out`, `purchase_in`, `transfer_in`, `transfer_out`

Used by: `inventory_movements.movement_type`

## InventorySaleBuyerType

Values: `supplier`, `customer`, `other`

Used by: `inventory_sales.buyer_type`

## InventorySalePaymentStatus

Values: `paid`, `partial`, `unpaid`

Used by: `inventory_sales.payment_status`

## KycStatus

Values: `pending`, `verified`, `rejected`

Used by: `users.kyc_status`

## LocationType

Values: `COUNTRY`, `PROVINCE`, `DISTRICT`, `SECTOR`, `CELL`, `VILLAGE`

Used by: `locations.location_type`

## MccDeliverySourceType

Values: `direct`, `umucunda_a`, `umucunda_b`

Used by: `mcc_gate_deliveries.source_type`

## MccMilkManifestStatus

Values: `draft`, `submitted`, `accepted`, `rejected`, `superseded`

Used by: `mcc_milk_manifests.status`

## MccMilkTestOutcome

Values: `pending`, `accepted`, `rejected`

Used by: `mcc_milk_test_results.outcome`

## MccOnboardingReviewStatus

Values: `pending`, `approved`, `rejected`, `needs_changes`

Used by: `mcc_onboarding_submissions.review_status`

## MccSourceResolutionStatus

Values: `unresolved`, `resolved`, `secondary_test`, `frozen`, `auto_zero`

Used by: `mcc_milk_test_results.source_resolution_status`

## MilkSaleStatus

Values: `pending`, `accepted`, `rejected`, `cancelled`, `deleted`

Used by: `milk_sales.status`

## NotificationStatus

Values: `unread`, `read`, `archived`

Used by: `notifications.status`

## NotificationType

Values: `info`, `warning`, `error`, `success`

Used by: `notifications.type`

## OrderStatus

Values: `pending`, `processing`, `shipped`, `delivered`, `cancelled`, `returned`

Used by: `orders.status`

## PigBatchStatus

Values: `active`, `closed`, `archived`

Used by: `pig_batches.status`

## PoultryFlockStatus

Values: `active`, `closed`, `archived`

Used by: `poultry_flocks.status`

## ProductStatus

Values: `active`, `inactive`, `out_of_stock`

Used by: `products.status`

## RegistrationType

Values: `self`, `referred`, `onboarded`

Used by: `users.registration_type`

## RelationshipStatus

Values: `active`, `inactive`

Used by: `suppliers_customers.relationship_status`

## SupplierTransferStatus

Values: `submitted`, `accepted`, `partially_accepted`, `rejected`

Used by: `supplier_transfers.status`

## UserAccountStatus

Values: `active`, `inactive`

Used by: `user_accounts.status`

## UserAccountType

Values: `mcc`, `agent`, `collector`, `veterinarian`, `supplier`, `customer`, `farmer`, `owner`

Used by: `users.account_type`

## UserStatus

Values: `active`, `inactive`

Used by: `users.status`

## WalletStatus

Values: `active`, `inactive`

Used by: `wallets.status`

## WalletType

Values: `saving`, `regular`

Used by: `wallets.type`
