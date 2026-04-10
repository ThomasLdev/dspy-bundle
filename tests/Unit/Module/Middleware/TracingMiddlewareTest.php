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
use Tldev\DspyBundle\Module\Middleware\TracingMiddleware;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class TracingMiddlewareTest extends TestCase
{
    #[Test]
    public function itRecordsParameterModuleCalls(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\n42\n\n[[ ## completed ## ]]");

        $tracing = new TracingMiddleware();
        $module = new Predict(TraceStub::class, $llm);
        $module->addMiddleware($tracing);

        $module->call([
            'question' => 'Meaning?',
        ]);

        $entries = $tracing->collect();
        self::assertCount(1, $entries);
        self::assertSame($module, $entries[0]->predictor);
        self::assertSame([
            'question' => 'Meaning?',
        ], $entries[0]->inputs);
        self::assertSame('42', $entries[0]->prediction->get('answer'));
    }

    #[Test]
    public function itSkipsNonParameterModules(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nOK\n\n[[ ## completed ## ]]");

        $tracing = new TracingMiddleware();

        // NonParameterStub doesn't implement ParameterInterface
        $module = new NonParameterStub($llm);
        $module->addMiddleware($tracing);

        $module->call([
            'question' => 'Test?',
        ]);

        // The parent module is not a Parameter, but children are
        // Parent call should not be traced, children should be
        $entries = $tracing->collect();
        self::assertCount(1, $entries); // Only child Predict is ParameterInterface
    }

    #[Test]
    public function itRecordsPerPredictorInComposedModule(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturnOnConsecutiveCalls(
                "[[ ## answer ## ]]\nStep 1 result\n\n[[ ## completed ## ]]",
                "[[ ## answer ## ]]\nFinal result\n\n[[ ## completed ## ]]",
            );

        $tracing = new TracingMiddleware();
        $module = new TwoStepTraceStub($llm);
        $module->addMiddleware($tracing);

        $module->call([
            'question' => 'Test?',
        ]);

        $entries = $tracing->collect();
        self::assertCount(2, $entries);

        // Each entry points to a different predictor instance
        self::assertNotSame($entries[0]->predictor, $entries[1]->predictor);
        self::assertSame('Step 1 result', $entries[0]->prediction->get('answer'));
        self::assertSame('Final result', $entries[1]->prediction->get('answer'));
    }

    #[Test]
    public function clearResetsEntries(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nOK\n\n[[ ## completed ## ]]");

        $tracing = new TracingMiddleware();
        $module = new Predict(TraceStub::class, $llm);
        $module->addMiddleware($tracing);

        $module->call([
            'question' => 'Q1?',
        ]);
        self::assertCount(1, $tracing->collect());

        $tracing->clear();
        self::assertCount(0, $tracing->collect());

        $module->call([
            'question' => 'Q2?',
        ]);
        self::assertCount(1, $tracing->collect());
    }
}

// --- Stubs ---

#[Signature(description: 'QA')]
class TraceStub
{
    #[InputField(desc: 'Q')]
    public string $question;

    #[OutputField(desc: 'A')]
    public string $answer;
}

class NonParameterStub extends AbstractModule
{
    public Predict $child;

    public function __construct(LlmInterface $llm)
    {
        $this->child = new Predict(TraceStub::class, $llm);
    }

    public function forward(array $inputs): Prediction
    {
        return $this->child->call($inputs);
    }

    public function getSignatureClass(): string
    {
        return TraceStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return null;
    }
}

class TwoStepTraceStub extends AbstractModule
{
    public Predict $step1;

    public Predict $step2;

    public function __construct(LlmInterface $llm)
    {
        $this->step1 = new Predict(TraceStub::class, $llm);
        $this->step2 = new Predict(TraceStub::class, $llm);
    }

    public function forward(array $inputs): Prediction
    {
        $intermediate = $this->step1->call($inputs);

        return $this->step2->call([
            'question' => $inputs['question'] . ' ' . $intermediate->get('answer'),
        ]);
    }

    public function getSignatureClass(): string
    {
        return TraceStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return null;
    }
}
