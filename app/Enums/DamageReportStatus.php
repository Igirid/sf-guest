<?php

namespace App\Enums;

enum DamageReportStatus: string
{
    
    use EnumToArray;

    case PENDING = 'pending';
    case IN_PROGRESS = 'in_progress';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case RESOLVED = 'resolved';
}