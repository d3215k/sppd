<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EmploymentStatus: string implements HasColor, HasLabel
{
    case Pns = 'pns';
    case Pppk = 'pppk';
    case PppkPw = 'pppk_pw';
    case NonAsn = 'non_asn';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pns => 'PNS',
            self::Pppk => 'PPPK',
            self::PppkPw => 'PPPK PW',
            self::NonAsn => 'Non ASN',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pns => 'success',
            self::Pppk => 'info',
            self::PppkPw => 'warning',
            self::NonAsn => 'gray',
        };
    }
}
