<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Metric;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Metric\CompositeMetric;
use Tldev\DspyBundle\Metric\ContainsMetric;
use Tldev\DspyBundle\Metric\ExactMatchMetric;
use Tldev\DspyBundle\Metric\JsonValidMetric;
use Tldev\DspyBundle\Metric\LlmJudgeMetric;
use Tldev\DspyBundle\Prediction\Prediction;

final class MetricTest extends TestCase
{
    // --- ExactMatchMetric ---

    #[Test]
    public function exactMatchReturns1OnMatch(): void
    {
        $metric = new ExactMatchMetric('answer');
        $example = new Example([
            'answer' => 'Paris',
        ]);
        $prediction = new Prediction([
            'answer' => 'Paris',
        ]);

        self::assertSame(1.0, $metric->score($example, $prediction));
    }

    #[Test]
    public function exactMatchReturns0OnMismatch(): void
    {
        $metric = new ExactMatchMetric('answer');
        $example = new Example([
            'answer' => 'Paris',
        ]);
        $prediction = new Prediction([
            'answer' => 'London',
        ]);

        self::assertSame(0.0, $metric->score($example, $prediction));
    }

    #[Test]
    public function exactMatchTrimsWhitespace(): void
    {
        $metric = new ExactMatchMetric('answer');
        $example = new Example([
            'answer' => 'Paris',
        ]);
        $prediction = new Prediction([
            'answer' => '  Paris  ',
        ]);

        self::assertSame(1.0, $metric->score($example, $prediction));
    }

    // --- ContainsMetric ---

    #[Test]
    public function containsReturns1WhenNeedleFound(): void
    {
        $metric = new ContainsMetric('output', 'fr_FR');
        $prediction = new Prediction([
            'output' => '{"locale":"fr_FR","text":"Bonjour"}',
        ]);

        self::assertSame(1.0, $metric->score(new Example([]), $prediction));
    }

    #[Test]
    public function containsReturns0WhenNeedleMissing(): void
    {
        $metric = new ContainsMetric('output', 'fr_FR');
        $prediction = new Prediction([
            'output' => '{"locale":"de_DE","text":"Hallo"}',
        ]);

        self::assertSame(0.0, $metric->score(new Example([]), $prediction));
    }

    // --- JsonValidMetric ---

    #[Test]
    public function jsonValidReturns1ForValidJson(): void
    {
        $metric = new JsonValidMetric('output');
        $prediction = new Prediction([
            'output' => '{"key":"value"}',
        ]);

        self::assertSame(1.0, $metric->score(new Example([]), $prediction));
    }

    #[Test]
    public function jsonValidReturns0ForInvalidJson(): void
    {
        $metric = new JsonValidMetric('output');
        $prediction = new Prediction([
            'output' => 'not json',
        ]);

        self::assertSame(0.0, $metric->score(new Example([]), $prediction));
    }

    #[Test]
    public function jsonValidChecksRequiredKeys(): void
    {
        $metric = new JsonValidMetric('output', ['locale', 'translated_text']);

        $valid = new Prediction([
            'output' => '{"locale":"fr_FR","translated_text":"Bonjour"}',
        ]);
        self::assertSame(1.0, $metric->score(new Example([]), $valid));

        $missing = new Prediction([
            'output' => '{"locale":"fr_FR"}',
        ]);
        self::assertSame(0.0, $metric->score(new Example([]), $missing));
    }

    #[Test]
    public function jsonValidStripsMarkdownFences(): void
    {
        $metric = new JsonValidMetric('output', ['locale']);
        $prediction = new Prediction([
            'output' => "```json\n{\"locale\":\"fr_FR\"}\n```",
        ]);

        self::assertSame(1.0, $metric->score(new Example([]), $prediction));
    }

    // --- LlmJudgeMetric ---

    #[Test]
    public function llmJudgeReturns1WhenJudgeSaysYes(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn('yes');

        $metric = new LlmJudgeMetric($llm, 'Is the translation faithful?', 'review', 'translation');
        $example = new Example([
            'review' => 'Très bien',
        ]);
        $prediction = new Prediction([
            'translation' => 'Very good',
        ]);

        self::assertSame(1.0, $metric->score($example, $prediction));
    }

    #[Test]
    public function llmJudgeReturns0WhenJudgeSaysNo(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn('no');

        $metric = new LlmJudgeMetric($llm, 'Is the translation faithful?', 'review', 'translation');
        $example = new Example([
            'review' => 'Très bien',
        ]);
        $prediction = new Prediction([
            'translation' => 'Something completely different',
        ]);

        self::assertSame(0.0, $metric->score($example, $prediction));
    }

    // --- CompositeMetric ---

    #[Test]
    public function compositeAppliesWeightedAverage(): void
    {
        $always1 = new ExactMatchMetric('a');
        $always0 = new ExactMatchMetric('b');

        $composite = new CompositeMetric([$always1, $always0], [0.7, 0.3]);

        $example = new Example([
            'a' => 'x',
            'b' => 'y',
        ]);
        $prediction = new Prediction([
            'a' => 'x',
            'b' => 'z',
        ]);

        // 1.0 * 0.7 + 0.0 * 0.3 = 0.7 / 1.0 = 0.7
        self::assertEqualsWithDelta(0.7, $composite->score($example, $prediction), 0.001);
    }

    #[Test]
    public function compositeThrowsOnCountMismatch(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new CompositeMetric([new ExactMatchMetric('a')], [0.5, 0.5]);
    }
}
