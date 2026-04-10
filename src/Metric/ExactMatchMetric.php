<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Metric;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Prediction\Prediction;

final readonly class ExactMatchMetric implements MetricInterface
{
    public function __construct(
        private string $field,
    ) {
    }

    public function score(Example $example, Prediction $prediction): float
    {
        $expected = $example->get($this->field);
        $actual = $prediction->get($this->field);

        if (! \is_string($expected) || ! \is_string($actual)) {
            return 0.0;
        }

        return trim($expected) === trim($actual) ? 1.0 : 0.0;
    }
}
