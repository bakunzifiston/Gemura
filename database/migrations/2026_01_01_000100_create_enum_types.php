<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PostgreSQL enum types, reproduced exactly from the source schema.
     */
    public function up(): void
    {
        DB::statement('CREATE TYPE public."AccountMembershipStatus" AS ENUM ('.'\'pending\', \'active\', \'inactive\''.')');
        DB::statement('CREATE TYPE public."AccountStatus" AS ENUM ('.'\'active\', \'inactive\''.')');
        DB::statement('CREATE TYPE public."AccountType" AS ENUM ('.'\'tenant\', \'branch\', \'admin\''.')');
        DB::statement('CREATE TYPE public."AnimalGender" AS ENUM ('.'\'male\', \'female\''.')');
        DB::statement('CREATE TYPE public."AnimalSource" AS ENUM ('.'\'born_on_farm\', \'purchased\', \'donated\', \'other\''.')');
        DB::statement('CREATE TYPE public."AnimalStatus" AS ENUM ('.'\'active\', \'lactating\', \'dry\', \'pregnant\', \'sick\', \'sold\', \'dead\', \'culled\''.')');
        DB::statement('CREATE TYPE public."BreedingMethod" AS ENUM ('.'\'natural\', \'artificial_insemination\''.')');
        DB::statement('CREATE TYPE public."BreedingOutcome" AS ENUM ('.'\'pregnant\', \'not_pregnant\', \'unknown\''.')');
        DB::statement('CREATE TYPE public."CalvingOutcome" AS ENUM ('.'\'live\', \'stillborn\', \'aborted\''.')');
        DB::statement('CREATE TYPE public."FarmProductionMode" AS ENUM ('.'\'dairy\', \'meat\', \'eggs\', \'breeding\''.')');
        DB::statement('CREATE TYPE public."FarmStatus" AS ENUM ('.'\'active\', \'inactive\', \'archived\''.')');
        DB::statement('CREATE TYPE public."FeedPostStatus" AS ENUM ('.'\'active\', \'inactive\', \'deleted\''.')');
        DB::statement('CREATE TYPE public."FeedStoryStatus" AS ENUM ('.'\'active\', \'inactive\', \'expired\''.')');
        DB::statement('CREATE TYPE public."FlockMovementType" AS ENUM ('.'\'intake\', \'sale\', \'transfer_out\', \'transfer_in\', \'adjustment\''.')');
        DB::statement('CREATE TYPE public."HealthEventType" AS ENUM ('.'\'vaccination\', \'treatment\', \'deworming\', \'examination\', \'surgery\', \'injury\', \'illness\', \'other\''.')');
        DB::statement('CREATE TYPE public."InteractionType" AS ENUM ('.'\'like\', \'share\', \'comment\', \'bookmark\''.')');
        DB::statement('CREATE TYPE public."InventoryMovementReferenceType" AS ENUM ('.'\'inventory_sale\', \'stock_adjustment\', \'purchase\', \'transfer\''.')');
        DB::statement('CREATE TYPE public."InventoryMovementType" AS ENUM ('.'\'sale_out\', \'adjustment_in\', \'adjustment_out\', \'purchase_in\', \'transfer_in\', \'transfer_out\''.')');
        DB::statement('CREATE TYPE public."InventorySaleBuyerType" AS ENUM ('.'\'supplier\', \'customer\', \'other\''.')');
        DB::statement('CREATE TYPE public."InventorySalePaymentStatus" AS ENUM ('.'\'paid\', \'partial\', \'unpaid\''.')');
        DB::statement('CREATE TYPE public."KycStatus" AS ENUM ('.'\'pending\', \'verified\', \'rejected\''.')');
        DB::statement('CREATE TYPE public."LocationType" AS ENUM ('.'\'COUNTRY\', \'PROVINCE\', \'DISTRICT\', \'SECTOR\', \'CELL\', \'VILLAGE\''.')');
        DB::statement('CREATE TYPE public."MccDeliverySourceType" AS ENUM ('.'\'direct\', \'umucunda_a\', \'umucunda_b\''.')');
        DB::statement('CREATE TYPE public."MccMilkManifestStatus" AS ENUM ('.'\'draft\', \'submitted\', \'accepted\', \'rejected\', \'superseded\''.')');
        DB::statement('CREATE TYPE public."MccMilkTestOutcome" AS ENUM ('.'\'pending\', \'accepted\', \'rejected\''.')');
        DB::statement('CREATE TYPE public."MccOnboardingReviewStatus" AS ENUM ('.'\'pending\', \'approved\', \'rejected\', \'needs_changes\''.')');
        DB::statement('CREATE TYPE public."MccSourceResolutionStatus" AS ENUM ('.'\'unresolved\', \'resolved\', \'secondary_test\', \'frozen\', \'auto_zero\''.')');
        DB::statement('CREATE TYPE public."MilkSaleStatus" AS ENUM ('.'\'pending\', \'accepted\', \'rejected\', \'cancelled\', \'deleted\''.')');
        DB::statement('CREATE TYPE public."NotificationStatus" AS ENUM ('.'\'unread\', \'read\', \'archived\''.')');
        DB::statement('CREATE TYPE public."NotificationType" AS ENUM ('.'\'info\', \'warning\', \'error\', \'success\''.')');
        DB::statement('CREATE TYPE public."OrderStatus" AS ENUM ('.'\'pending\', \'processing\', \'shipped\', \'delivered\', \'cancelled\', \'returned\''.')');
        DB::statement('CREATE TYPE public."PigBatchStatus" AS ENUM ('.'\'active\', \'closed\', \'archived\''.')');
        DB::statement('CREATE TYPE public."PoultryFlockStatus" AS ENUM ('.'\'active\', \'closed\', \'archived\''.')');
        DB::statement('CREATE TYPE public."ProductStatus" AS ENUM ('.'\'active\', \'inactive\', \'out_of_stock\''.')');
        DB::statement('CREATE TYPE public."RegistrationType" AS ENUM ('.'\'self\', \'referred\', \'onboarded\''.')');
        DB::statement('CREATE TYPE public."RelationshipStatus" AS ENUM ('.'\'active\', \'inactive\''.')');
        DB::statement('CREATE TYPE public."SupplierTransferStatus" AS ENUM ('.'\'submitted\', \'accepted\', \'partially_accepted\', \'rejected\''.')');
        DB::statement('CREATE TYPE public."UserAccountStatus" AS ENUM ('.'\'active\', \'inactive\''.')');
        DB::statement('CREATE TYPE public."UserAccountType" AS ENUM ('.'\'mcc\', \'agent\', \'collector\', \'veterinarian\', \'supplier\', \'customer\', \'farmer\', \'owner\''.')');
        DB::statement('CREATE TYPE public."UserStatus" AS ENUM ('.'\'active\', \'inactive\''.')');
        DB::statement('CREATE TYPE public."WalletStatus" AS ENUM ('.'\'active\', \'inactive\''.')');
        DB::statement('CREATE TYPE public."WalletType" AS ENUM ('.'\'saving\', \'regular\''.')');
    }

    public function down(): void
    {
        DB::statement('DROP TYPE IF EXISTS public."WalletType"');
        DB::statement('DROP TYPE IF EXISTS public."WalletStatus"');
        DB::statement('DROP TYPE IF EXISTS public."UserStatus"');
        DB::statement('DROP TYPE IF EXISTS public."UserAccountType"');
        DB::statement('DROP TYPE IF EXISTS public."UserAccountStatus"');
        DB::statement('DROP TYPE IF EXISTS public."SupplierTransferStatus"');
        DB::statement('DROP TYPE IF EXISTS public."RelationshipStatus"');
        DB::statement('DROP TYPE IF EXISTS public."RegistrationType"');
        DB::statement('DROP TYPE IF EXISTS public."ProductStatus"');
        DB::statement('DROP TYPE IF EXISTS public."PoultryFlockStatus"');
        DB::statement('DROP TYPE IF EXISTS public."PigBatchStatus"');
        DB::statement('DROP TYPE IF EXISTS public."OrderStatus"');
        DB::statement('DROP TYPE IF EXISTS public."NotificationType"');
        DB::statement('DROP TYPE IF EXISTS public."NotificationStatus"');
        DB::statement('DROP TYPE IF EXISTS public."MilkSaleStatus"');
        DB::statement('DROP TYPE IF EXISTS public."MccSourceResolutionStatus"');
        DB::statement('DROP TYPE IF EXISTS public."MccOnboardingReviewStatus"');
        DB::statement('DROP TYPE IF EXISTS public."MccMilkTestOutcome"');
        DB::statement('DROP TYPE IF EXISTS public."MccMilkManifestStatus"');
        DB::statement('DROP TYPE IF EXISTS public."MccDeliverySourceType"');
        DB::statement('DROP TYPE IF EXISTS public."LocationType"');
        DB::statement('DROP TYPE IF EXISTS public."KycStatus"');
        DB::statement('DROP TYPE IF EXISTS public."InventorySalePaymentStatus"');
        DB::statement('DROP TYPE IF EXISTS public."InventorySaleBuyerType"');
        DB::statement('DROP TYPE IF EXISTS public."InventoryMovementType"');
        DB::statement('DROP TYPE IF EXISTS public."InventoryMovementReferenceType"');
        DB::statement('DROP TYPE IF EXISTS public."InteractionType"');
        DB::statement('DROP TYPE IF EXISTS public."HealthEventType"');
        DB::statement('DROP TYPE IF EXISTS public."FlockMovementType"');
        DB::statement('DROP TYPE IF EXISTS public."FeedStoryStatus"');
        DB::statement('DROP TYPE IF EXISTS public."FeedPostStatus"');
        DB::statement('DROP TYPE IF EXISTS public."FarmStatus"');
        DB::statement('DROP TYPE IF EXISTS public."FarmProductionMode"');
        DB::statement('DROP TYPE IF EXISTS public."CalvingOutcome"');
        DB::statement('DROP TYPE IF EXISTS public."BreedingOutcome"');
        DB::statement('DROP TYPE IF EXISTS public."BreedingMethod"');
        DB::statement('DROP TYPE IF EXISTS public."AnimalStatus"');
        DB::statement('DROP TYPE IF EXISTS public."AnimalSource"');
        DB::statement('DROP TYPE IF EXISTS public."AnimalGender"');
        DB::statement('DROP TYPE IF EXISTS public."AccountType"');
        DB::statement('DROP TYPE IF EXISTS public."AccountStatus"');
        DB::statement('DROP TYPE IF EXISTS public."AccountMembershipStatus"');
    }
};
