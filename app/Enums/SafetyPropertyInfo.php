<?php 

namespace App\Enums;


enum SafetyPropertyInfo: string {

    use EnumToArray;

    case GUESTS_MUST_CLIMB_STAIRS = 'guestsMustClimbStairs';
    case POTENTIAL_FOR_NOISE = 'potentialForNoise';
    case PETS_ON_PROPERTY = 'petsOnProperty';
    case NO_PARKING_ON_PROPERTY = 'noParkingOnProperty';
}