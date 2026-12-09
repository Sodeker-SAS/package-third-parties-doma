<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Contracts;

/**
 * Opciones del perfil tributario para las pantallas: tres estados, residencia,
 * IVA, concepto RUT, clases de actividad, condiciones especiales, regímenes ICA,
 * origen de responsabilidades, incompatibilidades y si hay catálogo CIIU.
 */
interface ListTaxProfileOptionsContract
{
    /** @return array<string, mixed> */
    public function execute(): array;
}
