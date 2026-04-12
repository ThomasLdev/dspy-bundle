<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Optimizer\Enum;

enum OptimizerStrategy: string
{
    Case BootstrapFewShot = 'bootstrapfewshot';

    Case Mipro = 'mipro';
}