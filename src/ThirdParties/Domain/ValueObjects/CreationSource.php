<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

enum CreationSource: int
{
    case Sistema = 0;
    case Importado = 1;
    case Api = 2;

    public function label(): string
    {
        return match ($this) {
            self::Sistema => 'SISTEMA',
            self::Importado => 'IMPORTADO',
            self::Api => 'API',
        };
    }
}
