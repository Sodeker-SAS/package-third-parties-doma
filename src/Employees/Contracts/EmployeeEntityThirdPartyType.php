<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Contracts;

/**
 * Tipo tercero de cada entidad del colaborador (banco, EPS, ARL, AFP, CCF y
 * cesantías). Cada campo de entidad del formulario Colaborador lista solo los
 * terceros de su tipo, y al guardar se valida que el tercero lo tenga.
 *
 * Son tipos base: los crea el seeder de tipos tercero de Suite en todas las
 * empresas, con estos mismos códigos. El paquete solo declara los códigos que sus
 * propios campos filtran; un tipo base que ningún componente del paquete usa no
 * pasa por aquí (se agrega solo en la lista de Suite).
 */
enum EmployeeEntityThirdPartyType: string
{
    case Bank = 'BANCO';
    case Eps = 'EPS';
    case Arl = 'ARL';
    case Afp = 'AFP';
    case Ccf = 'CCF';
    case Severance = 'CESANTIAS';

    /** Campo de la extensión Empleado => tipo de su tercero. */
    public static function byField(): array
    {
        return [
            'bankId' => self::Bank,
            'epsId' => self::Eps,
            'arlId' => self::Arl,
            'afpId' => self::Afp,
            'ccfId' => self::Ccf,
            'layoffId' => self::Severance,
        ];
    }

    /** Nombre del tipo en los mensajes. */
    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Banco',
            self::Eps => 'EPS',
            self::Arl => 'ARL',
            self::Afp => 'AFP',
            self::Ccf => 'CCF',
            self::Severance => 'Cesantías',
        };
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
