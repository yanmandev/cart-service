<?php

declare(strict_types=1);

namespace app\repositories\json;

use app\components\storage\JsonFileReader;
use app\components\storage\StorageException;
use InvalidArgumentException;
use TypeError;
use ValueError;

/**
 * Base for repositories backed by a JSON file with a list of records.
 *
 * The file is read and hydrated once, on first access. Any malformed record makes
 * the whole file invalid: a StorageException names the file and the record index.
 *
 * @template T of object
 */
abstract class AbstractJsonRepository
{
    /** @var array<string, T>|null */
    private ?array $items = null;

    public function __construct(private readonly JsonFileReader $reader)
    {
    }

    abstract protected function fileName(): string;

    /**
     * @param array<string, mixed> $row
     *
     * @return T
     */
    abstract protected function hydrate(array $row): object;

    /**
     * @param T $item
     */
    abstract protected function keyOf(object $item): string;

    /**
     * Hook for checks across all records (e.g. "exactly one delivery operator").
     *
     * @param array<string, T> $items
     *
     * @throws InvalidArgumentException
     */
    protected function validateAll(array $items): void
    {
    }

    /**
     * @return array<string, T>
     */
    protected function items(): array
    {
        return $this->items ??= $this->load();
    }

    /**
     * @param array<string, mixed> $row
     */
    protected static function required(array $row, string $key): mixed
    {
        if (!array_key_exists($key, $row)) {
            throw new InvalidArgumentException(sprintf('Field "%s" is required.', $key));
        }

        return $row[$key];
    }

    /**
     * @return array<string, T>
     */
    private function load(): array
    {
        $items = [];

        foreach ($this->reader->read($this->fileName()) as $index => $row) {
            try {
                if (!is_array($row)) {
                    throw new InvalidArgumentException('Record must be an object.');
                }

                $item = $this->hydrate($row);
                $key = $this->keyOf($item);

                if (isset($items[$key])) {
                    throw new InvalidArgumentException(sprintf('Duplicate key "%s".', $key));
                }

                $items[$key] = $item;
            } catch (InvalidArgumentException | TypeError | ValueError $e) {
                throw new StorageException(
                    sprintf('Invalid record #%s in "%s": %s', $index, $this->fileName(), $e->getMessage()),
                    0,
                    $e,
                );
            }
        }

        try {
            $this->validateAll($items);
        } catch (InvalidArgumentException $e) {
            throw new StorageException(sprintf('Invalid data in "%s": %s', $this->fileName(), $e->getMessage()), 0, $e);
        }

        return $items;
    }
}
