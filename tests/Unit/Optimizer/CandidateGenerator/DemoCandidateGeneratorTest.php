<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Optimizer\CandidateGenerator;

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
use Tldev\DspyBundle\Optimizer\CandidateGenerator\DemoCandidateGenerator;

final class DemoCandidateGeneratorTest extends TestCase
{
    #[Test]
    public function itGeneratesRequestedNumberOfCandidateSets(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(DemoGenStub::class, $llm);
        $trainset = new Dataset([
            new Example([
                'question' => 'Q1?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q2?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q3?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $generator = new DemoCandidateGenerator(new ExactMatchMetric('answer'), maxDemos: 2);
        $sets = $generator->generate($module, $trainset, numCandidateSets: 4);

        self::assertCount(4, $sets);
    }

    #[Test]
    public function firstSetIsZeroShot(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(DemoGenStub::class, $llm);
        $trainset = new Dataset([
            new Example([
                'question' => 'Q?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $generator = new DemoCandidateGenerator(new ExactMatchMetric('answer'));
        $sets = $generator->generate($module, $trainset, numCandidateSets: 3);

        self::assertSame([], $sets[0]);
    }

    #[Test]
    public function secondSetIsLabeledExamples(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(DemoGenStub::class, $llm);
        $trainset = new Dataset([
            new Example([
                'question' => 'Q1?',
                'answer' => 'A1',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q2?',
                'answer' => 'A2',
            ])->withInputs(['question']),
        ]);

        $generator = new DemoCandidateGenerator(new ExactMatchMetric('answer'), maxDemos: 2);
        $sets = $generator->generate($module, $trainset, numCandidateSets: 3);

        self::assertCount(2, $sets[1]);
        self::assertSame('Q1?', $sets[1][0]->get('question'));
    }

    #[Test]
    public function labeledSetRespectsMaxDemos(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(DemoGenStub::class, $llm);

        $examples = [];
        for ($i = 0; $i < 10; ++$i) {
            $examples[] = new Example([
                'question' => "Q{$i}?",
                'answer' => 'Yes',
            ])->withInputs(['question']);
        }

        $generator = new DemoCandidateGenerator(new ExactMatchMetric('answer'), maxDemos: 3);
        $sets = $generator->generate($module, new Dataset($examples), numCandidateSets: 2);

        self::assertCount(3, $sets[1]);
    }
}

#[Signature(description: 'QA')]
class DemoGenStub
{
    #[InputField(desc: 'Question')]
    public string $question;

    #[OutputField(desc: 'Answer')]
    public string $answer;
}
