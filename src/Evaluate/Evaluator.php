<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Evaluate;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\ModuleInterface;

final class Evaluator
{
    public function evaluate(
        ModuleInterface $module,
        Dataset $dataset,
        MetricInterface $metric,
    ): EvaluationResult {
        $scores = [];

        foreach ($dataset as $example) {
            $prediction = $module->forward($example->inputs());
            $scores[] = $metric->score($example, $prediction);
        }

        return new EvaluationResult($scores);
    }
}
