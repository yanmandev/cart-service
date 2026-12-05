<?php

declare(strict_types=1);

namespace app\tests\Support;

use app\components\storage\JsonFileReader;

/**
 * Временный каталог с JSON-файлами для тестов репозиториев.
 */
trait TempDataDir
{
    private ?string $tempDataDir = null;

    protected function _after(): void
    {
        if ($this->tempDataDir !== null) {
            array_map('unlink', glob($this->tempDataDir . '/*') ?: []);
            rmdir($this->tempDataDir);
            $this->tempDataDir = null;
        }
    }

    /**
     * @param array<string, mixed> $files имя файла => данные, которые запишутся в него как JSON
     */
    private function readerWith(array $files): JsonFileReader
    {
        $this->tempDataDir ??= codecept_output_dir('data-' . uniqid());

        if (!is_dir($this->tempDataDir)) {
            mkdir($this->tempDataDir);
        }

        foreach ($files as $name => $data) {
            file_put_contents($this->tempDataDir . '/' . $name, json_encode($data, JSON_UNESCAPED_UNICODE));
        }

        return new JsonFileReader($this->tempDataDir);
    }
}
