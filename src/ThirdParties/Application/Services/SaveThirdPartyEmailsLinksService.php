<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\EmailRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdPartyEmailsLink;

/**
 * Sincroniza los vínculos tercero <-> email <-> tipo en shd_third_party_emails_links.
 *
 * Reglas (definidas con el negocio):
 *  - NUNCA edita ni elimina la maestra shd_emails. Un email "nuevo" se crea (o se
 *    reutiliza si ya existe activo) vía CreateEmailContract; los existentes se usan
 *    por su id. Aquí solo se crean o se soft-deletean LINKS.
 *  - Reconciliación: se agregan los pares (email_id, email_type_id) nuevos, se
 *    soft-deletean los que ya no están en el formulario, y los que no cambiaron
 *    quedan intactos (conservan uuid/created_at).
 *  - add() solo agrega: no soft-deletea ningún link (actualización por API).
 *  - Un tercero puede tener el mismo email en distintos tipos y distintos emails en
 *    el mismo tipo, pero no el mismo par (email, tipo) repetido.
 *
 * No es `final` para poder sustituirlo en las pruebas de la actualización.
 */
class SaveThirdPartyEmailsLinksService
{
    public function __construct(
        private readonly EmailRepositoryInterface $emails,
    ) {}

    /**
     * @param  array<int, array{emailId?: int|null, emailValue?: string, isNew?: bool, emailTypeId: int|string}>  $emails
     */
    public function execute(int $thirdPartyId, array $emails, ?string $actorUuid = null): void
    {
        $actor = $actorUuid ?? '1';

        $desired = $this->desiredPairs($emails, $actor);
        $currentByKey = $this->currentLinks($thirdPartyId);

        // Soft-delete de los links que ya no están en el formulario.
        foreach ($currentByKey as $key => $link) {
            if (! isset($desired[$key])) {
                $link->delete();
            }
        }

        $this->createMissing($thirdPartyId, $desired, $currentByKey, $actor);
    }

    /**
     * Agrega los pares nuevos sin quitar ninguno de los que el tercero ya tiene.
     * Lo usa la actualización de terceros por API, que solo suma correos.
     *
     * @param  array<int, array{emailId?: int|null, emailValue?: string, emailTypeId: int|string}>  $emails
     */
    public function add(int $thirdPartyId, array $emails, ?string $actorUuid = null): void
    {
        $actor = $actorUuid ?? '1';

        $this->createMissing($thirdPartyId, $this->desiredPairs($emails, $actor), $this->currentLinks($thirdPartyId), $actor);
    }

    /**
     * Conjunto deseado de pares (email_id, email_type_id), sin repetidos.
     *
     * @param  array<int, array{emailId?: int|null, emailValue?: string, isNew?: bool, emailTypeId: int|string}>  $emails
     * @return array<string, array{email_id: int, email_type_id: int}> "emailId-typeId" => par
     */
    private function desiredPairs(array $emails, string $actor): array
    {
        $desired = [];
        foreach ($emails as $row) {
            $emailTypeId = (int) ($row['emailTypeId'] ?? 0);
            if ($emailTypeId <= 0) {
                continue;
            }

            $emailId = $this->resolveEmailId($row, $actor);
            if ($emailId === null) {
                continue;
            }

            // Deduplica el par (email, tipo) dentro del propio envío.
            $desired["{$emailId}-{$emailTypeId}"] = [
                'email_id' => $emailId,
                'email_type_id' => $emailTypeId,
            ];
        }

        return $desired;
    }

    /**
     * Links activos actuales del tercero (SoftDeletes excluye los eliminados).
     *
     * @return array<string, ThirdPartyEmailsLink> "emailId-typeId" => link
     */
    private function currentLinks(int $thirdPartyId): array
    {
        $currentByKey = [];
        foreach (ThirdPartyEmailsLink::query()->where('third_party_id', $thirdPartyId)->get() as $link) {
            $currentByKey["{$link->email_id}-{$link->email_type_id}"] = $link;
        }

        return $currentByKey;
    }

    /**
     * Crea los links que faltan (solo links; jamás toca la maestra emails). Los
     * que ya existen activos se dejan intactos.
     *
     * @param  array<string, array{email_id: int, email_type_id: int}>  $desired
     * @param  array<string, ThirdPartyEmailsLink>  $currentByKey
     */
    private function createMissing(int $thirdPartyId, array $desired, array $currentByKey, string $actor): void
    {
        foreach ($desired as $key => $pair) {
            if (isset($currentByKey[$key])) {
                continue;
            }

            ThirdPartyEmailsLink::create([
                'uuid' => Str::ulid()->toBase32(),
                'third_party_id' => $thirdPartyId,
                'email_id' => $pair['email_id'],
                'email_type_id' => $pair['email_type_id'],
                'status' => '1',
                'created_by' => $actor,
                'updated_by' => $actor,
            ]);
        }
    }

    /**
     * Resuelve el id del email de una fila vía el contrato shared del módulo
     * Emails (find-or-create): crea el correo si no existe, reutiliza el
     * existente y lo ACTIVA si estaba inactivo. Así la maestra se gestiona
     * siempre desde su módulo dueño, incluso cuando el usuario seleccionó un
     * registro existente.
     *
     * @param  array{emailId?: int|null, emailValue?: string, isNew?: bool}  $row
     */
    private function resolveEmailId(array $row, string $actor): ?int
    {
        $value = trim((string) ($row['emailValue'] ?? ''));

        if ($value !== '') {
            return (int) $this->emails->findOrCreate($value, $actor)['id'];
        }

        // Respaldo: fila sin valor textual pero con id existente seleccionado.
        $emailId = isset($row['emailId']) && $row['emailId'] !== null ? (int) $row['emailId'] : null;

        return ($emailId !== null && $emailId > 0) ? $emailId : null;
    }
}
