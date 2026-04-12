<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Optimizer\Enum\OptimizerStrategy;

#[AutoconfigureTag('app.module.optimizer')]
interface OptimizerInterface
{
    public function compile(AbstractModule $module, Dataset $trainset): AbstractModule;

    public static function supports(OptimizerStrategy $strategy): bool;

    public function withConfiguration(OptimizerConfiguration $configuration): self;
}
