<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Evaluate;

use function array_sum;
use function count;
use function max;
use function min;

final readonly class EvaluationResult
{
    /**
     * @param float[] $scores
     */
    public function __construct(
        private array $scores,
    ) {
    }

    public function averageScore(): float
    {
        if ($this->scores === []) {
            return 0.0;
        }

        return array_sum($this->scores) / count($this->scores);
    }

    /**
     * @return float[]
     */
    public function perExampleScores(): array
    {
        return $this->scores;
    }

    public function count(): int
    {
        return count($this->scores);
    }

    public function minScore(): float
    {
        return $this->scores !== [] ? min($this->scores) : 0.0;
    }

    public function maxScore(): float
    {
        return $this->scores !== [] ? max($this->scores) : 0.0;
    }
}
