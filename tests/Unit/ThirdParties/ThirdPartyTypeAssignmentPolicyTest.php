<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Tests\Support\FakeSharedCatalog;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InactiveThirdPartyTypeException;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyTypeAssignmentPolicy;

/*
| Un tipo tercero inactivo no se asigna a un tercero que no lo tenía; el que ya lo
| tiene lo conserva. Tipos: 1 Cliente (activo), 2 Conductor y 3 EPS (inactivos).
*/

function typeAssignmentPolicy(): ThirdPartyTypeAssignmentPolicy
{
    return new ThirdPartyTypeAssignmentPolicy(new FakeSharedCatalog(inactiveThirdPartyTypes: [2 => 'Conductor', 3 => 'EPS']));
}

it('deja asignar tipos activos', function () {
    typeAssignmentPolicy()->ensureAssignable([1]);
})->throwsNoExceptions();

it('no deja asignar un tipo inactivo a un tercero nuevo', function () {
    typeAssignmentPolicy()->ensureAssignable([1, 2]);
})->throws(InactiveThirdPartyTypeException::class, 'El tipo tercero «Conductor» está inactivo: no se puede asignar.');

it('nombra todos los tipos inactivos pedidos', function () {
    typeAssignmentPolicy()->ensureAssignable([2, 3]);
})->throws(InactiveThirdPartyTypeException::class, 'Los tipos tercero «Conductor», «EPS» están inactivos: no se pueden asignar.');

it('conserva el tipo inactivo que el tercero ya tenía', function () {
    typeAssignmentPolicy()->ensureAssignable([1, 2], [2]);
})->throwsNoExceptions();

it('no agrega otro tipo inactivo aunque ya tenga uno', function () {
    typeAssignmentPolicy()->ensureAssignable([2, 3], [2]);
})->throws(InactiveThirdPartyTypeException::class, 'El tipo tercero «EPS» está inactivo: no se puede asignar.');
