<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Storage;

/** Archivo ya guardado en el disco de los adjuntos. */
final readonly class StoredThirdPartyFile
{
    public function __construct(
        public string $name,
        public string $url,
        public float $sizeMb,
        public string $extension,
    ) {}
}
