<?php

// Kinyarwanda: written without a native proofreader; review before release.
return [
    'FarmStatus' => [
        'active' => 'Ikora',
        'inactive' => 'Ntikora',
        'archived' => 'Yabitswe',
    ],
    'AnimalGender' => [
        'male' => 'Gabo',
        'female' => 'Gore',
    ],
    'AnimalSource' => [
        'born_on_farm' => 'Yavukiye ku rwuri',
        'purchased' => 'Yaguzwe',
        'donated' => 'Yatanzwe',
        'other' => 'Ibindi',
    ],
    'AnimalStatus' => [
        'active' => 'Ikora',
        'lactating' => 'Irakama',
        'dry' => 'Yacuze',
        'pregnant' => 'Ifite inda',
        'sick' => 'Irarwaye',
        'sold' => 'Yagurishijwe',
        'dead' => 'Yapfuye',
        'culled' => 'Yavanywe mu bworozi',
    ],
    'HealthEventType' => [
        'vaccination' => 'Gukingira',
        'treatment' => 'Kuvura',
        'deworming' => 'Gukuramo inzoka',
        'examination' => 'Gusuzuma',
        'surgery' => 'Kubagwa',
        'injury' => 'Igikomere',
        'illness' => 'Indwara',
        'other' => 'Ibindi',
    ],
    'BreedingMethod' => [
        'natural' => 'Gutera bisanzwe',
        'artificial_insemination' => 'Gutera intanga (AI)',
    ],
    'BreedingOutcome' => [
        'pregnant' => 'Ifite inda',
        'not_pregnant' => 'Ntifite inda',
        'unknown' => 'Ntibizwi',
    ],
    'CalvingOutcome' => [
        'live' => 'Yavutse ari muzima',
        'stillborn' => 'Yavutse yapfuye',
        'aborted' => 'Yavanyemo inda',
    ],
    'PoultryFlockStatus' => [
        'active' => 'Ikora',
        'closed' => 'Yafunzwe',
        'archived' => 'Yabitswe',
    ],
    'PigBatchStatus' => [
        'active' => 'Ikora',
        'closed' => 'Yafunzwe',
        'archived' => 'Yabitswe',
    ],
    'FlockMovementType' => [
        'intake' => 'Kwinjiza',
        'sale' => 'Kugurisha',
        'transfer_out' => 'Kwimura (gusohora)',
        'transfer_in' => 'Kwimura (kwinjiza)',
        'adjustment' => 'Guhindura umubare',
    ],
    'FarmProductionMode' => [
        'dairy' => 'Amata',
        'meat' => 'Inyama',
        'eggs' => 'Amagi',
        'breeding' => 'Korora',
    ],
    'MilkSaleStatus' => [
        'pending' => 'Rirategereje',
        'accepted' => 'Ryemejwe',
        'rejected' => 'Ryanzwe',
        'cancelled' => 'Ryahagaritswe',
        'deleted' => 'Ryasibwe',
    ],
    'RelationshipStatus' => [
        'active' => 'Rirakora',
        'inactive' => 'Ntirikora',
    ],
    'MccDeliverySourceType' => [
        'direct' => 'Ako kanya (umworozi)',
        'umucunda_a' => 'Uwakusanyije A',
        'umucunda_b' => 'Uwakusanyije B',
    ],
    'MccMilkManifestStatus' => [
        'draft' => 'Igitabo',
        'submitted' => 'Yatanzwe',
        'accepted' => 'Yemejwe',
        'rejected' => 'Yanzwe',
        'superseded' => 'Yasimbujwe',
    ],
    'MccMilkTestOutcome' => [
        'pending' => 'Rirategereje',
        'accepted' => 'Ryemejwe',
        'rejected' => 'Ryanzwe',
    ],
    'MccSourceResolutionStatus' => [
        'unresolved' => 'Ntiyakemuwe',
        'resolved' => 'Yakemuwe',
        'secondary_test' => 'Ikizamini cya kabiri',
        'frozen' => 'Yahagaritswe',
        'auto_zero' => 'Zeru yikoresha',
    ],
    'WalletType' => [
        'saving' => 'Kuzigama',
        'regular' => 'Isanzwe',
    ],
    'WalletStatus' => [
        'active' => 'Irakora',
        'inactive' => 'Ntikora',
    ],
    'ProductStatus' => [
        'active' => 'Gikora',
        'inactive' => 'Ntigikora',
        'out_of_stock' => 'Cyarashize',
    ],
    'OrderStatus' => [
        'pending' => 'Ritegereje',
        'processing' => 'Riratunganywa',
        'shipped' => 'Ryoherejwe',
        'delivered' => 'Ryagejejwe',
        'cancelled' => 'Ryahagaritswe',
        'returned' => 'Ryagaruwe',
    ],
    'InventoryMovementType' => [
        'sale_out' => 'Igurisha',
        'adjustment_in' => 'Ikosora (+)',
        'adjustment_out' => 'Ikosora (−)',
        'purchase_in' => 'Kugura',
        'transfer_in' => 'Byinjiye',
        'transfer_out' => 'Byasohotse',
    ],
    'InventoryMovementReferenceType' => [
        'inventory_sale' => 'Igurisha',
        'stock_adjustment' => 'Ikosora ry\'ububiko',
        'purchase' => 'Kugura',
        'transfer' => 'Kwimura',
    ],
    'InventorySaleBuyerType' => [
        'supplier' => 'Utanga amata',
        'customer' => 'Umukiriya',
        'other' => 'Undi',
    ],
    'InventorySalePaymentStatus' => [
        'paid' => 'Yishyuwe',
        'partial' => 'Yishyuwe igice',
        'unpaid' => 'Ntiyishyuwe',
    ],
    'FeedPostStatus' => [
        'active' => 'Gikora',
        'inactive' => 'Cyahishwe',
        'deleted' => 'Cyasibwe',
    ],
    'AccountStatus' => [
        'active' => 'Ikora',
        'inactive' => 'Ntikora',
    ],
    'UserAccountStatus' => [
        'active' => 'Ikora',
        'inactive' => 'Ntikora',
    ],
    'MccOnboardingReviewStatus' => [
        'pending' => 'Itegereje',
        'approved' => 'Yemejwe',
        'rejected' => 'Yanze',
        'needs_changes' => 'Ikeneye impinduka',
    ],
    'SupplierTransferStatus' => [
        'submitted' => 'Yoherejwe',
        'accepted' => 'Yemewe',
        'partially_accepted' => 'Yemewe igice',
        'rejected' => 'Yanzwe',
    ],
];
