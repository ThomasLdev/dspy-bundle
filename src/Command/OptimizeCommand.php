<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tldev\DspyBundle\Dataset\Loader\DatasetLoaderInterface;
use Tldev\DspyBundle\Evaluate\Evaluator;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Optimizer\BootstrapFewShot;
use Tldev\DspyBundle\Optimizer\Mipro;
use Tldev\DspyBundle\Optimizer\OptimizerInterface;
use Tldev\DspyBundle\Storage\JsonFileStorage;

#[AsCommand(
    name: 'dspy:optimize',
    description: 'Optimize a module prompt and save the result',
)]
final class OptimizeCommand extends Command
{
    public function __construct(
        private readonly LlmInterface $llm,
        private readonly MetricInterface $metric,
        private readonly DatasetLoaderInterface $datasetLoader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('signature', InputArgument::REQUIRED, 'Fully qualified signature class name')
            ->addArgument('dataset', InputArgument::REQUIRED, 'Path to dataset JSON file')
            ->addOption('optimizer', null, InputOption::VALUE_REQUIRED, 'Optimizer: bootstrap or mipro', 'bootstrap')
            ->addOption('input-keys', 'k', InputOption::VALUE_REQUIRED, 'Comma-separated input field keys')
            ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Output path for optimized module', 'optimized/module.json')
            ->addOption('max-demos', null, InputOption::VALUE_REQUIRED, 'Max demos per set', '4')
            ->addOption('num-trials', null, InputOption::VALUE_REQUIRED, 'Number of search trials (mipro)', '15')
            ->addOption('num-candidates', null, InputOption::VALUE_REQUIRED, 'Number of instruction/demo candidates (mipro)', '6')
            ->addOption('train-ratio', null, InputOption::VALUE_REQUIRED, 'Train/eval split ratio', '0.75');
    }

    // TODO : the command should only be a convenient way of calling the interface, it should not implement anyway. What we want is a 'ModuleOptimizer' (naming to be defined) that will be the service that the command calls with the required parameters.
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var class-string $signatureClass */
        $signatureClass = $this->getStringArgument($input, 'signature');
        $datasetPath = $this->getStringArgument($input, 'dataset');
        $optimizerName = $this->getStringOption($input, 'optimizer') ?? 'bootstrap';
        $inputKeysStr = $this->getStringOption($input, 'input-keys');
        $outputPath = $this->getStringOption($input, 'output') ?? 'optimized/module.json';
        $maxDemos = (int) ($this->getStringOption($input, 'max-demos') ?? '4');
        $numTrials = (int) ($this->getStringOption($input, 'num-trials') ?? '15');
        $numCandidates = (int) ($this->getStringOption($input, 'num-candidates') ?? '6');
        $trainRatio = (float) ($this->getStringOption($input, 'train-ratio') ?? '0.75');

        $inputKeys = $inputKeysStr !== null ? explode(',', $inputKeysStr) : [];
        $fullDataset = $this->datasetLoader->load($datasetPath, $inputKeys);

        $module = new Predict($signatureClass, $this->llm);
        $optimizer = $this->createOptimizer($optimizerName, $maxDemos, $numTrials, $numCandidates, $trainRatio);

        $io->title(\sprintf('DSPy %s Optimization', ucfirst($optimizerName)));
        $io->listing([
            \sprintf('Signature: %s', $signatureClass),
            \sprintf('Dataset: %d examples', \count($fullDataset)),
            \sprintf('Optimizer: %s', $optimizerName),
        ]);

        // Baseline
        $io->section('Phase 0/3 — Baseline evaluation');
        $evaluator = new Evaluator();
        [$trainset, $evalset] = $fullDataset->split($trainRatio);
        $baselineResult = $evaluator->evaluate($module, $evalset, $this->metric);
        $io->text(\sprintf('Baseline score: %.2f%%', $baselineResult->averageScore() * 100));

        // Optimize
        $io->section(\sprintf('Phases 1-3 — Optimizing with %s...', $optimizerName));

        $optimized = $optimizer->compile($module, $fullDataset);

        // TODO : instead of all the command outputs, we want a dedicated monolog channel that will log anything we need.
        $io->text(\sprintf('Selected instruction: %s', $optimized->getInstructions() !== '' ? $optimized->getInstructions() : '(none)'));
        $io->text(\sprintf('Selected %d demos', \count($optimized->getDemos())));

        // Evaluate optimized
        $io->section('Final evaluation');
        $optimizedResult = $evaluator->evaluate($optimized, $evalset, $this->metric);
        $io->text(\sprintf('Optimized score: %.2f%%', $optimizedResult->averageScore() * 100));

        $improvement = $optimizedResult->averageScore() - $baselineResult->averageScore();
        $io->text(\sprintf('Improvement: %+.2f%%', $improvement * 100));

        // Save
        $storage = new JsonFileStorage();
        $storage->save($optimized, $outputPath);
        $io->success(\sprintf('Saved optimized module to %s', $outputPath));

        return Command::SUCCESS;
    }

    // TODO : use tagged Iterator to choose a optimizer based on the argument. Also use const or enum to have proper naming comparison.
    private function createOptimizer(
        string $name,
        int $maxDemos,
        int $numTrials,
        int $numCandidates,
        float $trainRatio,
    ): OptimizerInterface {
        return match ($name) {
            'mipro' => new Mipro(
                metric: $this->metric,
                llm: $this->llm,
                numInstructionCandidates: $numCandidates,
                numDemoCandidateSets: $numCandidates,
                numTrials: $numTrials,
                trainRatio: $trainRatio,
                maxDemosPerSet: $maxDemos,
            ),
            default => new BootstrapFewShot(
                metric: $this->metric,
                maxBootstrappedDemos: $maxDemos,
                maxLabeledDemos: $maxDemos,
            ),
        };
    }

    // TODO : why not but create a Trait for these methods, like "ArgumentsTrait"
    private function getStringArgument(InputInterface $input, string $name): string
    {
        $value = $input->getArgument($name);

        if (! \is_string($value)) {
            throw new \InvalidArgumentException(\sprintf('Argument "%s" must be a string', $name));
        }

        return $value;
    }

    private function getStringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        if ($value === null || $value === false) {
            return null;
        }

        if (! \is_string($value)) {
            throw new \InvalidArgumentException(\sprintf('Option "%s" must be a string', $name));
        }

        return $value;
    }
}
