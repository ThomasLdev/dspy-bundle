<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tracing;

use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Prediction\Prediction;

final readonly class TraceEntry
{
    /**
     * @param array<string, mixed> $inputs
     */
    public function __construct(
        public AbstractModule $predictor,
        public array $inputs,
        public Prediction $prediction,
    ) {
    }
}
