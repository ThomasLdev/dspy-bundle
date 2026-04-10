<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module\Middleware;

use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Module\ParameterInterface;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Tracing\TraceEntry;

/**
 * Records trace entries for each ParameterInterface module call.
 *
 * Used by optimizers to collect per-predictor demos in composed programs.
 */
final class TracingMiddleware implements ModuleMiddlewareInterface
{
    /**
     * @var TraceEntry[]
     */
    private array $entries = [];

    public function process(array $inputs, AbstractModule $module, \Closure $next): Prediction
    {
        $prediction = $next($inputs);

        if ($module instanceof ParameterInterface) {
            $this->entries[] = new TraceEntry($module, $inputs, $prediction);
        }

        return $prediction;
    }

    /**
     * @return TraceEntry[]
     */
    public function collect(): array
    {
        return $this->entries;
    }

    public function clear(): void
    {
        $this->entries = [];
    }
}
