<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Metric;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Prompt\PromptMessage;

final readonly class LlmJudgeMetric implements MetricInterface
{
    public function __construct(
        private LlmInterface $llm,
        private string $criteria,
        private string $inputField,
        private string $outputField,
    ) {
    }

    public function score(Example $example, Prediction $prediction): float
    {
        $rawOriginal = $example->get($this->inputField);
        $original = \is_string($rawOriginal) ? $rawOriginal : '';
        $output = (string) $prediction->get($this->outputField);

        if ($original === '' || $output === '') {
            return 0.0;
        }

        $messages = [
            PromptMessage::system(
                "You are a strict quality judge. Evaluate the following based on this criteria:\n"
                . $this->criteria . "\n\n"
                . 'Respond with ONLY "yes" or "no".',
            ),
            PromptMessage::user(
                "Original: {$original}\n\n"
                . "Output: {$output}\n\n"
                . 'Does the output meet the criteria? Answer "yes" or "no".',
            ),
        ];

        $response = strtolower(trim($this->llm->generate($messages)));

        return str_contains($response, 'yes') ? 1.0 : 0.0;
    }
}
