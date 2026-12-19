<?php

namespace App\Enums;

enum PaymentEventType: string
{
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentRefunded = 'payment.refunded';
}
