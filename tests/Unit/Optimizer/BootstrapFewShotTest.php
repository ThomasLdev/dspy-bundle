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
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Optimizer\BootstrapFewShot;

final class BootstrapFewShotTest extends TestCase
{
    #[Test]
    public function itSelectsDemosFromHighScoringExamples(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturnOnConsecutiveCalls(
                "[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]",    // correct
                "[[ ## answer ## ]]\nWrong\n\n[[ ## completed ## ]]",    // wrong
                "[[ ## answer ## ]]\nTokyo\n\n[[ ## completed ## ]]",    // correct
                "[[ ## answer ## ]]\nMadrid\n\n[[ ## completed ## ]]",   // correct
            );

        $module = new Predict(QaStub::class, $llm);

        $trainset = new Dataset([
            new Example([
                'question' => 'France?',
                'answer' => 'Paris',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Germany?',
                'answer' => 'Berlin',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Japan?',
                'answer' => 'Tokyo',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Spain?',
                'answer' => 'Madrid',
            ])->withInputs(['question']),
        ]);

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            maxBootstrappedDemos: 1,
            maxLabeledDemos: 2,
        );

        $optimized = $optimizer->compile($module, $trainset);

        // 2 labeled + 1 bootstrapped = 3 demos (from the 3 correct ones)
        $demos = $optimized->getDemos();
        self::assertCount(3, $demos);

        // All demos should be from correct examples
        foreach ($demos as $demo) {
            self::assertNotSame('Germany?', $demo->get('question'));
        }
    }

    #[Test]
    public function itDoesNotModifyOriginalModule(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(QaStub::class, $llm);

        $trainset = new Dataset([
            new Example([
                'question' => 'Test?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            maxLabeledDemos: 1,
        );

        $optimized = $optimizer->compile($module, $trainset);

        self::assertEmpty($module->getDemos());
        self::assertNotEmpty($optimized->getDemos());
    }

    #[Test]
    public function itFiltersBelowThreshold(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nWrong\n\n[[ ## completed ## ]]");

        $module = new Predict(QaStub::class, $llm);

        $trainset = new Dataset([
            new Example([
                'question' => 'Q?',
                'answer' => 'Right',
            ])->withInputs(['question']),
        ]);

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            minScoreThreshold: 0.5,
        );

        $optimized = $optimizer->compile($module, $trainset);

        self::assertEmpty($optimized->getDemos());
    }

    #[Test]
    public function itRespectsMaxDemoLimits(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nCorrect\n\n[[ ## completed ## ]]");

        $module = new Predict(QaStub::class, $llm);

        $examples = [];
        for ($i = 0; $i < 10; ++$i) {
            $examples[] = new Example([
                'question' => "Q{$i}?",
                'answer' => 'Correct',
            ])->withInputs(['question']);
        }

        $optimizer = new BootstrapFewShot(
            metric: new ExactMatchMetric('answer'),
            maxBootstrappedDemos: 2,
            maxLabeledDemos: 3,
        );

        $optimized = $optimizer->compile($module, new Dataset($examples));

        // maxLabeledDemos(3) + maxBootstrappedDemos(2) = 5 max
        self::assertLessThanOrEqual(5, \count($optimized->getDemos()));
    }
}

#[Signature(description: 'Answer questions')]
class QaStub
{
    #[InputField(desc: 'The question')]
    public string $question;

    #[OutputField(desc: 'The answer')]
    public string $answer;
}
