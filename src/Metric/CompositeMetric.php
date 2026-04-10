<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Metric;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Prediction\Prediction;

final readonly class CompositeMetric implements MetricInterface
{
    /**
     * @param MetricInterface[] $metrics
     * @param float[]           $weights
     */
    public function __construct(
        private array $metrics,
        private array $weights,
    ) {
        if (\count($metrics) !== \count($weights)) {
            throw new \InvalidArgumentException('Metrics and weights must have the same count');
        }
    }

    public function score(Example $example, Prediction $prediction): float
    {
        $totalWeight = array_sum($this->weights);

        if ($totalWeight <= 0.0) {
            return 0.0;
        }

        $weightedSum = 0.0;

        foreach ($this->metrics as $i => $metric) {
            $weightedSum += $metric->score($example, $prediction) * $this->weights[$i];
        }

        return $weightedSum / $totalWeight;
    }
}
