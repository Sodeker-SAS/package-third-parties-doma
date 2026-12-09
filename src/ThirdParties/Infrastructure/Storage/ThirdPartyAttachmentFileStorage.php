<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Storage;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda los archivos de los adjuntos del tercero en el disco configurado
 * (`doma-third-parties.disk`), en `documentos/terceros/{tercero}`, con un nombre
 * único que conserva el original. La URL queda absoluta: las apps la leen desde
 * su propio host.
 */
final class ThirdPartyAttachmentFileStorage
{
    public function __construct(private string $disk) {}

    public function store(UploadedFile $file, int $thirdPartyId): StoredThirdPartyFile
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $baseName = Str::limit(Str::slug(pathinfo($originalName, PATHINFO_FILENAME), '_') ?: 'adjunto', 120, '');
        $fileName = $baseName.'_'.now()->format('Y-m-d_H-i-s').'_'.Str::lower(Str::random(6)).($extension !== '' ? '.'.$extension : '');

        $path = $file->storeAs("documentos/terceros/{$thirdPartyId}", $fileName, $this->disk);

        return new StoredThirdPartyFile(
            name: $originalName,
            url: Storage::disk($this->disk)->url($path),
            sizeMb: round(((int) $file->getSize()) / 1048576, 2),
            extension: $extension,
        );
    }
}
