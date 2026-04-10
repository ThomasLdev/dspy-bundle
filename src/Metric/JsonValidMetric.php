<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Metric;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Prediction\Prediction;

final readonly class JsonValidMetric implements MetricInterface
{
    /**
     * @param string[] $requiredKeys
     */
    public function __construct(
        private string $field,
        private array $requiredKeys = [],
    ) {
    }

    public function score(Example $example, Prediction $prediction): float
    {
        $value = $prediction->get($this->field);

        if ($value === null || $value === '') {
            return 0.0;
        }

        // Strip markdown code fences
        $cleaned = preg_replace('/^```(?:json)?\s*\n?/', '', trim($value));
        $cleaned = preg_replace('/\n?```\s*$/', '', $cleaned ?? $value);

        try {
            $decoded = json_decode($cleaned ?? '', true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return 0.0;
        }

        if (! \is_array($decoded)) {
            return 0.0;
        }

        if ($this->requiredKeys === []) {
            return 1.0;
        }

        foreach ($this->requiredKeys as $key) {
            if (! isset($decoded[$key]) || ! \is_string($decoded[$key]) || trim($decoded[$key]) === '') {
                return 0.0;
            }
        }

        return 1.0;
    }
}
