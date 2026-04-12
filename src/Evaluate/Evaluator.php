<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Evaluate;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\ModuleInterface;

final readonly class Evaluator
{
    public function __construct(
        private ModuleInterface $module,
        private Dataset $dataset,
        private MetricInterface $metric,
    )
    {
    }

    public function evaluate(): EvaluationResult
    {
        $scores = [];

        foreach ($this->dataset as $example) {
            $prediction = $this->module->forward($example->inputs());
            $scores[] = $this->metric->score($example, $prediction);
        }

        return new EvaluationResult($scores);
    }
}
