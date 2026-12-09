<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyEmail;

/**
 * Contrato de persistencia para los emails de terceros (tabla pivote
 * shd_third_party_emails). Hoy solo se necesita la operación de inserción:
 * la columna `email` ya no es UNIQUE global, así que el mismo correo puede
 * repetirse en varios terceros sin chequeos previos.
 */
interface ThirdPartyEmailsRepositoryInterface
{
    public function save(ThirdPartyEmail $email): ThirdPartyEmail;
}
