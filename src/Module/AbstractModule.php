<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Module\Middleware\ModuleMiddlewareInterface;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Signature\SignatureMetadata;

abstract class AbstractModule implements ModuleInterface
{
    protected string $instructions = '';

    /**
     * @var Example[]
     */
    protected array $demos = [];

    /**
     * @var ModuleMiddlewareInterface[]
     */
    private array $middlewares = [];

    // --- Deep clone ---

    public function __clone(): void
    {
        $this->demos = array_map(static fn (Example $e): \Tldev\DspyBundle\Dataset\Example => clone $e, $this->demos);
        $this->middlewares = [];
    }

    // --- Instructions & Demos ---

    public function getInstructions(): string
    {
        return $this->instructions;
    }

    public function setInstructions(string $instructions): void
    {
        $this->instructions = $instructions;
    }

    /**
     * @return Example[]
     */
    public function getDemos(): array
    {
        return $this->demos;
    }

    /**
     * @param Example[] $demos
     */
    public function setDemos(array $demos): void
    {
        $this->demos = $demos;
    }

    // --- Signature ---

    /**
     * @return class-string
     */
    abstract public function getSignatureClass(): string;

    abstract public function getSignatureMetadata(): ?SignatureMetadata;

    // --- Middleware ---

    public function addMiddleware(ModuleMiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;

        foreach ($this->namedSubModules() as $child) {
            $child->addMiddleware($middleware);
        }
    }

    public function clearMiddlewares(): void
    {
        $this->middlewares = [];

        foreach ($this->namedSubModules() as $child) {
            $child->clearMiddlewares();
        }
    }

    /**
     * Execute forward() through the middleware chain.
     *
     * Composed modules should call call() on their children (not forward())
     * so that middlewares (tracing, logging, etc.) can observe the calls.
     *
     * @param array<string, mixed> $inputs
     */
    public function call(array $inputs): Prediction
    {
        /** @var \Closure(array<string, mixed>): Prediction $handler */
        $handler = function (array $inputs): Prediction {
            /** @var array<string, mixed> $inputs */
            return $this->forward($inputs);
        };

        foreach (array_reverse($this->middlewares) as $middleware) {
            $next = $handler;
            /** @var \Closure(array<string, mixed>): Prediction $handler */
            $handler = function (array $inputs) use ($middleware, $next): Prediction {
                /** @var array<string, mixed> $inputs */
                return $middleware->process($inputs, $this, $next);
            };
        }

        return $handler($inputs);
    }

    // --- Composition (reflection-based tree walking) ---

    /**
     * Find all ParameterInterface instances in this module's tree.
     *
     * @return array<string, ParameterInterface>
     */
    public function namedParameters(): array
    {
        $parameters = [];
        $visited = [];
        $this->collectParameters('', $this, $parameters, $visited);

        return $parameters;
    }

    /**
     * Find all Predict instances in this module's tree.
     *
     * @return array<string, Predict>
     */
    public function namedPredictors(): array
    {
        return array_filter(
            $this->namedParameters(),
            static fn (ParameterInterface $p): bool => $p instanceof Predict,
        );
    }

    /**
     * Find direct child AbstractModule instances.
     *
     * @return array<string, AbstractModule>
     */
    public function namedSubModules(): array
    {
        $modules = [];
        $visited = [spl_object_id($this)];

        $reflection = new \ReflectionClass($this);

        foreach ($reflection->getProperties() as $property) {
            $value = $property->getValue($this);
            $this->collectModules($property->getName(), $value, $modules, $visited);
        }

        return $modules;
    }

    // --- Private helpers ---

    /**
     * @param array<string, ParameterInterface> $params
     * @param int[]                             $visited
     */
    private function collectParameters(string $prefix, mixed $value, array &$params, array &$visited): void
    {
        if (\is_object($value) && \in_array(spl_object_id($value), $visited, true)) {
            return;
        }

        if (\is_object($value)) {
            $visited[] = spl_object_id($value);
        }

        if ($value instanceof ParameterInterface) {
            $name = $prefix !== '' ? $prefix : 'self';
            $params[$name] = $value;
        }

        if ($value instanceof self) {
            $reflection = new \ReflectionClass($value);

            foreach ($reflection->getProperties() as $property) {
                $propValue = $property->getValue($value);
                $propName = $prefix !== '' ? "{$prefix}.{$property->getName()}" : $property->getName();
                $this->collectParameters($propName, $propValue, $params, $visited);
            }
        }

        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                $this->collectParameters("{$prefix}[{$key}]", $item, $params, $visited);
            }
        }
    }

    /**
     * @param array<string, AbstractModule> $modules
     * @param int[]                         $visited
     */
    private function collectModules(string $name, mixed $value, array &$modules, array &$visited): void
    {
        if ($value instanceof self && ! \in_array(spl_object_id($value), $visited, true)) {
            $visited[] = spl_object_id($value);
            $modules[$name] = $value;
        }

        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                $this->collectModules("{$name}[{$key}]", $item, $modules, $visited);
            }
        }
    }
}
