<?php 

namespace App\Enums;


enum SafetyConsiderations: string {

    use EnumToArray;

    case NOT_SAFE_FOR_CHILDREN = 'notSafeForChildren';
    case NOT_SAFE_FOR_INFANTS = 'notSafeForInfants';
    case NO_LOCK_FOR_POOL_TUB = 'noLockForPoolTub';
    case NEARBY_WATER_BODY = 'nearbyWaterBody';
}
