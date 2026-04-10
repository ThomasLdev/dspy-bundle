<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\CandidateGenerator;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Optimizer\BootstrapFewShot;

/**
 * Generates multiple demo candidate sets via BootstrapFewShot with different shuffles.
 *
 * Like DSPy Python's create_n_fewshot_demo_sets():
 * - Set 0: zero-shot (empty demos)
 * - Set 1: top labeled examples from trainset
 * - Sets 2-N: bootstrapped with random shuffles
 */
final readonly class DemoCandidateGenerator
{
    public function __construct(
        private MetricInterface $metric,
        private int $maxDemos = 4,
        private float $minScoreThreshold = 0.5,
    ) {
    }

    /**
     * @return Example[][] Array of demo candidate sets
     */
    public function generate(
        AbstractModule $module,
        Dataset $trainset,
        int $numCandidateSets = 6,
    ): array {
        $candidateSets = [];

        // Set 0: zero-shot (no demos)
        $candidateSets[] = [];

        if ($numCandidateSets <= 1) {
            return $candidateSets;
        }

        // Set 1: labeled examples (first N from trainset)
        $labeled = [];
        $count = 0;
        foreach ($trainset as $example) {
            if ($count >= $this->maxDemos) {
                break;
            }
            $labeled[] = $example;
            ++$count;
        }
        $candidateSets[] = $labeled;

        // Sets 2-N: bootstrap with shuffled trainsets
        for ($i = 2; $i < $numCandidateSets; ++$i) {
            $shuffledTrainset = $this->shuffleDataset($trainset);

            $optimizer = new BootstrapFewShot(
                metric: $this->metric,
                maxBootstrappedDemos: $this->maxDemos,
                maxLabeledDemos: $this->maxDemos,
                minScoreThreshold: $this->minScoreThreshold,
            );

            $optimized = $optimizer->compile($module, $shuffledTrainset);
            $candidateSets[] = $optimized->getDemos();
        }

        return $candidateSets;
    }

    private function shuffleDataset(Dataset $dataset): Dataset
    {
        $examples = $dataset->toArray();
        shuffle($examples);

        return new Dataset($examples);
    }
}
