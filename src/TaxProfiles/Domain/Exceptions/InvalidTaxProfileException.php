<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions;

/** El perfil tributario recibido rompe una regla (vigencias, compatibilidades, fechas). */
final class InvalidTaxProfileException extends \DomainException {}
