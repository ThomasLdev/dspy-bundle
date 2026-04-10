<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\CandidateGenerator;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Prompt\PromptMessage;
use Tldev\DspyBundle\Signature\SignatureMetadata;

/**
 * Generates instruction candidates by asking the LLM to propose variations.
 *
 * Like DSPy Python's GroundedProposer: provides context about the task,
 * fields, and sample data, then asks the LLM to propose N different
 * instruction sets that would maximize output quality.
 */
final readonly class InstructionProposer
{
    private const int MAX_EXAMPLES_IN_CONTEXT = 3;

    public function __construct(
        private LlmInterface $llm,
    ) {
    }

    /**
     * @return string[] Pool of instruction candidates
     */
    public function propose(
        SignatureMetadata $signature,
        Dataset $trainset,
        int $numCandidates = 6,
    ): array {
        $context = $this->buildContext($signature, $trainset);

        $messages = [
            PromptMessage::system($this->buildSystemPrompt()),
            PromptMessage::user($this->buildUserPrompt($context, $numCandidates)),
        ];

        $response = $this->llm->generate($messages);

        return $this->parseInstructions($response, $numCandidates);
    }

    private function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
            You are an expert prompt engineer. Your task is to generate diverse, high-quality instruction sets
            for a language model. Each instruction should take a different approach to guiding the model
            toward optimal output quality.

            Vary your instructions along these dimensions:
            - Level of detail (concise vs. thorough)
            - Tone (formal vs. conversational)
            - Strategy (step-by-step vs. holistic)
            - Focus (accuracy vs. naturalness vs. format compliance)
            PROMPT;
    }

    private function buildUserPrompt(string $context, int $numCandidates): string
    {
        return <<<PROMPT
            {$context}

            Based on this context, propose exactly {$numCandidates} different instruction sets that would maximize
            the quality of the model's output for this task.

            Return them as a JSON array of strings. Each string is a complete instruction set.
            Example format:
            ["Instruction set 1...", "Instruction set 2...", "Instruction set 3..."]

            Return ONLY the JSON array, no other text.
            PROMPT;
    }

    private function buildContext(SignatureMetadata $signature, Dataset $trainset): string
    {
        $parts = [];

        // Task description
        if ($signature->description !== '') {
            $parts[] = \sprintf('Task: %s', $signature->description);
        }

        // Input/output fields
        $inputNames = array_map(
            static fn (\Tldev\DspyBundle\Signature\FieldMetadata $f): string => \sprintf('%s (%s)', $f->name, $f->desc),
            $signature->inputFields,
        );
        $outputNames = array_map(
            static fn (\Tldev\DspyBundle\Signature\FieldMetadata $f): string => \sprintf('%s (%s)', $f->name, $f->desc),
            $signature->outputFields,
        );
        $parts[] = \sprintf('Input fields: %s', implode(', ', $inputNames));
        $parts[] = \sprintf('Output fields: %s', implode(', ', $outputNames));

        // Sample data
        $sampleCount = min(self::MAX_EXAMPLES_IN_CONTEXT, \count($trainset));
        if ($sampleCount > 0) {
            $parts[] = 'Sample data from the dataset:';
            for ($i = 0; $i < $sampleCount; ++$i) {
                $example = $trainset->get($i);
                $parts[] = \sprintf('  Example %d: %s', $i + 1, json_encode($example->toArray(), \JSON_UNESCAPED_UNICODE));
            }
        }

        return implode("\n", $parts);
    }

    /**
     * @return string[]
     */
    private function parseInstructions(string $response, int $numCandidates): array
    {
        // Try JSON array parse
        $cleaned = trim($response);

        // Strip markdown fences
        $cleaned = (string) preg_replace('/^```(?:json)?\s*\n?/', '', $cleaned);
        $cleaned = (string) preg_replace('/\n?```\s*$/', '', $cleaned);

        try {
            $decoded = json_decode($cleaned, true, 512, \JSON_THROW_ON_ERROR);
            if (\is_array($decoded) && $decoded !== []) {
                /** @var list<mixed> $decoded */
                return array_map(static fn (mixed $v): string => \is_string($v) ? $v : '', $decoded);
            }
        } catch (\JsonException) {
            // Fall through to line-by-line parsing
        }

        // Fallback: parse numbered list (1. ..., 2. ..., etc.)
        $instructions = [];
        if (preg_match_all('/^\d+\.\s*(.+)$/m', $response, $matches) > 0) {
            $instructions = $matches[1];
        }

        if ($instructions === []) {
            // Last resort: split by double newlines
            $instructions = array_filter(
                array_map(trim(...), explode("\n\n", $response)),
                static fn (string $s): bool => $s !== '',
            );
        }

        return \array_slice(array_values($instructions), 0, $numCandidates);
    }
}
