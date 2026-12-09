<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Support;

use Sodeker\ThirdParties\Catalog\Contracts\ThirdPartyFieldDataContract;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\CurrentTenantRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyFormCatalogRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyTypeFormRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\Services\ApplicableThirdPartyFormsResolver;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyTypeForms;

/**
 * Lo que el catálogo dice de la empresa en uso, leído una vez por petición
 * (se registra `scoped`): los formularios con los campos que puede usar y sus
 * tipos tercero.
 */
final class ThirdPartyCatalogSnapshot
{
    /** @var array<string, ThirdPartyFormDefinition>|null */
    private ?array $applicable = null;

    /** @var array<int, ThirdPartyTypeForms>|null */
    private ?array $types = null;

    /** @var list<string>|null */
    private ?array $contractedApps = null;

    /** @param  iterable<ThirdPartyFieldDataContract>  $fieldData  quién confirma los datos que piden los campos */
    public function __construct(
        private readonly ThirdPartyFormCatalogRepositoryInterface $forms,
        private readonly ThirdPartyTypeFormRepositoryInterface $typeForms,
        private readonly CurrentTenantRepositoryInterface $tenant,
        private readonly ApplicableThirdPartyFormsResolver $resolver,
        private readonly iterable $fieldData = [],
    ) {}

    /** @return array<string, ThirdPartyFormDefinition> por código, en orden */
    public function applicableForms(): array
    {
        if ($this->applicable === null) {
            $forms = $this->forms->all();
            $this->applicable = $this->resolver->applicable(
                $forms,
                $this->contractedAppSlugs(),
                $this->availableData($forms),
            );
        }

        return $this->applicable;
    }

    /**
     * Claves de datos que la empresa tiene, entre las que piden los campos. Solo
     * se pregunta por las de los campos que la empresa podría usar: formulario y
     * campo de apps contratadas (sin SAT no se consultan sus centros de costos).
     *
     * @param  list<ThirdPartyFormDefinition>  $forms
     * @return list<string>
     */
    private function availableData(array $forms): array
    {
        $apps = $this->contractedAppSlugs();
        $wanted = [];
        foreach ($forms as $form) {
            if ($form->isAvailableFor($apps)) {
                array_push($wanted, ...$form->requiredDataKeys($apps));
            }
        }
        if ($wanted === []) {
            return [];
        }

        $available = [];
        foreach ($this->fieldData as $data) {
            if (in_array($data->key(), $wanted, true) && $data->exists()) {
                $available[] = $data->key();
            }
        }

        return array_values(array_unique($available));
    }

    /** @return list<string> slugs de las apps contratadas, Suite incluida */
    public function contractedAppSlugs(): array
    {
        return $this->contractedApps ??= $this->tenant->contractedAppSlugs();
    }

    /** @return array<int, ThirdPartyTypeForms> por id */
    public function types(): array
    {
        if ($this->types === null) {
            $this->types = [];
            foreach ($this->typeForms->all() as $type) {
                $this->types[$type->id] = $type;
            }
        }

        return $this->types;
    }

    /**
     * @param  list<int|string>  $typeIds
     * @return list<ThirdPartyTypeForms>
     */
    public function typesById(array $typeIds): array
    {
        $types = $this->types();

        return array_values(array_filter(array_map(
            static fn (int|string $id): ?ThirdPartyTypeForms => $types[(int) $id] ?? null,
            $typeIds,
        )));
    }

    public function resolver(): ApplicableThirdPartyFormsResolver
    {
        return $this->resolver;
    }
}
