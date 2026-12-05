<?php

declare(strict_types=1);

namespace app\tests\Unit\Components\Storage;

use app\components\storage\JsonFileReader;
use app\components\storage\StorageException;
use Codeception\Test\Unit;

final class JsonFileReaderTest extends Unit
{
    private string $dir;

    protected function _before(): void
    {
        $this->dir = codecept_output_dir('json-reader-' . uniqid());
        mkdir($this->dir);
    }

    protected function _after(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        rmdir($this->dir);
    }

    // Корректный JSON-файл читается в массив, кириллица не портится.
    public function testReadsJsonFile(): void
    {
        file_put_contents($this->dir . '/items.json', '[{"id": 1, "name": "Протеин"}]');

        $data = (new JsonFileReader($this->dir))->read('items.json');

        $this->assertSame([['id' => 1, 'name' => 'Протеин']], $data);
    }

    // Отсутствующий файл приводит к StorageException.
    public function testThrowsWhenFileMissing(): void
    {
        $this->expectException(StorageException::class);

        (new JsonFileReader($this->dir))->read('missing.json');
    }

    // Битый JSON приводит к StorageException.
    public function testThrowsOnInvalidJson(): void
    {
        file_put_contents($this->dir . '/broken.json', '{not json');

        $this->expectException(StorageException::class);

        (new JsonFileReader($this->dir))->read('broken.json');
    }
}
