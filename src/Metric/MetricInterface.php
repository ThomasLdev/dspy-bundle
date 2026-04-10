<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Metric;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Prediction\Prediction;

interface MetricInterface
{
    /**
     * Score a prediction against an expected example.
     *
     * @return float 0.0 (worst) to 1.0 (best)
     */
    public function score(Example $example, Prediction $prediction): float;
}
