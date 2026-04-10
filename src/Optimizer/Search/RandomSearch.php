<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\Search;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Evaluate\Evaluator;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\AbstractModule;

/**
 * Random Search strategy for MIPROv2.
 *
 * Samples random combinations of (instruction, demos) and keeps the best one.
 * Simpler than TPE but effective — explores ~80% as well for categorical spaces.
 */
final readonly class RandomSearch implements SearchStrategyInterface
{
    public function __construct(
        private ?int $seed = null,
    ) {
    }

    /**
     * @param string[]    $instructions
     * @param Example[][] $demoCandidates
     */
    public function search(
        AbstractModule $module,
        array $instructions,
        array $demoCandidates,
        Dataset $valset,
        MetricInterface $metric,
        int $numTrials,
    ): SearchResult {
        $evaluator = new Evaluator();

        $bestScore = -1.0;
        $bestInstructionIdx = 0;
        $bestDemosIdx = 0;
        $testedCombinations = [];

        if ($instructions === []) {
            return new SearchResult('', [], 0.0, 0);
        }

        // Cap trials at the total number of possible combinations
        $maxCombinations = \count($instructions) * max(1, \count($demoCandidates));
        $numTrials = min($numTrials, $maxCombinations);
        $instrMax = \count($instructions) - 1;
        $demosMax = \count($demoCandidates) - 1;

        if ($this->seed !== null) {
            mt_srand($this->seed);
        }

        for ($trial = 0; $trial < $numTrials; ++$trial) {
            // Sample a unique combination
            do {
                $instrIdx = random_int(0, $instrMax);
                $demosIdx = $demosMax >= 0 ? random_int(0, $demosMax) : -1;
                $key = "{$instrIdx}:{$demosIdx}";
            } while (isset($testedCombinations[$key]) && \count($testedCombinations) < $maxCombinations);

            $testedCombinations[$key] = true;

            // Configure module with this combination
            $candidate = clone $module;
            $candidate->setInstructions($instructions[$instrIdx]);
            if ($demosIdx >= 0 && isset($demoCandidates[$demosIdx])) {
                $candidate->setDemos($demoCandidates[$demosIdx]);
            } else {
                $candidate->setDemos([]);
            }

            // Evaluate
            $result = $evaluator->evaluate($candidate, $valset, $metric);
            $score = $result->averageScore();

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestInstructionIdx = $instrIdx;
                $bestDemosIdx = $demosIdx;
            }
        }

        return new SearchResult(
            bestInstruction: $instructions[$bestInstructionIdx],
            bestDemos: ($bestDemosIdx >= 0 && isset($demoCandidates[$bestDemosIdx]))
                ? $demoCandidates[$bestDemosIdx]
                : [],
            bestScore: $bestScore,
            trialsRun: \count($testedCombinations),
        );
    }
}
