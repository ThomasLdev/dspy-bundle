<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Prompt;

use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Signature\SignatureMetadata;

/**
 * Parses LLM response text using DSPy's [[ ## field_name ## ]] markers.
 */
final class ResponseParser
{
    private const string FIELD_PATTERN = '/\[\[\s*##\s*(\S+)\s*##\s*\]\]/';

    /**
     * Parse LLM response text into a Prediction by extracting output field values.
     */
    public function parse(string $response, SignatureMetadata $signature): Prediction
    {
        $sections = $this->splitIntoSections($response);
        $outputNames = $signature->outputNames();
        $outputs = [];

        foreach ($outputNames as $name) {
            $outputs[$name] = $sections[$name] ?? '';
        }

        // Fallback: if single output field and no markers found, use entire response
        if (\count($outputNames) === 1 && ($outputs[$outputNames[0]] ?? '') === '') {
            $cleaned = $this->stripCompletedMarker($response);
            $outputs[$outputNames[0]] = trim($cleaned);
        }

        return new Prediction($outputs);
    }

    /**
     * Split response into named sections based on [[ ## field_name ## ]] markers.
     *
     * @return array<string, string>
     */
    private function splitIntoSections(string $response): array
    {
        $sections = [];
        $currentField = null;
        $currentLines = [];

        foreach (explode("\n", $response) as $line) {
            if (preg_match(self::FIELD_PATTERN, trim($line), $matches) === 1) {
                // Save previous section
                if ($currentField !== null) {
                    $sections[$currentField] = trim(implode("\n", $currentLines));
                }

                $currentField = $matches[1];
                $currentLines = [];

                // Check for content after the marker on the same line
                $remaining = trim(preg_replace(self::FIELD_PATTERN, '', $line) ?? '');
                if ($remaining !== '') {
                    $currentLines[] = $remaining;
                }
            } else {
                $currentLines[] = $line;
            }
        }

        // Save last section
        if ($currentField !== null) {
            $sections[$currentField] = trim(implode("\n", $currentLines));
        }

        // Remove 'completed' pseudo-field
        unset($sections['completed']);

        return $sections;
    }

    private function stripCompletedMarker(string $text): string
    {
        return (string) preg_replace('/\[\[\s*##\s*completed\s*##\s*\]\]/', '', $text);
    }
}
