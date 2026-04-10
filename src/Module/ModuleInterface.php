<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module;

use Tldev\DspyBundle\Prediction\Prediction;

interface ModuleInterface
{
    /**
     * Pure implementation — no middleware.
     *
     * @param array<string, mixed> $inputs
     */
    public function forward(array $inputs): Prediction;

    /**
     * Execute forward() through the middleware chain.
     *
     * Composed modules should call this on their children
     * so that middlewares (tracing, logging, etc.) observe the calls.
     *
     * @param array<string, mixed> $inputs
     */
    public function call(array $inputs): Prediction;
}
