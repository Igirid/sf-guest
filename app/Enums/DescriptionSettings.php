<?php

namespace App\Enums;


enum DescriptionSettings: string {

    use EnumToArray;

    case PROPERTY_DESCRIPTION = 'propertyDescription';
    case GUEST_ACCESS = 'guestAccess';
    case GUEST_INTERACTION = 'guestInteraction';
    case OTHER_THINGS_TO_NOTE = 'otherThingsToNote';
}
