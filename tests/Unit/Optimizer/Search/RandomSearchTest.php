<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Optimizer\Search;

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
use Tldev\DspyBundle\Optimizer\Search\RandomSearch;

final class RandomSearchTest extends TestCase
{
    #[Test]
    public function itFindsTheBestCombination(): void
    {
        // LLM response changes based on instruction — simulate by counting calls
        $callCount = 0;
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturnCallback(function () use (&$callCount): string {
                ++$callCount;
                // Alternate between correct and wrong to create score variance
                return $callCount % 2 === 0
                    ? "[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]"
                    : "[[ ## answer ## ]]\nNo\n\n[[ ## completed ## ]]";
            });

        $module = new Predict(SearchStub::class, $llm);

        $instructions = ['Be brief', 'Be detailed', 'Be precise'];
        $demoCandidates = [
            [
                new Example([
                    'question' => 'Q1',
                    'answer' => 'Yes',
                ])],
            [
                new Example([
                    'question' => 'Q2',
                    'answer' => 'Yes',
                ])],
        ];

        $valset = new Dataset([
            new Example([
                'question' => 'Test?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Test2?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $search = new RandomSearch(seed: 42);
        $result = $search->search($module, $instructions, $demoCandidates, $valset, new ExactMatchMetric('answer'), 6);

        self::assertGreaterThan(0.0, $result->bestScore);
        self::assertContains($result->bestInstruction, $instructions);
        self::assertGreaterThan(0, $result->trialsRun);
        self::assertLessThanOrEqual(6, $result->trialsRun);
    }

    #[Test]
    public function itCapsTrialsAtMaxCombinations(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(SearchStub::class, $llm);

        // 2 instructions × 2 demo sets = 4 combinations max
        $instructions = ['A', 'B'];
        $demoCandidates = [
            [
                new Example([
                    'question' => 'Q1',
                    'answer' => 'Yes',
                ])],
            [
                new Example([
                    'question' => 'Q2',
                    'answer' => 'Yes',
                ])],
        ];

        $valset = new Dataset([
            new Example([
                'question' => 'T?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $search = new RandomSearch(seed: 1);
        // Ask for 100 trials but only 4 combinations exist
        $result = $search->search($module, $instructions, $demoCandidates, $valset, new ExactMatchMetric('answer'), 100);

        self::assertLessThanOrEqual(4, $result->trialsRun);
    }

    #[Test]
    public function itWorksWithoutDemoCandidates(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn("[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]");

        $module = new Predict(SearchStub::class, $llm);

        $valset = new Dataset([
            new Example([
                'question' => 'T?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $search = new RandomSearch(seed: 1);
        $result = $search->search($module, ['Instruction A', 'Instruction B'], [], $valset, new ExactMatchMetric('answer'), 2);

        self::assertSame([], $result->bestDemos);
        self::assertContains($result->bestInstruction, ['Instruction A', 'Instruction B']);
    }
}

#[Signature(description: 'Answer questions')]
class SearchStub
{
    #[InputField(desc: 'Question')]
    public string $question;

    #[OutputField(desc: 'Answer')]
    public string $answer;
}
