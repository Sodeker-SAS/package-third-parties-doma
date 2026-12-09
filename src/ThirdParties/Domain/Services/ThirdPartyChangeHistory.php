<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

/**
 * Evento del historial de cambios (`change_history`) de un tercero. Lo usan la
 * edición (web y PUT third-parties/{uuid}) y la actualización por lotes de la
 * API, para que el historial tenga una sola forma.
 */
final class ThirdPartyChangeHistory
{
    /**
     * Evento `update` con el valor anterior y el nuevo de cada campo que cambió;
     * los que no cambiaron no se guardan. La comparación no distingue el tipo
     * ('1' y 1 son iguales), como siempre lo hizo la edición.
     *
     * @param  array<string, mixed>  $oldData
     * @param  array<string, mixed>  $newData  mismas claves que $oldData
     * @return array{type: string, performed_at: string, performed_by: string, changes: array<string, array{old: mixed, new: mixed}>}
     */
    public static function update(array $oldData, array $newData, string $actorUuid): array
    {
        $changes = [];
        foreach ($oldData as $key => $oldValue) {
            $newValue = $newData[$key] ?? null;
            if ($oldValue != $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        return [
            'type' => 'update',
            'performed_at' => now()->toDateTimeString(),
            'performed_by' => $actorUuid,
            'changes' => $changes,
        ];
    }
}
