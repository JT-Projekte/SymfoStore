<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

enum PropertyType: string
{
    case Text = 'text';
    case Color = 'color';
}
