<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Service;

use Tldev\DspyBundle\Optimizer\OptimizerConfiguration;

interface ModuleOptimizerInterface
{
    public function optimize(OptimizerConfiguration $configuration): void;
}