<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Module\AbstractModule;

interface OptimizerInterface
{
    public function compile(AbstractModule $module, Dataset $trainset): AbstractModule;
}
