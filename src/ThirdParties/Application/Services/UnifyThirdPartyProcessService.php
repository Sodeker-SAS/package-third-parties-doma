<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class UnifyThirdPartyProcessService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $thirdPartyRepository,
        private iterable $contracts, // Iterable de contracts para verificar referencias importantes del tercero (adjuntos)
        private iterable $contractsVoucherDetailsForAccountsAndDateUpdates, // Iterable de contracts para actualizar por cuentas en voucher_details y balances (saldos para reportes)
        private iterable $contractsAccountReceivablesForDateUpdates, // Iterable de contracts para actualizar por rango de fechas en account_receivable
    ) {}

    public function execute(array $data) // Aquí se ejecuta el proceso para unificar los terceros
    {
        DB::connection($this->tenantDatabaseConnection())->transaction(function () use ($data) {
            $now = now()->toDateTimeString();
            // PASO 1: Validar referencias del tercero origen (en otras tablas - de otros módulos)
            $references = []; // Array para almacenar las referencias de los terceros
            foreach ($this->contracts as $contract) {
                $ids = $contract->findReferencesByThirdPartyId($data['fromThirdPartyId']);

                if (! empty($ids)) {
                    $references[$contract->referenceKey()] = $ids;
                }
            }

            // PASO 1.1: Buscar referencias por tercero origen en voucher_details y balances (saldos para reportes) por cuentas y rango de fechas (rango de fechas puede ser vacío)
            $referencesThirdPartyByAccounts = [];
            foreach ($this->contractsVoucherDetailsForAccountsAndDateUpdates as $contract) {
                $ids = $contract->findReferencesByTPIdAndAccountIds($data['fromThirdPartyId'], $data['accountsList'], $data['startDate'], $data['endDate']);
                if (! empty($ids)) {
                    $referencesThirdPartyByAccounts[$contract->referenceKey()] = $ids;
                }
            }
            if (! empty($referencesThirdPartyByAccounts)) {
                $references = array_merge($references, $referencesThirdPartyByAccounts); // Si hay referencias en voucher_details o balances, se agregan a las referencias generales
            }

            // PASO 1.2: Buscar referencias por tercero origen en account_receivables por rango de fechas (rango de fechas puede ser vacío)
            $referencesAccountReceivable = [];
            foreach ($this->contractsAccountReceivablesForDateUpdates as $contract) {
                $ids = $contract->findReferencesByTPIdAndDateRange($data['fromThirdPartyId'], $data['startDate'], $data['endDate']);
                if (! empty($ids)) {
                    $referencesAccountReceivable[$contract->referenceKey()] = $ids;
                }
            }
            if (! empty($referencesAccountReceivable)) {
                $references = array_merge($references, $referencesAccountReceivable); // Si hay referencias en account_receivables, se agregan a las referencias generales
            }

            // Armar el json para el change_history del tercero origen
            $eventsFromThirdParty = [
                [
                    'type' => 'unification',
                    'origin_third_party_id' => $data['fromThirdPartyId'],
                    'destination_third_party_id' => $data['toThirdPartyId'],
                    'accounts_applied' => $data['accountsList'],
                    'range_dates_applied' => [
                        'start_date' => $data['startDate'],
                        'end_date' => $data['endDate'],
                    ],
                    'references' => $references,
                    'performed_at' => $now,
                    'performed_by' => $data['actorId'],
                ],
            ];

            if ($data['disableBadThirdParty'] == 1) { // Si se debe inhabilitar el tercero origen
                $eventsFromThirdParty[] = [
                    'type' => 'deactivation',
                    'reason' => 'unification',
                    'performed_at' => $now,
                    'performed_by' => $data['actorId'],
                ];
            }

            $eventsToThirdParty = [
                [
                    'type' => 'unification',
                    'origin_third_party_id' => $data['fromThirdPartyId'],
                    'accounts_applied' => $data['accountsList'],
                    'range_dates_applied' => [
                        'start_date' => $data['startDate'],
                        'end_date' => $data['endDate'],
                    ],
                    'references' => $references,
                    'performed_at' => $now,
                    'performed_by' => $data['actorId'],
                ],
            ];

            // Para cuando no se aplica filtro de cuentas o rango de fechas
            // MOVIMIENTO CRÍTICO: Si no hay referencias, se actualiza TODO!!

            // PASO 3: Actualizar las referencias del tercero origen a destino
            // Tabla: third_party_attachments
            if (! ($data['disableBadThirdParty']) == 1) { // Si hay referencias, se actualizan los adjuntos del tercero origen a destino!! solo cuando el de origen se inhabilita
                foreach ($this->contracts as $contract) {
                    $contract->updateReferencesByThirdPartyId(
                        $data['fromThirdPartyId'],
                        $data['toThirdPartyId']
                    );
                }
            }

            // PASO 3.01: Armar el array de data para actualizar los balances (saldos para reportes) por cuentas y tercero
            $dataBalances = [
                'from_third_party_id' => $data['fromThirdPartyId'],
                'to_third_party_id' => $data['toThirdPartyId'],
                'accounts' => $data['accountsList'],
                'start_date' => $data['startDate'],
                'end_date' => $data['endDate'],
            ];

            // Actualizamos (unificamos) por cuentas y rango de fechas en voucher_details
            // SI NO SE PASAN CUENTAS y/o RANGO DE FECHAS SE HACE DE FORMA MASIVA!!
            // PASO 3.1: Actualizar (unificar) por cuentas y rango de fechas en voucher_details
            if ($referencesThirdPartyByAccounts) {
                // Si hay referencias en voucher_details o balances, se actualizan los registros que vayan en el array $referencesThirdPartyByAccounts!!
                foreach ($this->contractsVoucherDetailsForAccountsAndDateUpdates as $contract) { // Enviamos el id del tercero destino, el array de referencias y el array de data para actualizar los balances (saldos para reportes)
                    $contract->updateReferencesByTPIdAndAccountIds($data['toThirdPartyId'], $referencesThirdPartyByAccounts, $dataBalances);
                }
            } // Si no hay referencias en voucher_details o balances, no se actualiza nada!! En esas tablas

            // Actualizamos (unificamos) por rango de fechas en account_receivable
            // SI NO SE PASA RANGO DE FECHAS SE HACE DE FORMA MASIVA!!
            // PASO 3.2: Actualizar (unificar) por rango de fechas en account_receivable
            if ($referencesAccountReceivable) { // Si hay referencias en account_receivables, se actualizan los registros que vayan en el array $referencesAccountReceivable!!
                foreach ($this->contractsAccountReceivablesForDateUpdates as $contract) { // Enviamos el id del tercero destino y el array de referencias
                    $contract->updateReferencesByTPIdAndDateRange($data['toThirdPartyId'], $referencesAccountReceivable);
                }
            } // Si no hay referencias en account_receivables, no se actualiza nada!! En esa tabla

            // PASO 4: Actualizar el tercero origen y el tercero destino
            // Desactivar el tercero origen si se pide
            // Dejar historial de cambio en ambos terceros
            $this->thirdPartyRepository->unifyThirdParty($data['fromThirdPartyId'], $eventsFromThirdParty, $data['disableBadThirdParty']);
            $this->thirdPartyRepository->unifyThirdParty($data['toThirdPartyId'], $eventsToThirdParty, 0); // El tercero destino no se desactiva NUNCA!!
        });
    }

    private function tenantDatabaseConnection(): string
    {
        return (string) config('database.tenant_connection', 'tenant');
    }
}

