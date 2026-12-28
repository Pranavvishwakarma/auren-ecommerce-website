<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Card = 'card';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on Delivery',
            self::Card => 'Credit / Debit Card',
            self::BankTransfer => 'Bank Transfer',
        };
    }
}
