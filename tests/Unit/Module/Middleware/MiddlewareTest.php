<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Module\Middleware;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Module\Middleware\ModuleMiddlewareInterface;
use Tldev\DspyBundle\Module\Middleware\TracingMiddleware;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class MiddlewareTest extends TestCase
{
    #[Test]
    public function callWithoutMiddlewareEqualsForward(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]");

        $module = new Predict(MwStub::class, $llm);

        $viaForward = $module->forward([
            'question' => 'Capital?',
        ]);
        $viaCall = $module->call([
            'question' => 'Capital?',
        ]);

        self::assertSame($viaForward->get('answer'), $viaCall->get('answer'));
    }

    #[Test]
    public function middlewareWrapsCall(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]");

        $log = [];
        $middleware = new class($log) implements ModuleMiddlewareInterface {
            /**
             * @var string[]
             */
            private array $log;

            public function __construct(
                array &$log
            ) {
                $this->log = &$log;
            }

            public function process(array $inputs, AbstractModule $module, \Closure $next): Prediction
            {
                $this->log[] = 'before';
                $prediction = $next($inputs);
                $this->log[] = 'after';

                return $prediction;
            }
        };

        $module = new Predict(MwStub::class, $llm);
        $module->addMiddleware($middleware);

        $prediction = $module->call([
            'question' => 'Test?',
        ]);

        self::assertSame('Paris', $prediction->get('answer'));
        self::assertSame(['before', 'after'], $log);
    }

    #[Test]
    public function middlewaresExecuteInOrder(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nOK\n\n[[ ## completed ## ]]");

        $order = [];

        $mw1 = new class($order, '1') implements ModuleMiddlewareInterface {
            private array $order;

            public function __construct(
                array &$order,
                private readonly string $id
            ) {
                $this->order = &$order;
            }

            public function process(array $inputs, AbstractModule $module, \Closure $next): Prediction
            {
                $this->order[] = "before-{$this->id}";
                $prediction = $next($inputs);
                $this->order[] = "after-{$this->id}";

                return $prediction;
            }
        };

        $mw2 = new class($order, '2') implements ModuleMiddlewareInterface {
            private array $order;

            public function __construct(
                array &$order,
                private readonly string $id
            ) {
                $this->order = &$order;
            }

            public function process(array $inputs, AbstractModule $module, \Closure $next): Prediction
            {
                $this->order[] = "before-{$this->id}";
                $prediction = $next($inputs);
                $this->order[] = "after-{$this->id}";

                return $prediction;
            }
        };

        $module = new Predict(MwStub::class, $llm);
        $module->addMiddleware($mw1);
        $module->addMiddleware($mw2);
        $module->call([
            'question' => 'Test?',
        ]);

        // First middleware added wraps outermost
        self::assertSame(['before-1', 'before-2', 'after-2', 'after-1'], $order);
    }

    #[Test]
    public function middlewareCascadesToChildren(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nOK\n\n[[ ## completed ## ]]");

        $tracing = new TracingMiddleware();

        $module = new ComposedMwStub($llm);
        $module->addMiddleware($tracing);

        $module->call([
            'question' => 'Test?',
        ]);

        // Both child predictors should be traced
        $entries = $tracing->collect();
        self::assertCount(2, $entries);
    }

    #[Test]
    public function clearMiddlewaresRemovesFromTree(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nOK\n\n[[ ## completed ## ]]");

        $tracing = new TracingMiddleware();
        $module = new ComposedMwStub($llm);
        $module->addMiddleware($tracing);
        $module->clearMiddlewares();

        $module->call([
            'question' => 'Test?',
        ]);

        self::assertCount(0, $tracing->collect());
    }
}

// --- Stubs ---

#[Signature(description: 'QA')]
class MwStub
{
    #[InputField(desc: 'Q')]
    public string $question;

    #[OutputField(desc: 'A')]
    public string $answer;
}

class ComposedMwStub extends AbstractModule
{
    public Predict $child1;

    public Predict $child2;

    public function __construct(
        LlmInterface $llm
    ) {
        $this->child1 = new Predict(MwStub::class, $llm);
        $this->child2 = new Predict(MwStub::class, $llm);
    }

    public function forward(array $inputs): Prediction
    {
        $this->child1->call($inputs);

        return $this->child2->call($inputs);
    }

    public function getSignatureClass(): string
    {
        return MwStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return null;
    }
}
