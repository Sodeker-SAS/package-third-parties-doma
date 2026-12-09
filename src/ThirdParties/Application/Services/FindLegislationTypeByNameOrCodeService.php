<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;

final class FindLegislationTypeByNameOrCodeService
{
    public function __construct(private LegislationTypeRepositoryInterface $repository) {}

    public function execute(string $name): ?int
    {
        $legislationType = $this->repository->findByNameOrCode($name);

        if (! $legislationType) {
            return null;
        }

        return $legislationType->id();
    }
}
