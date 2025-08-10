<?php

namespace App\Enums;

enum HostType {

    use EnumToArray;

    case INDIVIDUAL;
    case BUSINESS;
}