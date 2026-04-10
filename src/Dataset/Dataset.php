<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Dataset;

/**
 * @implements \IteratorAggregate<int, Example>
 */
final class Dataset implements \IteratorAggregate, \Countable
{
    /**
     * @param Example[] $examples
     */
    public function __construct(
        private array $examples = [],
    ) {
    }

    /**
     * @return array{Dataset, Dataset}
     */
    public function split(float $trainRatio = 0.75): array
    {
        $shuffled = $this->examples;
        shuffle($shuffled);

        $splitIndex = (int) round(\count($shuffled) * $trainRatio);

        return [
            new self(\array_slice($shuffled, 0, $splitIndex)),
            new self(\array_slice($shuffled, $splitIndex)),
        ];
    }

    public function add(Example $example): void
    {
        $this->examples[] = $example;
    }

    public function get(int $index): Example
    {
        if (! isset($this->examples[$index])) {
            throw new \OutOfBoundsException(\sprintf('No example at index %d', $index));
        }

        return $this->examples[$index];
    }

    public function count(): int
    {
        return \count($this->examples);
    }

    /**
     * @return \ArrayIterator<int, Example>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->examples);
    }

    /**
     * @return Example[]
     */
    public function toArray(): array
    {
        return $this->examples;
    }
}
