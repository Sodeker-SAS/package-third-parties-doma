<?php

declare(strict_types=1);

use Sodeker\Attachments\Contracts\AttachmentStoragePort;
use Sodeker\Attachments\Domain\ValueObjects\AttachmentBinary;
use Sodeker\Attachments\Domain\ValueObjects\AttachmentLocation;
use Sodeker\Attachments\Domain\ValueObjects\AttachmentOwner;
use Sodeker\Attachments\Domain\ValueObjects\StoredAttachment;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\SaveThirdPartyAttachmentHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyAttachmentUrlService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyDocumentClassificationService;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InvalidThirdPartyAttachmentException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\AppBaseUrlRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyAttachmentKind;

/** Almacenamiento en memoria: anota lo que escribe y borra; `url` solo para las claves propias. */
function attachmentsStorage(): AttachmentStoragePort
{
    return new class implements AttachmentStoragePort
    {
        /** @var list<AttachmentOwner> */
        public array $owners = [];

        /** @var list<string> */
        public array $deleted = [];

        /** @var list<string> */
        public array $ownKeys = [];

        public function store(AttachmentBinary $binary, AttachmentOwner $owner): StoredAttachment
        {
            $this->owners[] = $owner;
            $key = "iris/tenant_acme/{$owner->module}/{$owner->entity}/{$owner->entityId}/{$owner->scope}/01ARCHIVO.pdf";
            $this->ownKeys[] = $key;

            return new StoredAttachment($key, $binary->originalName, 'pdf', $binary->sizeBytes, AttachmentLocation::localDisk('public'));
        }

        public function readStream(string $storageLocation, string $key)
        {
            return null;
        }

        public function delete(string $storageLocation, string $key): bool
        {
            $this->deleted[] = $key;

            return true;
        }

        public function url(string $storageLocation, string $key, int $expiresInMinutes = 5): ?string
        {
            return in_array($key, $this->ownKeys, true) ? "/storage/{$key}" : null;
        }
    };
}

/** Repositorio en memoria; `fail` hace fallar el registro. */
function attachmentsRepository(bool $fail = false): ThirdPartyAttachmentRepositoryInterface
{
    return new class($fail) implements ThirdPartyAttachmentRepositoryInterface
    {
        /** @var list<ThirdPartyAttachment> */
        public array $saved = [];

        public int $retired = 0;

        public function __construct(private readonly bool $fail) {}

        public function save(ThirdPartyAttachment $p): ThirdPartyAttachment
        {
            if ($this->fail) {
                throw new RuntimeException('La base no respondió.');
            }

            return $this->saved[] = $p;
        }

        public function findAttachmentsByThirdPartyId(int $thirdPartyId): array
        {
            return ['data' => $this->saved, 'total' => count($this->saved)];
        }

        public function findActiveByKind(int $thirdPartyId, ThirdPartyAttachmentKind $kind): ?ThirdPartyAttachment
        {
            return null;
        }

        public function retireActiveByKind(int $thirdPartyId, ThirdPartyAttachmentKind $kind): void
        {
            $this->retired++;
        }

        public function delete(string $uuid, ?int $thirdPartyId = null): void {}

        public function findIdsByThirdPartyId(int $thirdPartyId): array
        {
            return [];
        }

        public function reassignThirdParty(int $fromThirdPartyId, int $toThirdPartyId): void {}
    };
}

function attachmentsApps(array $baseUrls = []): AppBaseUrlRepositoryInterface
{
    return new class($baseUrls) implements AppBaseUrlRepositoryInterface
    {
        public function __construct(private readonly array $baseUrls) {}

        public function baseUrl(string $appSlug): ?string
        {
            return $this->baseUrls[$appSlug] ?? null;
        }
    };
}

/** Catálogo con un formulario `employees` › `identity` › `idCard`. */
function attachmentsClassification(): ValidateThirdPartyDocumentClassificationService
{
    $forms = new class implements ListApplicableThirdPartyFormsContract
    {
        public function execute(): array
        {
            return [new ThirdPartyFormDTO('employees', 'Colaborador', 'extension', 1, [], [
                ['code' => 'identity', 'name' => 'Identificación', 'types' => [['code' => 'idCard', 'name' => 'Cédula', 'hasExpiration' => false]]],
            ])];
        }
    };

    return new ValidateThirdPartyDocumentClassificationService($forms);
}

function attachmentsHandler(AttachmentStoragePort $storage, ThirdPartyAttachmentRepositoryInterface $repo): SaveThirdPartyAttachmentHandler
{
    return new SaveThirdPartyAttachmentHandler(
        $repo,
        $storage,
        attachmentsClassification(),
        new ResolveThirdPartyAttachmentUrlService($storage, attachmentsApps(), 'iris'),
        'iris',
        'tenant',
    );
}

function attachmentsFile(string $name = 'cedula.pdf'): AttachmentBinary
{
    $stream = fopen('php://memory', 'r+');
    fwrite($stream, '%PDF-1.4');
    rewind($stream);

    return AttachmentBinary::fromStream($stream, $name, 8);
}

