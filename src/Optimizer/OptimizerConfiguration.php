<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer;

use Tldev\DspyBundle\Optimizer\Enum\OptimizerStrategy;

final readonly class OptimizerConfiguration
{
    public function __construct(
        private OptimizerStrategy $optimizerStrategy = OptimizerStrategy::BootstrapFewShot,
        private int $maxDemos = 4,
        private int $trialsNumber = 15,
        private int $candidatesNumber = 6,
        private float $trainRatio = 0.75,
        /* @var class-string $signatureClass */
        private string $signatureClass = ''
    )
    {
    }

    public function getOptimizerStrategy (): OptimizerStrategy
    {
        return $this->optimizerStrategy ;
    }

    public function getMaxDemos(): int
    {
        return $this->maxDemos;
    }

    public function getTrialsNumber(): int
    {
        return $this->trialsNumber;
    }

    public function getCandidatesNumber(): int
    {
        return $this->candidatesNumber;
    }

    public function getTrainRatio(): float
    {
        return $this->trainRatio;
    }

    /**
     * @return class-string
     */
    public function getSignatureClass(): string
    {
        return $this->signatureClass;
    }
}