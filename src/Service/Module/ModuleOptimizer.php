<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Tldev\DspyBundle\Dataset\Loader\DatasetLoaderInterface;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Metric\MetricInterface;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Optimizer\Enum\OptimizerStrategy;
use Tldev\DspyBundle\Optimizer\Exception\OptimizerException;
use Tldev\DspyBundle\Optimizer\OptimizerConfiguration;
use Tldev\DspyBundle\Optimizer\OptimizerInterface;

final readonly class ModuleOptimizer implements ModuleOptimizerInterface
{
    public function __construct(
        private LlmInterface $llm,
        private MetricInterface $metric,
        private DatasetLoaderInterface $datasetLoader,
        /* @var OptimizerInterface[] $optimizers */
        #[Autowire('app.module.optimizer')] private array $optimizers,
    )
    {
    }

    public function optimize(OptimizerConfiguration $configuration): void
    {
        $module = new Predict($configuration->getSignatureClass(), $this->llm);
        $optimizer = $this->chooseOptimizerFromStrategy($configuration->getOptimizerStrategy())
            ->withConfiguration($configuration);
    }

    private function chooseOptimizerFromStrategy(OptimizerStrategy $strategy): OptimizerInterface
    {
        foreach ($this->optimizers as $optimizer) {
            if ($optimizer::supports($strategy)) {
                return $optimizer;
            }
        }

        throw OptimizerException::cannotFindModuleOptimizer($strategy);
    }
}