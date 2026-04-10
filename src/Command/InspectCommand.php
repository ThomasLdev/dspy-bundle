<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Prompt\PromptBuilder;
use Tldev\DspyBundle\Storage\JsonFileStorage;

#[AsCommand(
    name: 'dspy:inspect',
    description: 'Inspect an optimized module — show instructions and demos',
)]
final class InspectCommand extends Command
{
    public function __construct(
        private readonly LlmInterface $llm,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('signature', InputArgument::REQUIRED, 'Fully qualified signature class name')
            ->addArgument('path', InputArgument::REQUIRED, 'Path to optimized module JSON');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var class-string $signatureClass */
        $signatureClass = $this->getStringArgument($input, 'signature');
        $path = $this->getStringArgument($input, 'path');

        $module = new Predict($signatureClass, $this->llm);
        new JsonFileStorage()->load($module, $path);

        $io->title(\sprintf('Module: %s', $signatureClass));

        // Instructions
        $io->section('Instructions');
        $instructions = $module->getInstructions();
        $io->text($instructions !== '' ? $instructions : '(none)');

        // Demos
        $io->section(\sprintf('Demos (%d)', \count($module->getDemos())));

        foreach ($module->getDemos() as $i => $demo) {
            $io->text(\sprintf('--- Demo %d ---', $i + 1));

            foreach ($demo->toArray() as $key => $value) {
                $encoded = json_encode($value, \JSON_UNESCAPED_UNICODE);
                $strValue = \is_string($value) ? $value : (\is_string($encoded) ? $encoded : '');
                $display = \strlen($strValue) > 100 ? substr($strValue, 0, 100) . '...' : $strValue;
                $io->text(\sprintf('  %s: %s', $key, $display));
            }

            $io->newLine();
        }

        // Show the actual prompt that would be sent
        $io->section('Generated System Prompt');
        $promptBuilder = new PromptBuilder();
        $systemPrompt = $promptBuilder->buildSystemPrompt($module->getSignatureMetadata(), $instructions);
        $io->block($systemPrompt);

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
}
