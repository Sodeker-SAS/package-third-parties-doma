<?php

declare(strict_types=1);

use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveApiThirdPartyEmailsService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Arma el servicio con el catálogo compartido simulado. `$matches` mapea el
 * código o la descripción del tipo de correo al id resuelto (o null si no existe).
 *
 * @param  array<string, int|null>  $matches
 */
function makeResolver(array $matches): ResolveApiThirdPartyEmailsService
{
    $catalogs = Mockery::mock(SharedCatalogRepositoryInterface::class);
    $catalogs->shouldReceive('emailTypeIdByCodeOrDescription')
        ->andReturnUsing(fn (string $value): ?int => $matches[$value] ?? null);

    return new ResolveApiThirdPartyEmailsService($catalogs);
}

it('convierte el formato de API a links (emailTypeId + emailValue)', function () {
    $resolver = makeResolver(['01' => 5]);

    $links = $resolver->toLinks([
        ['email_type' => '01', 'email' => 'a@b.com'],
        ['email_type' => '01', 'email' => 'c@d.com'],
    ]);

    expect($links)->toBe([
        ['emailTypeId' => 5, 'emailValue' => 'a@b.com'],
        ['emailTypeId' => 5, 'emailValue' => 'c@d.com'],
    ]);
});

it('descarta filas con correo o tipo vacío y valores no-array', function () {
    $resolver = makeResolver(['01' => 5]);

    $links = $resolver->toLinks([
        ['email_type' => '01', 'email' => '  '],
        ['email_type' => '', 'email' => 'x@y.com'],
        'no-es-array',
        ['email_type' => '01', 'email' => 'ok@z.com'],
    ]);

    expect($links)->toBe([
        ['emailTypeId' => 5, 'emailValue' => 'ok@z.com'],
    ]);
});

it('lanza InvalidArgumentException si el tipo de correo no existe', function () {
    $resolver = makeResolver([]); // ningún tipo resuelve

    $resolver->toLinks([
        ['email_type' => '99', 'email' => 'a@b.com'],
    ]);
})->throws(InvalidArgumentException::class, 'Tipo de correo no encontrado: 99');

it('devuelve arreglo vacío cuando no hay correos', function () {
    $resolver = makeResolver(['01' => 5]);

    expect($resolver->toLinks([]))->toBe([]);
});
