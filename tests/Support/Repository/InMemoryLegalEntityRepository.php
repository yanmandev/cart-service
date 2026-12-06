<?php

declare(strict_types=1);

namespace app\tests\Support\Repository;

use app\models\catalog\LegalEntity;
use app\repositories\LegalEntityRepositoryInterface;
use LogicException;

final class InMemoryLegalEntityRepository implements LegalEntityRepositoryInterface
{
    /** @var array<string, LegalEntity> */
    private array $entities = [];

    public function __construct(LegalEntity ...$entities)
    {
        foreach ($entities as $entity) {
            $this->entities[$entity->id] = $entity;
        }
    }

    public function find(string $id): ?LegalEntity
    {
        return $this->entities[$id] ?? null;
    }

    public function all(): array
    {
        return $this->entities;
    }

    public function deliveryOperator(): LegalEntity
    {
        foreach ($this->entities as $entity) {
            if ($entity->deliveryOperator) {
                return $entity;
            }
        }

        throw new LogicException('Delivery operator is not configured.');
    }
}
