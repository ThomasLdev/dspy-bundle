<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Module\Middleware\TracingMiddleware;
use Tldev\DspyBundle\Optimizer\Enum\OptimizerStrategy;

/**
 * BootstrapFewShot optimizer.
 *
 * Single-predictor mode:
 *   1. Run the module on each training example
 *   2. Score, sort, select best demos
 *
 * Multi-predictor mode (via middleware tracing):
 *   1. Attach TracingMiddleware to module tree
 *   2. Run module.call() on each training example
 *   3. Collect per-predictor traces
 *   4. Assign demos to each predictor independently
 */
final readonly class BootstrapFewShot implements OptimizerInterface
{
    public function __construct(
        private MetricInterface $metric,
        private int $maxBootstrappedDemos = 4,
        private int $maxLabeledDemos = 4,
        private float $minScoreThreshold = 0.5,
    ) {
    }

    public function compile(AbstractModule $module, Dataset $trainset): AbstractModule
    {
        $predictors = $module->namedPredictors();

        if (\count($predictors) <= 1) {
            return $this->compileSimple($module, $trainset);
        }

        return $this->compileWithTracing($module, $trainset, $predictors);
    }

    /**
     * Original logic for single-predictor modules — backward compatible.
     */
    private function compileSimple(AbstractModule $module, Dataset $trainset): AbstractModule
    {
        $scoredExamples = $this->scoreExamples($module, $trainset);
        $demos = $this->selectBestDemos($scoredExamples);

        $optimized = clone $module;
        $optimized->setDemos($demos);

        return $optimized;
    }

    /**
     * Trace-based per-predictor demo extraction for composed modules.
     *
     * @param array<string, \Tldev\DspyBundle\Module\Predict> $predictors
     */
    private function compileWithTracing(AbstractModule $module, Dataset $trainset, array $predictors): AbstractModule
    {
        $tracing = new TracingMiddleware();
        $module->addMiddleware($tracing);

        // Build identity map: spl_object_id → predictor name
        $idToName = [];
        foreach ($predictors as $name => $predictor) {
            $idToName[spl_object_id($predictor)] = $name;
        }

        /** @var array<string, Example[]> $name2demos */
        $name2demos = array_fill_keys(array_values($idToName), []);

        foreach ($trainset as $example) {
            $tracing->clear();
            $prediction = $module->call($example->inputs());
            $score = $this->metric->score($example, $prediction);

            if ($score >= $this->minScoreThreshold) {
                foreach ($tracing->collect() as $entry) {
                    $id = spl_object_id($entry->predictor);

                    if (isset($idToName[$id])) {
                        $name = $idToName[$id];
                        $demo = new Example(array_merge($entry->inputs, $entry->prediction->toArray()));
                        $name2demos[$name][] = $demo;
                    }
                }
            }
        }

        $module->clearMiddlewares();

        $optimized = clone $module;

        foreach ($optimized->namedPredictors() as $name => $predictor) {
            $demos = \array_slice($name2demos[$name] ?? [], 0, $this->maxBootstrappedDemos);
            $predictor->setDemos($demos);
        }

        return $optimized;
    }

    /**
     * @return array<int, array{example: Example, score: float, outputs: array<string, string>}>
     */
    private function scoreExamples(AbstractModule $module, Dataset $trainset): array
    {
        $scored = [];

        foreach ($trainset as $example) {
            $prediction = $module->forward($example->inputs());
            $score = $this->metric->score($example, $prediction);

            $scored[] = [
                'example' => $example,
                'score' => $score,
                'outputs' => $prediction->toArray(),
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return $scored;
    }

    /**
     * @param array<int, array{example: Example, score: float, outputs: array<string, string>}> $scoredExamples
     *
     * @return Example[]
     */
    private function selectBestDemos(array $scoredExamples): array
    {
        $demos = [];
        $labeledCount = 0;
        $bootstrappedCount = 0;

        foreach ($scoredExamples as $scored) {
            if ($scored['score'] < $this->minScoreThreshold) {
                continue;
            }

            if ($labeledCount < $this->maxLabeledDemos) {
                $demos[] = $scored['example'];
                ++$labeledCount;

                continue;
            }

            if ($bootstrappedCount < $this->maxBootstrappedDemos) {
                $bootstrapped = $scored['example'];

                foreach ($scored['outputs'] as $key => $value) {
                    $bootstrapped = $bootstrapped->with($key, $value);
                }

                $demos[] = $bootstrapped;
                ++$bootstrappedCount;
            }

            if ($labeledCount >= $this->maxLabeledDemos && $bootstrappedCount >= $this->maxBootstrappedDemos) {
                break;
            }
        }

        return $demos;
    }

    public static function supports(OptimizerStrategy $strategy): bool
    {
        return OptimizerStrategy::BootstrapFewShot === $strategy;
    }

    public function withConfiguration(OptimizerConfiguration $configuration): self
    {
        return new self(

        );
    }
}
