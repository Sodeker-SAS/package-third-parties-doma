<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Terceros como opciones del autocompletar de DOMA (`AutocompleteInput`): banco,
 * entidades de seguridad social, jefe inmediato… Ver `README.md`.
 */
interface SearchThirdPartyOptionsContract
{
    /** Mínimo de caracteres para buscar: con menos no se consulta. */
    public const MIN_CHARS = 2;

    /** Tope de resultados por búsqueda. */
    public const LIMIT = 20;

    /**
     * Terceros activos por número de identificación (prefijo) o nombre.
     *
     * @return list<array{id: int, name: string, identification: string}>
     */
    public function search(string $term): array;

    /**
     * Opciones de terceros ya guardados, para pintar su etiqueta al editar.
     *
     * @param  list<int>  $ids
     * @return array<int, array{id: int, name: string, identification: string}>
     */
    public function byIds(array $ids): array;
}
