<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionRemovalContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyInUseException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyUsageRepositoryInterface;

/**
 * Elimina (borrado lógico) un tercero que nadie usa. Si otro registro de la empresa
 * lo referencia, o usa los datos de una de sus extensiones (p. ej. un contrato o una
 * nómina del colaborador), no se elimina: se puede inactivar.
 *
 * Al eliminarlo, en la misma transacción y con la misma fecha, se borran lógicamente
 * sus registros propios (tipos, correos, adjuntos, perfil tributario, dirección) y
 * sus extensiones. La bitácora tributaria se conserva.
 */
final class DeleteThirdPartyHandler
{
    /**
     * @param  iterable<ThirdPartyExtensionRemovalContract>  $extensions
     */
    public function __construct(
        private ThirdPartyRepositoryInterface $repo,
        private ThirdPartyUsageRepositoryInterface $usage,
        private ThirdPartyAddressRepositoryInterface $addresses,
        private iterable $extensions,
        private string $connection,
    ) {}

    public function handle(DeleteThirdPartyCommand $c): void
    {
        if ($this->usage->isInUse($c->id)) {
            throw ThirdPartyInUseException::cannotDelete();
        }

        foreach ($this->extensions as $extension) {
            if ($extension->isInUse($c->id)) {
                throw ThirdPartyInUseException::cannotDelete();
            }
        }

        DB::connection($this->connection)->transaction(function () use ($c): void {
            $at = new \DateTimeImmutable;

            foreach ($this->extensions as $extension) {
                $extension->softDelete($c->id, $at);
            }
            $this->usage->softDeleteOwnRecords($c->id, $at);
            $this->addresses->softDelete($c->id);
            $this->repo->delete($c->id);
        });
    }
}
