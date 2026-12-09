<?php

/*
 * The MCC onboarding wizard: seven sections, rebuilt from the answers stored in the existing submissions (same field names and the same
 * section1..section7 payload). Option texts are the stored values, so old and new submissions read the same.
 *
 * A field: group (where it lives in the payload), key, type (text|number|textarea|select|multi|tanks|ranking|location|assessment),
 * options, required, and optional "when" => [field, op (neq|prefix), value] that makes it required only in that case.
 */

$yes = ['Yes', 'No'];

return [
    'decision' => ['pass_at' => 7, 'conditional_at' => 5],

    'assessment' => ['minFarmers', 'coolingCapacity', 'powerBackup', 'connectivityViable', 'qualityEquipment', 'rejectionTracking', 'ledgerWillingness', 'amlClear'],

    'sections' => [
        1 => ['fields' => [
            ['top', 'businessName', 'text', 'required' => true],
            ['top', 'commonName', 'text'],
            ['top', 'registrationNumber', 'text', 'required' => true],
            ['top', 'businessEmail', 'email'],
            ['top', 'ownershipStructure', 'select', 'required' => true, 'options' => ['Farmer cooperative (registered)', 'Privately owned — company (Ltd)', 'Privately owned — individual', 'Government-supported / NGO-established']],
            ['top', 'ownershipOther', 'text'],
            ['top', 'operationalStatus', 'select', 'required' => true, 'options' => ['Yes — fully operational', 'Partially operational', 'Not yet operational']],
            ['top', 'operationalNotes', 'textarea'],
            ['top', 'managerFirstName', 'text', 'required' => true],
            ['top', 'managerLastName', 'text', 'required' => true],
            ['top', 'managerPhone', 'text', 'required' => true],
            ['top', 'managerIdNumber', 'text', 'required' => true],
            ['top', 'operatorDisability', 'select', 'required' => true, 'options' => $yes],
            ['section1Location', 'location', 'location', 'required' => true],
            ['section1Location', 'latitude', 'number'],
            ['section1Location', 'longitude', 'number'],
        ]],
        2 => ['fields' => [
            ['section2', 'coolingTanks', 'tanks', 'required' => true, 'conditions' => ['Good', 'Fair', 'Poor']],
            ['section2', 'dailyMilkVolume', 'number', 'required' => true],
            ['section2', 'maxMilkInOneDay', 'number'],
            ['section2', 'tankCapacitySufficiency', 'select', 'required' => true, 'options' => ['Yes - sufficient', 'No - already over capacity', 'No - will be over within 6 months', 'Unsure']],
            ['section2', 'insufficientCapacityPlan', 'textarea', 'when' => ['tankCapacitySufficiency', 'neq', 'Yes - sufficient']],
            ['section2', 'powerSupplySelections', 'multi', 'required' => true, 'options' => ['Mains electricity (RECO/REG)', 'Power backup generator - working', 'Generator absent or broken', 'Solar power system', 'Frequent outages (3+ per week)', 'No reliable power']],
            ['section2', 'generatorCapacityKva', 'number'],
            ['section2', 'mobileConnectivity', 'select', 'required' => true, 'options' => ['Strong 4G / LTE', 'Moderate 3G', 'Weak - intermittent', 'No signal (offline only)']],
        ]],
        3 => ['fields' => [
            ['section3', 'totalFarmersSupplying', 'number', 'required' => true],
            ['section3', 'newFarmersLast3Months', 'number', 'required' => true],
            ['section3', 'averageDistanceKm', 'number', 'required' => true],
            ['section3', 'furthestFarmKm', 'number', 'required' => true],
            ['section3', 'milkTransportersCount', 'number', 'required' => true],
            ['section3', 'ownMilkTransportType', 'select', 'required' => true, 'options' => ['Yes - insulated tank truck', 'Yes - motorcycles with cans', 'No - farmers bring milk', 'No - third-party contracted']],
            ['section3', 'noOwnTransportPlan', 'textarea', 'when' => ['ownMilkTransportType', 'prefix', 'No']],
            ['section3', 'eveningMilkPattern', 'select', 'required' => true, 'options' => ['Yes - morning and evening', 'Morning only', 'Evening only', 'Varies by season']],
            ['section3', 'noEveningMilkReason', 'textarea', 'when' => ['eveningMilkPattern', 'neq', 'Yes - morning and evening']],
        ]],
        4 => ['fields' => [
            ['section4', 'rejectionRatePercent', 'number', 'required' => true],
            ['section4', 'averageRejectedPerDayLitres', 'number'],
            ['section4', 'rejectionRankings', 'ranking', 'options' => ['Umurara (fermentation)', 'Amazi (water adulteration)', 'High temperature on arrival', 'Umubanji (antibiotic contamination)', 'Low fat content', 'Other (specify below)']],
            ['section4', 'otherRejectionReason', 'text'],
            ['section4', 'qualityTestsSelections', 'multi', 'required' => true, 'options' => ['Temperature on arrival', 'Lactometer / density', 'Alcohol test', 'Antibiotic test', 'Visual inspection', 'Fat content']],
            ['section4', 'testingEquipmentSelections', 'multi', 'required' => true, 'options' => ['Thermometer', 'Alcohol test', 'Lactometer', 'Antibiotic test strips', 'Calibrated weighing scale', 'Fat content tester']],
            ['section4', 'correctiveActionsPlanned', 'textarea'],
        ]],
        5 => ['fields' => [
            ['section5', 'staffTotalIncludingManager', 'number', 'required' => true],
            ['section5', 'staffWomenCount', 'number', 'required' => true],
            ['section5', 'staffAged1835', 'number', 'required' => true],
            ['section5', 'staffWomen1835', 'number', 'required' => true],
            ['section5', 'staffWithDisability', 'number', 'required' => true],
            ['section5', 'coopMembersTotal', 'number', 'required' => true],
            ['section5', 'coopMembersWomen', 'number', 'required' => true],
            ['section5', 'coopMembersAged1835', 'number', 'required' => true],
            ['section5', 'coopMembersWomen1835', 'number', 'required' => true],
        ]],
        6 => ['fields' => [
            ['section6', 'digitalDeviceAccess', 'multi', 'required' => true, 'options' => ['Desktop/Laptop', 'Tablet', 'Smartphone', 'None of the above']],
            ['section6', 'recordSystem', 'select', 'required' => true, 'options' => ['Paper only', 'Paper + some Excel / phone records', 'Electronic (tablet, computer, or app)', 'No records kept']],
            ['section6', 'staffTrainingStatus', 'select', 'required' => true, 'options' => ['Yes - all staff trained', 'Yes - some trained', 'No - no formal training', 'Training planned but not yet done']],
            ['section6', 'employmentContractsStatus', 'select', 'required' => true, 'options' => ['Yes - all have contracts', 'Some have contracts', 'No - informal employment']],
            ['section6', 'milkSalesDestinations', 'multi', 'required' => true, 'options' => ['Directly to a processor (e.g. Inyange)', 'Independent collector', 'Consumers / local market', 'Local dairy cooperative', 'Multiple destinations']],
            ['section6', 'mainBuyerName', 'text', 'required' => true],
            ['section6', 'formalSupplyAgreementDetails', 'textarea'],
            ['section6', 'farmerPaymentMethods', 'multi', 'required' => true, 'options' => ['Bank transfer', 'MTN MoMo', 'Cash at end of month', 'Cash on delivery', 'Cash at end of week']],
            ['section6', 'avgDaysDeliveryToPayment', 'number', 'required' => true],
            ['section6', 'averageAnnualRevenueRwf', 'number', 'required' => true],
            ['section6', 'digitalLedgerWillingness', 'select', 'required' => true, 'options' => ['Yes - fully willing', 'Yes - will need training', 'No - prefer current system', 'Unsure']],
        ]],
        7 => ['fields' => [
            ['section7', 'assessment', 'assessment', 'required' => true],
            ['section7', 'notes', 'textarea'],
        ]],
    ],
];
