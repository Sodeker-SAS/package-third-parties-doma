<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

enum ThirdPartyStatus: string
{
    case Incomplete = '2';
    case Active = '1';
    case Inactive = '0';
}

// enum nativo de PHP, que es ideal para valores fijos y controlados.
