<?php

namespace App\Enums;

enum LocationSettings: string {

    use EnumToArray;

    case NEIGHBOURHOOD_DESCRIPTION = 'neighbourhoodDescription';
    case GETTING_AROUND = 'gettingAround';
}
