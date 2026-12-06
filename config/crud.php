<?php

use App\Crud\Definitions\AccountingTransactionResource;
use App\Crud\Definitions\AnimalBreedingResource;
use App\Crud\Definitions\AnimalCalvingResource;
use App\Crud\Definitions\AnimalHealthResource;
use App\Crud\Definitions\AnimalResource;
use App\Crud\Definitions\AnimalWeightResource;
use App\Crud\Definitions\BreedResource;
use App\Crud\Definitions\ChargeApplicationResource;
use App\Crud\Definitions\ChargeResource;
use App\Crud\Definitions\ChargeSupplierResource;
use App\Crud\Definitions\FarmResource;
use App\Crud\Definitions\FlockDailyRecordResource;
use App\Crud\Definitions\FlockMovementResource;
use App\Crud\Definitions\InventoryItemCategoryResource;
use App\Crud\Definitions\InventoryItemResource;
use App\Crud\Definitions\CategoryResource;
use App\Crud\Definitions\InventoryMovementResource;
use App\Crud\Definitions\InventorySaleResource;
use App\Crud\Definitions\LoanRepaymentResource;
use App\Crud\Definitions\OrderItemResource;
use App\Crud\Definitions\OrderResource;
use App\Crud\Definitions\ProductResource;
use App\Crud\Definitions\LoanResource;
use App\Crud\Definitions\MccCoolingTankProfileResource;
use App\Crud\Definitions\MccCreditEventResource;
use App\Crud\Definitions\MccFacilitySnapshotResource;
use App\Crud\Definitions\MccGateDeliveryResource;
use App\Crud\Definitions\MccManifestLineResource;
use App\Crud\Definitions\MccMilkManifestResource;
use App\Crud\Definitions\MccMilkTestResultResource;
use App\Crud\Definitions\MccOperationalProfileResource;
use App\Crud\Definitions\MccStaffShiftResource;
use App\Crud\Definitions\MilkProductionResource;
use App\Crud\Definitions\MilkRejectionReasonResource;
use App\Crud\Definitions\MilkSaleResource;
use App\Crud\Definitions\PayrollDeductionResource;
use App\Crud\Definitions\PayrollPayslipResource;
use App\Crud\Definitions\PayrollPeriodResource;
use App\Crud\Definitions\PayrollRunResource;
use App\Crud\Definitions\PayrollSupplierResource;
use App\Crud\Definitions\PigBatchResource;
use App\Crud\Definitions\PigBatchWeightResource;
use App\Crud\Definitions\PigFarrowingResource;
use App\Crud\Definitions\PlatformChartOfAccountResource;
use App\Crud\Definitions\PoultryFlockResource;
use App\Crud\Definitions\SpeciesResource;
use App\Crud\Definitions\SupplierTransferResource;
use App\Crud\Definitions\SupplierCustomerResource;
use App\Crud\Definitions\TenantChartOfAccountResource;
use App\Crud\Definitions\WalletResource;

/*
| Resources managed by the generic ResourceController. Each class defines fields,
| rules, relations and the service that holds its business rules.
*/

return [
    'resources' => [
        FarmResource::class,
        AnimalResource::class,
        AnimalWeightResource::class,
        AnimalHealthResource::class,
        AnimalBreedingResource::class,
        AnimalCalvingResource::class,
        PoultryFlockResource::class,
        FlockDailyRecordResource::class,
        FlockMovementResource::class,
        PigBatchResource::class,
        PigBatchWeightResource::class,
        PigFarrowingResource::class,
        MilkProductionResource::class,
        SupplierCustomerResource::class,
        MilkSaleResource::class,
        MccGateDeliveryResource::class,
        MccMilkManifestResource::class,
        MccManifestLineResource::class,
        MccMilkTestResultResource::class,
        MccCreditEventResource::class,
        MccStaffShiftResource::class,
        MccOperationalProfileResource::class,
        MccCoolingTankProfileResource::class,
        MccFacilitySnapshotResource::class,
        AccountingTransactionResource::class,
        TenantChartOfAccountResource::class,
        PlatformChartOfAccountResource::class,
        LoanResource::class,
        LoanRepaymentResource::class,
        WalletResource::class,
        InventoryItemCategoryResource::class,
        InventoryItemResource::class,
        PayrollPeriodResource::class,
        PayrollSupplierResource::class,
        ChargeResource::class,
        ChargeSupplierResource::class,
        ChargeApplicationResource::class,
        PayrollRunResource::class,
        PayrollPayslipResource::class,
        PayrollDeductionResource::class,
        MilkRejectionReasonResource::class,
        SpeciesResource::class,
        BreedResource::class,
        ProductResource::class,
        InventoryMovementResource::class,
        InventorySaleResource::class,
        OrderResource::class,
        OrderItemResource::class,
        CategoryResource::class,
        SupplierTransferResource::class,
    ],
];
