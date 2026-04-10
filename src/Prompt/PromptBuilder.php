<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Prompt;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Signature\FieldMetadata;
use Tldev\DspyBundle\Signature\SignatureMetadata;

/**
 * Builds structured multi-turn messages matching DSPy's ChatAdapter format.
 *
 * Message structure:
 *   system: field description + field structure + task description
 *   user: demo 1 inputs     (few-shot)
 *   assistant: demo 1 outputs (few-shot)
 *   user: demo 2 inputs     (few-shot)
 *   assistant: demo 2 outputs (few-shot)
 *   user: current inputs + output format reminder
 */
final class PromptBuilder
{
    private const string FIELD_MARKER = '[[ ## %s ## ]]';

    private const string COMPLETED_MARKER = '[[ ## completed ## ]]';

    /**
     * Build the full multi-turn message array.
     *
     * @param array<string, mixed> $inputs
     * @param Example[]             $demos
     *
     * @return PromptMessage[]
     */
    public function buildMessages(
        SignatureMetadata $signature,
        array $inputs,
        array $demos = [],
        string $instructions = '',
    ): array {
        $messages = [];

        // System message
        $messages[] = PromptMessage::system($this->buildSystemPrompt($signature, $instructions));

        // Few-shot demos as user/assistant pairs
        foreach ($demos as $demo) {
            $messages[] = PromptMessage::user($this->formatUserContent($signature, $demo->toArray()));
            $messages[] = PromptMessage::assistant($this->formatAssistantContent($signature, $demo->toArray()));
        }

        // Current input
        $messages[] = PromptMessage::user($this->formatUserContent($signature, $inputs, mainRequest: true));

        return $messages;
    }

    /**
     * Build system prompt: field description + field structure + task description.
     */
    public function buildSystemPrompt(SignatureMetadata $signature, string $instructions = ''): string
    {
        return implode("\n\n", array_filter([
            $this->formatFieldDescription($signature),
            $this->formatFieldStructure($signature),
            $this->formatTaskDescription($signature, $instructions),
        ], static fn (string $part): bool => $part !== ''));
    }

    /**
     * Format field description section.
     *
     * "Your input fields are:
     *  1. `field_name` (str): description
     *  Your output fields are: ..."
     */
    private function formatFieldDescription(SignatureMetadata $signature): string
    {
        $parts = [];

        if ($signature->inputFields !== []) {
            $parts[] = 'Your input fields are:';
            foreach ($signature->inputFields as $i => $field) {
                $parts[] = \sprintf('%d. `%s` (str): %s', $i + 1, $field->name, $field->desc);
            }
        }

        $parts[] = 'Your output fields are:';
        foreach ($signature->outputFields as $i => $field) {
            $parts[] = \sprintf('%d. `%s` (str): %s', $i + 1, $field->name, $field->desc);
        }

        return implode("\n", $parts);
    }

    /**
     * Format field structure section showing the expected marker format.
     */
    private function formatFieldStructure(SignatureMetadata $signature): string
    {
        $parts = [];
        $parts[] = 'All interactions will be structured in the following way, with the appropriate values filled in.';

        // Input fields structure
        $inputParts = [];
        foreach ($signature->inputFields as $field) {
            $inputParts[] = \sprintf(self::FIELD_MARKER, $field->name) . "\n{" . $field->name . '}';
        }
        if ($inputParts !== []) {
            $parts[] = implode("\n\n", $inputParts);
        }

        // Output fields structure
        $outputParts = [];
        foreach ($signature->outputFields as $field) {
            $outputParts[] = \sprintf(self::FIELD_MARKER, $field->name) . "\n{" . $field->name . '}';
        }
        $parts[] = implode("\n\n", $outputParts);

        $parts[] = self::COMPLETED_MARKER;

        return implode("\n\n", $parts);
    }

    /**
     * Format task description from signature description + custom instructions.
     */
    private function formatTaskDescription(SignatureMetadata $signature, string $instructions): string
    {
        $objective = $signature->description;

        if ($instructions !== '') {
            $objective = $instructions;
        }

        if ($objective === '') {
            return '';
        }

        return \sprintf('In adhering to this structure, your objective is: %s', $objective);
    }

    /**
     * Format user message content with field markers.
     *
     * @param array<string, mixed> $data
     */
    private function formatUserContent(
        SignatureMetadata $signature,
        array $data,
        bool $mainRequest = false,
    ): string {
        $parts = [];

        foreach ($signature->inputFields as $field) {
            $rawValue = $data[$field->name] ?? '';
            $value = \is_string($rawValue) ? $rawValue : (string) json_encode($rawValue);
            $parts[] = \sprintf(self::FIELD_MARKER, $field->name) . "\n" . $value;
        }

        if ($mainRequest) {
            $parts[] = $this->formatOutputRequirements($signature);
        }

        return implode("\n\n", $parts);
    }

    /**
     * Format assistant message content with output field markers + completed marker.
     *
     * @param array<string, mixed> $data
     */
    private function formatAssistantContent(SignatureMetadata $signature, array $data): string
    {
        $parts = [];

        foreach ($signature->outputFields as $field) {
            $rawValue = $data[$field->name] ?? '';
            $value = \is_string($rawValue) ? $rawValue : (string) json_encode($rawValue);
            $parts[] = \sprintf(self::FIELD_MARKER, $field->name) . "\n" . $value;
        }

        $parts[] = self::COMPLETED_MARKER;

        return implode("\n\n", $parts);
    }

    /**
     * Format output requirements reminder for the main request.
     */
    private function formatOutputRequirements(SignatureMetadata $signature): string
    {
        $fields = array_map(
            static fn (FieldMetadata $f): string => '`' . \sprintf(self::FIELD_MARKER, $f->name) . '`',
            $signature->outputFields,
        );

        return \sprintf(
            'Respond with the corresponding output fields, starting with the field %s, and then ending with the marker for `%s`.',
            implode(', then ', $fields),
            self::COMPLETED_MARKER,
        );
    }
}