function storedAttachment(?string $location, ?string $app, string $url): ThirdPartyAttachment
{
    $now = new DateTimeImmutable;

    return new ThirdPartyAttachment(1, 'A1', 7, ThirdPartyAttachmentKind::Document, null, null, null, null, 'cedula.pdf', $url, $location, $app, 0.01, 'pdf', null, null, false, null, null, $now, $now);
}

it('guarda el archivo por tercero y carpeta, y registra la clave, la ubicación y la app', function (): void {
    $storage = attachmentsStorage();
    $repo = attachmentsRepository();

    $dto = attachmentsHandler($storage, $repo)->handle(new SaveThirdPartyAttachmentCommand(
        thirdPartyId: 7,
        file: attachmentsFile(),
        actorUuid: str_repeat('A', 26),
        formCode: 'employees',
        categoryCode: 'identity',
        typeCode: 'idCard',
    ));

    $owner = $storage->owners[0];
    $saved = $repo->saved[0];

    expect([$owner->module, $owner->entity, $owner->entityId, $owner->scope])->toBe(['third_parties', 'third_party', 7, 'documents'])
        ->and($owner->purpose())->toBe('third_parties.documents')
        ->and($saved->url())->toBe('iris/tenant_acme/third_parties/third_party/7/documents/01ARCHIVO.pdf')
        ->and($saved->storageLocation())->toBe('local:public')
        ->and($saved->storageApp())->toBe('iris')
        ->and($saved->name())->toBe('cedula.pdf')
        ->and($dto->url)->toBe('/storage/iris/tenant_acme/third_parties/third_party/7/documents/01ARCHIVO.pdf');
});

it('guarda la foto en su carpeta y retira la anterior', function (): void {
    $storage = attachmentsStorage();
    $repo = attachmentsRepository();

    attachmentsHandler($storage, $repo)->handle(new SaveThirdPartyAttachmentCommand(
        thirdPartyId: 7,
        file: attachmentsFile('foto.png'),
        actorUuid: str_repeat('A', 26),
        kind: 'avatar',
    ));

    expect($storage->owners[0]->scope)->toBe('avatar')
        ->and($repo->retired)->toBe(1);
});

it('borra el archivo escrito si el registro falla', function (): void {
    $storage = attachmentsStorage();

    expect(fn () => attachmentsHandler($storage, attachmentsRepository(fail: true))->handle(new SaveThirdPartyAttachmentCommand(
        thirdPartyId: 7,
        file: attachmentsFile(),
        actorUuid: str_repeat('A', 26),
    )))->toThrow(RuntimeException::class);

    expect($storage->deleted)->toBe(['iris/tenant_acme/third_parties/third_party/7/documents/01ARCHIVO.pdf']);
});

it('rechaza un tipo de documento fuera del catálogo sin escribir el archivo', function (): void {
    $storage = attachmentsStorage();

    expect(fn () => attachmentsHandler($storage, attachmentsRepository())->handle(new SaveThirdPartyAttachmentCommand(
        thirdPartyId: 7,
        file: attachmentsFile(),
        actorUuid: str_repeat('A', 26),
        formCode: 'employees',
        categoryCode: 'identity',
        typeCode: 'passport',
    )))->toThrow(InvalidThirdPartyAttachmentException::class);

    expect($storage->owners)->toBe([]);
});

it('arma la dirección de cada adjunto según dónde quedó el archivo', function (): void {
    $storage = attachmentsStorage();
    $storage->ownKeys[] = 'suite/tenant_acme/third_parties/third_party/7/documents/01PROPIO.pdf';
    $urls = new ResolveThirdPartyAttachmentUrlService($storage, attachmentsApps(['iris' => 'http://iris.test/']), 'suite');

    // Anterior a los adjuntos por empresa: la dirección pública guardada.
    expect($urls->execute(storedAttachment(null, null, 'http://iris.test/storage/documentos/cedula.pdf')))->toBe('http://iris.test/storage/documentos/cedula.pdf')
        // Guardado por esta app: lo arma el almacenamiento.
        ->and($urls->execute(storedAttachment('local:public', 'suite', 'suite/tenant_acme/third_parties/third_party/7/documents/01PROPIO.pdf')))
        ->toBe('/storage/suite/tenant_acme/third_parties/third_party/7/documents/01PROPIO.pdf')
        // Guardado por otra app en su disco local público: la dirección de esa app.
        ->and($urls->execute(storedAttachment('local:public', 'iris', 'iris/tenant_acme/third_parties/third_party/7/documents/01OTRO.pdf')))
        ->toBe('http://iris.test/storage/iris/tenant_acme/third_parties/third_party/7/documents/01OTRO.pdf')
        // En un disco privado de otra app no hay dirección pública.
        ->and($urls->execute(storedAttachment('local:local', 'iris', 'iris/tenant_acme/third_parties/third_party/7/documents/01OTRO.pdf')))->toBeNull();
});
