<?php

declare(strict_types=1);

namespace app\components\storage;

use Yii;

/**
 * Reads JSON data files (catalog, categories, legal entities, ...) from the data directory.
 */
final class JsonFileReader
{
    private readonly string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim(Yii::getAlias($basePath), '/\\');
    }

    /**
     * @return array<mixed>
     *
     * @throws StorageException
     */
    public function read(string $name): array
    {
        $path = $this->basePath . DIRECTORY_SEPARATOR . $name;

        if (!is_file($path) || !is_readable($path)) {
            throw new StorageException(sprintf('Data file "%s" not found.', $name));
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new StorageException(sprintf('Data file "%s" contains invalid JSON.', $name), 0, $e);
        }

        if (!is_array($data)) {
            throw new StorageException(sprintf('Data file "%s" must contain a JSON object or array.', $name));
        }

        return $data;
    }
}
