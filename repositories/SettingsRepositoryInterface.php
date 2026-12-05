<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\ShopSettings;

interface SettingsRepositoryInterface
{
    public function get(): ShopSettings;
}
