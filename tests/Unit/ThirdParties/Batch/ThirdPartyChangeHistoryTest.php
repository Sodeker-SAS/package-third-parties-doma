<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyChangeHistory;

afterEach(fn () => Carbon::setTestNow());

it('arma el evento de actualización solo con los campos que cambiaron', function () {
    Carbon::setTestNow('2026-10-19 08:30:00');

    $event = ThirdPartyChangeHistory::update(
        ['address' => 'Calle 1', 'phoneNumber' => '300', 'cityId' => 15],
        ['address' => 'Calle 2', 'phoneNumber' => '300', 'cityId' => 16],
        'ACTOR',
    );

    expect($event)->toBe([
        'type' => 'update',
        'performed_at' => '2026-10-19 08:30:00',
        'performed_by' => 'ACTOR',
        'changes' => [
            'address' => ['old' => 'Calle 1', 'new' => 'Calle 2'],
            'cityId' => ['old' => 15, 'new' => 16],
        ],
    ]);
});

it('compara sin distinguir el tipo, como siempre lo hizo la edición', function () {
    $event = ThirdPartyChangeHistory::update(['status' => '1', 'countryId' => 2], ['status' => 1, 'countryId' => '2'], 'ACTOR');

    expect($event['changes'])->toBe([]);
});
