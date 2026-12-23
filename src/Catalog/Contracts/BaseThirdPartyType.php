<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

/**
 * Tipos tercero base: existen en todas las empresas con el mismo código.
 *
 * Los crea el seeder de tipos de Suite en cada empresa y nunca se borran, se inactivan
 * ni cambian de código. Por eso cualquier app puede filtrar terceros por estos códigos
 * (`third_party_type_code` de `ListThirdPartiesContract`, o el buscador de
 * `SearchThirdPartyOptionsContract`) sin depender de cómo configuró Sódeker cada empresa.
 *
 * Nacen sin formularios ni obligatorios: eso lo configura Sódeker en Tipos Tercero. La
 * excepción es el tipo de un módulo extensión, que nace ligado a su módulo y a su
 * formulario para que el módulo funcione desde el primer día.
 *
 * Agregar un tipo base: sumarlo aquí y, en Suite, crear una migración que vuelva a correr
 * el seeder de tipos en las empresas que ya existen.
 */
enum BaseThirdPartyType: string
{
    case Customer = 'CLIENTE';
    case Supplier = 'PROVEEDOR';
    case Employee = 'EMPLEADO';
    case SalesAdvisor = 'COMERCIAL';
    case RelatedParty = 'PARTE_RELACIONADA';
    case Bank = 'BANCO';
    case Eps = 'EPS';
    case Arl = 'ARL';
    case Afp = 'AFP';
    case Ccf = 'CCF';
    case Severance = 'CESANTIAS';
    case Driver = 'CONDUCTOR';
    case Promoter = 'PROMOTOR';
    case RealEstate = 'INMOB';
    case Owner = 'PROPIETARIO';

    /** Nombre con que nace el tipo en una empresa que no lo tenía. */
    public function defaultName(): string
    {
        return match ($this) {
            self::Customer => 'Cliente',
            self::Supplier => 'Proveedor',
            self::Employee => 'Empleado',
            self::SalesAdvisor => 'Asesor Comercial',
            self::RelatedParty => 'Parte Relacionada',
            self::Bank => 'Banco',
            self::Eps => 'EPS',
            self::Arl => 'ARL',
            self::Afp => 'AFP',
            self::Ccf => 'CCF',
            self::Severance => 'Cesantías',
            self::Driver => 'Conductor',
            self::Promoter => 'Promotor',
            self::RealEstate => 'Inmobiliaria',
            self::Owner => 'Propietario',
        };
    }

    /**
     * Módulo extensión del que es tipo, con su formulario. El seeder deja el tipo ligado a
     * ese módulo y a ese formulario, y Sódeker no puede quitárselos.
     *
     * @return array{module: string, form: string}|null
     */
    public function extension(): ?array
    {
        return match ($this) {
            self::Employee => ['module' => 'employees', 'form' => 'employees'],
            default => null,
        };
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    /** El tipo base de un código, sin importar mayúsculas; `null` si no es base. */
    public static function fromCode(string $code): ?self
    {
        return self::tryFrom(strtoupper(trim($code)));
    }
}
