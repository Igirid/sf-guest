<?php

namespace App\Payment;

enum PaymentProviderEnum: string {
    case OPAY = 'opay';
    case PAYSTACK = 'paystack';
}