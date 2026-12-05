<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\catalog\LegalEntity;

interface LegalEntityRepositoryInterface
{
    public function find(string $id): ?LegalEntity;

    /**
     * @return array<string, LegalEntity> keyed by id
     */
    public function all(): array;

    /**
     * The legal entity that receives payment for delivery.
     */
    public function deliveryOperator(): LegalEntity;
}
