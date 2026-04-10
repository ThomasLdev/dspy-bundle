<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Evaluate;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Evaluate\Evaluator;
use Tldev\DspyBundle\Metric\ExactMatchMetric;
use Tldev\DspyBundle\Module\ModuleInterface;
use Tldev\DspyBundle\Prediction\Prediction;

final class EvaluatorTest extends TestCase
{
    #[Test]
    public function itEvaluatesModuleOnDataset(): void
    {
        $module = $this->createMock(ModuleInterface::class);
        $module->method('forward')
            ->willReturnOnConsecutiveCalls(
                new Prediction([
                    'answer' => 'Paris',
                ]),
                new Prediction([
                    'answer' => 'Wrong',
                ]),
                new Prediction([
                    'answer' => 'Tokyo',
                ]),
            );

        $dataset = new Dataset([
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
        ]);

        $evaluator = new Evaluator();
        $result = $evaluator->evaluate($module, $dataset, new ExactMatchMetric('answer'));

        self::assertSame(3, $result->count());
        self::assertSame([1.0, 0.0, 1.0], $result->perExampleScores());
        self::assertEqualsWithDelta(0.667, $result->averageScore(), 0.01);
        self::assertSame(0.0, $result->minScore());
        self::assertSame(1.0, $result->maxScore());
    }

    #[Test]
    public function itHandlesEmptyDataset(): void
    {
        $module = $this->createMock(ModuleInterface::class);
        $evaluator = new Evaluator();

        $result = $evaluator->evaluate($module, new Dataset(), new ExactMatchMetric('answer'));

        self::assertSame(0, $result->count());
        self::assertSame(0.0, $result->averageScore());
    }

    #[Test]
    public function itPassesOnlyInputsToModule(): void
    {
        $module = $this->createMock(ModuleInterface::class);
        $module->expects(self::once())
            ->method('forward')
            ->with([
                'question' => 'Test?',
            ])
            ->willReturn(new Prediction([
                'answer' => 'Yes',
            ]));

        $dataset = new Dataset([
            new Example([
                'question' => 'Test?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $evaluator = new Evaluator();
        $evaluator->evaluate($module, $dataset, new ExactMatchMetric('answer'));
    }
}
