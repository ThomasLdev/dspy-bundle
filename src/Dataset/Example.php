<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Dataset;

/**
 * @implements \ArrayAccess<string, mixed>
 */
final class Example implements \ArrayAccess
{
    /**
     * @var string[]
     */
    private array $inputKeys = [];

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private array $data = [],
    ) {
    }

    /**
     * @param string[] $keys
     */
    public function withInputs(array $keys): self
    {
        $clone = clone $this;
        $clone->inputKeys = $keys;

        return $clone;
    }

    /**
     * @return array<string, mixed>
     */
    public function inputs(): array
    {
        if ($this->inputKeys === []) {
            return $this->data;
        }

        return array_intersect_key($this->data, array_flip($this->inputKeys));
    }

    /**
     * @return array<string, mixed>
     */
    public function labels(): array
    {
        if ($this->inputKeys === []) {
            return [];
        }

        return array_diff_key($this->data, array_flip($this->inputKeys));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function with(string $key, mixed $value): self
    {
        $clone = clone $this;
        $clone->data[$key] = $value;

        return $clone;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[(string) $offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[(string) $offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->data[(string) $offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[(string) $offset]);
    }
}
