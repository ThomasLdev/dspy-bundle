<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Prediction;

/**
 * @implements \ArrayAccess<string, string>
 */
final class Prediction implements \ArrayAccess
{
    /**
     * @param array<string, string> $outputs
     */
    public function __construct(
        private array $outputs = [],
    ) {
    }

    public function get(string $key): ?string
    {
        return $this->outputs[$key] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->outputs;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->outputs[(string) $offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->outputs[(string) $offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->outputs[(string) $offset] = (string) $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->outputs[(string) $offset]);
    }
}
