<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\Search;

use Tldev\DspyBundle\Dataset\Example;

final readonly class SearchResult
{
    /**
     * @param Example[] $bestDemos
     */
    public function __construct(
        public string $bestInstruction,
        public array $bestDemos,
        public float $bestScore,
        public int $trialsRun,
    ) {
    }
}
