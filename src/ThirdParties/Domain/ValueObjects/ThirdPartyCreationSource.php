<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

/**
 * Origen de creación de un tercero, expresado dentro del propio módulo.
 *
 * El dominio compartido guarda el origen con `CreationSource` (es el contrato
 * que cruza módulos y el que persiste el repositorio); este enum es la puerta
 * local del módulo: los flujos propios de ThirdParties declaran el origen aquí
 * y `toShared()` lo traduce al contrato compartido en el borde.
 */
enum ThirdPartyCreationSource: int
{
    /** Alta hecha por un usuario desde el formulario web de la Suite. */
    case Sistema = 0;

    /** Alta hecha por los procesos de importación. */
    case Importado = 1;

    /** Alta hecha por las apps hijas contra la API. */
    case Api = 2;

    public static function fromShared(CreationSource $source): self
    {
        return self::from($source->value);
    }

    public function toShared(): CreationSource
    {
        return CreationSource::from($this->value);
    }

    public function label(): string
    {
        return $this->toShared()->label();
    }
}
