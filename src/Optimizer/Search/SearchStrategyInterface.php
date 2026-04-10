<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\Search;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\AbstractModule;

interface SearchStrategyInterface
{
    /**
     * Search for the best combination of instruction + demos.
     *
     * @param string[]    $instructions   Pool of instruction candidates
     * @param Example[][] $demoCandidates Pool of demo candidate sets
     */
    public function search(
        AbstractModule $module,
        array $instructions,
        array $demoCandidates,
        Dataset $valset,
        MetricInterface $metric,
        int $numTrials,
    ): SearchResult;
}
