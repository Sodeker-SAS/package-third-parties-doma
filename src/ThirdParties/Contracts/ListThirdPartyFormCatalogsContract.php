<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Catálogos que necesita el formulario del tercero en cualquier app: países,
 * departamentos, ciudades, tipos de identificación, personas, responsabilidades
 * RUT, legislaciones y tipos de correo (sin los «sin asignar»).
 */
interface ListThirdPartyFormCatalogsContract
{
    /** @return array<string, list<array<string, mixed>>> */
    public function execute(): array;
}
