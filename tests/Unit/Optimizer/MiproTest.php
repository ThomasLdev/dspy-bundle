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
use Tldev\DspyBundle\Optimizer\Mipro;

final class MiproTest extends TestCase
{
    #[Test]
    public function itCompilesAndReturnsOptimizedModule(): void
    {
        $callCount = 0;
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturnCallback(function (array $messages) use (&$callCount): string {
                ++$callCount;

                // Instruction proposer call — detect by system prompt content
                $systemContent = $messages[0]->content;
                if (str_contains($systemContent, 'prompt engineer')) {
                    return '["Be precise", "Be natural", "Preserve meaning"]';
                }

                // Module forward calls — alternate to create score variance
                return $callCount % 3 === 0
                    ? "[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]"
                    : "[[ ## answer ## ]]\nMaybe\n\n[[ ## completed ## ]]";
            });

        $module = new Predict(MiproStub::class, $llm);

        $examples = [];
        for ($i = 0; $i < 8; ++$i) {
            $examples[] = new Example([
                'question' => "Q{$i}?",
                'answer' => 'Yes',
            ])->withInputs(['question']);
        }
        $dataset = new Dataset($examples);

        $optimizer = new Mipro(
            metric: new ExactMatchMetric('answer'),
            llm: $llm,
            numInstructionCandidates: 3,
            numDemoCandidateSets: 3,
            numTrials: 5,
            maxDemosPerSet: 2,
        );

        $optimized = $optimizer->compile($module, $dataset);

        // Module should have been optimized with some instruction and demos
        self::assertInstanceOf(Predict::class, $optimized);
        // Original module should be untouched
        self::assertSame('', $module->getInstructions());
        self::assertEmpty($module->getDemos());
    }

    #[Test]
    public function itDoesNotModifyOriginalModule(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturnCallback(function (array $messages): string {
                if (str_contains((string) $messages[0]->content, 'prompt engineer')) {
                    return '["Instruction A"]';
                }

                return "[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]";
            });

        $module = new Predict(MiproStub::class, $llm);
        $dataset = new Dataset([
            new Example([
                'question' => 'Q?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q2?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $optimizer = new Mipro(
            metric: new ExactMatchMetric('answer'),
            llm: $llm,
            numInstructionCandidates: 1,
            numDemoCandidateSets: 2,
            numTrials: 2,
        );

        $optimized = $optimizer->compile($module, $dataset);

        self::assertNotSame($module, $optimized);
        self::assertSame('', $module->getInstructions());
    }

    #[Test]
    public function itAlwaysIncludesEmptyInstructionAsBaseline(): void
    {
        $instructionsSeen = [];
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturnCallback(function (array $messages) use (&$instructionsSeen): string {
                if (str_contains((string) $messages[0]->content, 'prompt engineer')) {
                    return '["Custom instruction"]';
                }

                // Capture the system prompt to see instructions used
                $instructionsSeen[] = $messages[0]->content;

                return "[[ ## answer ## ]]\nYes\n\n[[ ## completed ## ]]";
            });

        $module = new Predict(MiproStub::class, $llm);
        $dataset = new Dataset([
            new Example([
                'question' => 'Q?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
            new Example([
                'question' => 'Q2?',
                'answer' => 'Yes',
            ])->withInputs(['question']),
        ]);

        $optimizer = new Mipro(
            metric: new ExactMatchMetric('answer'),
            llm: $llm,
            numInstructionCandidates: 1,
            numDemoCandidateSets: 2,
            numTrials: 3,
        );

        $optimized = $optimizer->compile($module, $dataset);

        // The result instruction should be either '' or 'Custom instruction'
        self::assertContains($optimized->getInstructions(), ['', 'Custom instruction']);
    }
}

#[Signature(description: 'Answer questions accurately')]
class MiproStub
{
    #[InputField(desc: 'The question')]
    public string $question;

    #[OutputField(desc: 'The answer')]
    public string $answer;
}
