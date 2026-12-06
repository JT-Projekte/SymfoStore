<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

enum Carrier: string
{
    case Dhl = 'dhl';
    case DeutschePost = 'deutsche_post';
    case Dpd = 'dpd';
    case Hermes = 'hermes';
    case Gls = 'gls';
    case Ups = 'ups';
    case Other = 'other';
    /** Collection in the shop ("Abholung") – no parcel. */
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Dhl => 'DHL',
            self::DeutschePost => 'Deutsche Post',
            self::Dpd => 'DPD',
            self::Hermes => 'Hermes',
            self::Gls => 'GLS',
            self::Ups => 'UPS',
            self::Other => 'Sonstige',
            self::Pickup => 'Abholung',
        };
    }

    public function defaultTrackingUrl(): ?string
    {
        return match ($this) {
            self::Dhl, self::DeutschePost => 'https://www.dhl.de/de/privatkunden/pakete-empfangen/verfolgen.html?piececode={tracking}',
            self::Dpd => 'https://tracking.dpd.de/status/de_DE/parcel/{tracking}',
            self::Hermes => 'https://www.myhermes.de/empfangen/sendungsverfolgung/sendungsinformation/#{tracking}',
            self::Gls => 'https://gls-group.com/DE/de/paketverfolgung?match={tracking}',
            self::Ups => 'https://www.ups.com/track?tracknum={tracking}',
            self::Other, self::Pickup => null,
        };
    }
}