/*
    Proceso paso a paso de unificación de terceros con filtros dinámicos.

    El array $data puede tener lo siguiente:
    - fromThirdPartyId: ID del tercero origen
    - disableBadThirdParty: 0 o 1, si se debe inhabilitar el tercero origen
    - toThirdPartyId: ID del tercero destino
    - actorId: ID del usuario realizando la acción
    - accountsList: array de IDs de cuentas; puede ser vacío (aplica a todas)
    - startDate: fecha inicio como string (YYYY-MM-DD); puede ser null
    - endDate: fecha fin como string (YYYY-MM-DD); puede ser null

    Lógica a implementar:
    - Si accountsList es vacío Y startDate/endDate son null:
        => La unificación se hace para TODAS LAS CUENTAS y para TODO el HISTORIAL (sin filtro de fechas/cuentas).
    - Si accountsList trae valores, o startDate/endDate trae valores:
        => La unificación aplica solo a esos filtros (se deben pasar estos filtros a los contracts).

    - El parámetro disableBadThirdParty controla si se inhabilita el tercero origen o no después de la unificación (se maneja más adelante, pero lo documentamos).

    Se debe pasar a cada contract los filtros correspondientes
    (por ejemplo, accountsList, startDate, endDate), si existen, para que el contract sepa si actualizar todo o solo lo filtrado.
*/
