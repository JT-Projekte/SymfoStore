<?php

declare(strict_types=1);

namespace App\Content\Domain;

enum LegalTextType: string
{
    case Imprint = 'imprint';
    case Terms = 'terms';
    case Privacy = 'privacy';
    case Withdrawal = 'withdrawal';
    case WithdrawalForm = 'withdrawal_form';
    case ShippingPayment = 'shipping_payment';

    public function label(): string
    {
        return 'legal.type.'.$this->value;
    }

    /**
     * Texts the customer explicitly accepts (and whose version is stored) at checkout.
     *
     * @return list<self>
     */
    public static function acceptedAtCheckout(): array
    {
        return [self::Terms, self::Withdrawal, self::Privacy];
    }
}
