<?php

declare(strict_types=1);

namespace app\repositories\json;

use app\models\catalog\LegalEntity;
use app\repositories\LegalEntityRepositoryInterface;
use InvalidArgumentException;

/**
 * @extends AbstractJsonRepository<LegalEntity>
 */
final class JsonLegalEntityRepository extends AbstractJsonRepository implements LegalEntityRepositoryInterface
{
    public function find(string $id): ?LegalEntity
    {
        return $this->items()[$id] ?? null;
    }

    public function all(): array
    {
        return $this->items();
    }

    public function deliveryOperator(): LegalEntity
    {
        foreach ($this->items() as $entity) {
            if ($entity->deliveryOperator) {
                return $entity;
            }
        }

        // Недостижимо: validateAll() гарантирует ровно одного оператора.
        throw new \LogicException('Delivery operator is not configured.');
    }

    protected function fileName(): string
    {
        return 'legal_entities.json';
    }

    protected function hydrate(array $row): LegalEntity
    {
        return new LegalEntity(
            id: self::required($row, 'id'),
            name: self::required($row, 'name'),
            inn: self::required($row, 'inn'),
            deliveryOperator: (bool) ($row['deliveryOperator'] ?? false),
        );
    }

    protected function keyOf(object $item): string
    {
        return $item->id;
    }

    protected function validateAll(array $items): void
    {
        $operators = array_filter($items, static fn (LegalEntity $entity): bool => $entity->deliveryOperator);

        if (count($operators) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Exactly one delivery operator is required, %d found.',
                count($operators),
            ));
        }
    }
}
