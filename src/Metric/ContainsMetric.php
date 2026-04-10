<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Metric;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Prediction\Prediction;

final readonly class ContainsMetric implements MetricInterface
{
    public function __construct(
        private string $field,
        private string $needle,
    ) {
    }

    public function score(Example $example, Prediction $prediction): float
    {
        $value = $prediction->get($this->field);

        if ($value === null) {
            return 0.0;
        }

        return str_contains($value, $this->needle) ? 1.0 : 0.0;
    }
}
