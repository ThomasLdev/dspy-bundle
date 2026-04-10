<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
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
use Tldev\DspyBundle\Storage\JsonFileStorage;

#[AsCommand(
    name: 'dspy:evaluate',
    description: 'Evaluate a module on a dataset with a metric',
)]
final class EvaluateCommand extends Command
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
            ->addOption('input-keys', 'k', InputOption::VALUE_REQUIRED, 'Comma-separated input field keys')
            ->addOption('load', 'l', InputOption::VALUE_REQUIRED, 'Path to optimized module JSON to load');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var class-string $signatureClass */
        $signatureClass = $this->getStringArgument($input, 'signature');
        $datasetPath = $this->getStringArgument($input, 'dataset');
        $inputKeysStr = $this->getStringOption($input, 'input-keys');
        $loadPath = $this->getStringOption($input, 'load');

        $inputKeys = $inputKeysStr !== null ? explode(',', $inputKeysStr) : [];

        $module = new Predict($signatureClass, $this->llm);

        if ($loadPath !== null) {
            new JsonFileStorage()->load($module, $loadPath);
            $io->info(\sprintf('Loaded optimized module from %s', $loadPath));
        }

        $dataset = $this->datasetLoader->load($datasetPath, $inputKeys);

        $io->title(\sprintf('Evaluating %s on %d examples', $signatureClass, \count($dataset)));

        $evaluator = new Evaluator();
        $result = $evaluator->evaluate($module, $dataset, $this->metric);

        $table = new Table($output);
        $table->setHeaders(['#', 'Score']);

        foreach ($result->perExampleScores() as $i => $score) {
            $table->addRow([$i + 1, \sprintf('%.2f', $score)]);
        }

        $table->render();

        $io->newLine();
        $io->success(\sprintf(
            'Average: %.2f%% | Min: %.2f%% | Max: %.2f%%',
            $result->averageScore() * 100,
            $result->minScore() * 100,
            $result->maxScore() * 100,
        ));

        return Command::SUCCESS;
    }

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
