<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Optimizer;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;
use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Metric\ExactMatchMetric;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Optimizer\BootstrapFewShot;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class BootstrapFewShotTracingTest extends TestCase
{
    #[Test]
    public function itAssignsPerPredictorDemosInComposedModule(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nCorrect\n\n[[ ## completed ## ]]");

        $module = new TracingTwoStepStub($llm);

        $trainset = new Dataset([
            new Example([
                'question' => 'Q1?',
                'answer' => 'Correct',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q2?',
                'answer' => 'Correct',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q3?',
                'answer' => 'Correct',
            ])->withInputs(['question']),
        ]);

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            maxBootstrappedDemos: 3,
            maxLabeledDemos: 3,
        );

        $optimized = $optimizer->compile($module, $trainset);

        // Both child predictors should have their own demos
        $predictors = $optimized->namedPredictors();
        self::assertCount(2, $predictors);

        foreach ($predictors as $predictor) {
            self::assertNotEmpty($predictor->getDemos(), 'Each predictor should have demos');
        }
    }

    #[Test]
    public function itFallsBackToSimpleModeForSinglePredictor(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nCorrect\n\n[[ ## completed ## ]]");

        $module = new Predict(BsTracingStub::class, $llm);

        $trainset = new Dataset([
            new Example([
                'question' => 'Q?',
                'answer' => 'Correct',
            ])->withInputs(['question']),
        ]);

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            maxLabeledDemos: 1,
        );

        $optimized = $optimizer->compile($module, $trainset);

        self::assertNotEmpty($optimized->getDemos());
    }

    #[Test]
    public function itCleansUpMiddlewareAfterCompilation(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nCorrect\n\n[[ ## completed ## ]]");

        $module = new TracingTwoStepStub($llm);

        $trainset = new Dataset([
            new Example([
                'question' => 'Q?',
                'answer' => 'Correct',
            ])->withInputs(['question']),
        ]);

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            maxLabeledDemos: 1,
        );

        $optimizer->compile($module, $trainset);

        // Original module should not retain tracing middleware
        // Adding a new tracing middleware should start clean
        $freshTracing = new \Tldev\DspyBundle\Module\Middleware\TracingMiddleware();
        $module->addMiddleware($freshTracing);
        $module->call([
            'question' => 'Test?',
        ]);

        // Only the fresh call's entries, not leaked from optimization
        self::assertCount(2, $freshTracing->collect()); // 2 predictors in the composed module
        $module->clearMiddlewares();
    }
}

// --- Stubs ---

#[Signature(description: 'QA')]
class BsTracingStub
{
    #[InputField(desc: 'Q')]
    public string $question;

    #[OutputField(desc: 'A')]
    public string $answer;
}

class TracingTwoStepStub extends AbstractModule
{
    public Predict $step1;

    public Predict $step2;

    public function __construct(LlmInterface $llm)
    {
        $this->step1 = new Predict(BsTracingStub::class, $llm);
        $this->step2 = new Predict(BsTracingStub::class, $llm);
    }

    public function forward(array $inputs): Prediction
    {
        $intermediate = $this->step1->call($inputs);

        return $this->step2->call([
            'question' => $inputs['question'] . ' ' . ($intermediate->get('answer') ?? ''),
        ]);
    }

    public function getSignatureClass(): string
    {
        return BsTracingStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return null;
    }
}
