<?php

namespace App\Enums;

enum DeliveryMethod: string
{
    case Standard = 'standard';
    case Express = 'express';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard Delivery',
            self::Express => 'Express Delivery',
            self::Pickup => 'Store Pickup',
        };
    }

    public function fee(): float
    {
        return match ($this) {
            self::Standard => 0.00,
            self::Express => 15.00,
            self::Pickup => 0.00,
        };
    }
}
