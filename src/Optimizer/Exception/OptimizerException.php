<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\Exception;

use RuntimeException;
use Tldev\DspyBundle\Optimizer\Enum\OptimizerStrategy;

class OptimizerException extends RuntimeException
{
    public static function cannotFindModuleOptimizer(OptimizerStrategy $strategy): self
    {
        return new self(
            sprintf('Cannot find module optimizer for strategy: %s.', $strategy->value),
        );
    }
}