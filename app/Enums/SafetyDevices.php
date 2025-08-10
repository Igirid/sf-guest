<?php

namespace App\Enums;


enum SafetyDevices: string {

    use EnumToArray;

    case EXTERIOR_CAMERAS = 'exteriorCameras';
    case NOISE_MONITORING = 'noiseMonitoring';
}
