<?php

namespace App\Enums;


enum HouseRulesSettings: string {

    use EnumToArray;

    case PETS_ALLOWED = 'petsAllowed';
    case EVENTS_ALLOWED = 'eventsAllowed';
    case SMOKING_ALLOWED = 'smokingAllowed';
    case QUIET_HOURS = 'quietHours';
    case COMMERCIAL_FILMING_ALLOWED = 'commercialFilmingAllowed';
    case MAX_GUESTS = 'maxGuests';
    case MIN_CHECK_IN_TIME = 'minCheckInTime';
    case MAX_CHECK_IN_TIME = 'maxCheckInTime';
    case MIN_CHECK_OUT_TIME = 'minCheckOutTime';
    case MAX_CHECK_OUT_TIME = 'maxCheckOutTime';
    case ADDITIONAL_RULES = 'additionalRules';
}
