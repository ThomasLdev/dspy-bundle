<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module\Middleware;

use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Prediction\Prediction;

interface ModuleMiddlewareInterface
{
    /**
     * @param array<string, mixed>                        $inputs
     * @param \Closure(array<string, mixed>): Prediction $next
     */
    public function process(array $inputs, AbstractModule $module, \Closure $next): Prediction;
}
