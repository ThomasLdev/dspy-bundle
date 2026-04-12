<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Optimizer\CandidateGenerator\DemoCandidateGenerator;
use Tldev\DspyBundle\Optimizer\CandidateGenerator\InstructionProposer;
use Tldev\DspyBundle\Optimizer\Enum\OptimizerStrategy;
use Tldev\DspyBundle\Optimizer\Search\RandomSearch;
use Tldev\DspyBundle\Optimizer\Search\SearchStrategyInterface;

/**
 * MIPROv2-style optimizer with Random Search.
 *
 * Three phases:
 * 1. Bootstrap multiple demo candidate sets via BootstrapFewShot × N
 * 2. Generate instruction candidates via LLM
 * 3. Search the best (instruction, demos) combination
 */
final readonly class Mipro implements OptimizerInterface
{
    private DemoCandidateGenerator $demoCandidateGenerator;

    private InstructionProposer $instructionProposer;

    private SearchStrategyInterface $searchStrategy;

    public function __construct(
        private MetricInterface $metric,
        private LlmInterface $llm,
        private int $numInstructionCandidates = 6,
        private int $numDemoCandidateSets = 6,
        private int $numTrials = 15,
        private float $trainRatio = 0.75,
        private int $maxDemosPerSet = 4,
        ?SearchStrategyInterface $searchStrategy = null,
    ) {
        $this->demoCandidateGenerator = new DemoCandidateGenerator(
            metric: $this->metric,
            maxDemos: $this->maxDemosPerSet,
        );
        $this->instructionProposer = new InstructionProposer($this->llm);
        $this->searchStrategy = $searchStrategy ?? new RandomSearch();
    }

    public function compile(AbstractModule $module, Dataset $trainset): AbstractModule
    {
        [$trainset, $valset] = $trainset->split($this->trainRatio);

        // Phase 1: Generate demo candidate sets
        $demoCandidates = $this->demoCandidateGenerator->generate(
            $module,
            $trainset,
            $this->numDemoCandidateSets,
        );

        // Phase 2: Propose instruction candidates
        $signatureMetadata = $module->getSignatureMetadata();
        $instructions = [];

        if ($signatureMetadata instanceof \Tldev\DspyBundle\Signature\SignatureMetadata) {
            $instructions = $this->instructionProposer->propose(
                $signatureMetadata,
                $trainset,
                $this->numInstructionCandidates,
            );
        }

        // Always include an empty instruction as baseline
        array_unshift($instructions, '');

        // Phase 3: Search best combination
        $result = $this->searchStrategy->search(
            $module,
            $instructions,
            $demoCandidates,
            $valset,
            $this->metric,
            $this->numTrials,
        );

        // Return optimized module
        $optimized = clone $module;
        $optimized->setInstructions($result->bestInstruction);
        $optimized->setDemos($result->bestDemos);

        return $optimized;
    }

    public static function supports(OptimizerStrategy $strategy): bool
    {
        return OptimizerStrategy::Mipro === $strategy;
    }
}
