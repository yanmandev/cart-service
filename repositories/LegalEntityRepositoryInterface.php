<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\catalog\LegalEntity;

interface LegalEntityRepositoryInterface
{
    public function find(string $id): ?LegalEntity;

    /**
     * @return array<string, LegalEntity> ключ — id
     */
    public function all(): array;

    /**
     * Юрлицо, которое получает оплату за доставку.
     */
    public function deliveryOperator(): LegalEntity;
}
