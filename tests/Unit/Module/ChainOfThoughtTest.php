<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Module;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Module\ChainOfThought;

final class ChainOfThoughtTest extends TestCase
{
    #[Test]
    public function itIncludesReasoningFieldInSystemPrompt(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                self::assertStringContainsString('reasoning', $messages[0]->content);
                self::assertStringContainsString('step by step', $messages[0]->content);

                return true;
            }))
            ->willReturn("[[ ## reasoning ## ]]\nLet me think...\n\n[[ ## answer ## ]]\n42\n\n[[ ## completed ## ]]");

        $module = new ChainOfThought(CoTStub::class, $llm);
        $module->forward([
            'question' => 'Meaning of life?',
        ]);
    }

    #[Test]
    public function itExtractsReasoningAndAnswer(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## reasoning ## ]]\nFrance is in Europe, capital is Paris.\n\n[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]");

        $module = new ChainOfThought(CoTStub::class, $llm);
        $prediction = $module->forward([
            'question' => 'Capital of France?',
        ]);

        self::assertSame('France is in Europe, capital is Paris.', $prediction->get('reasoning'));
        self::assertSame('Paris', $prediction->get('answer'));
    }

    #[Test]
    public function itUsesDspyFieldMarkers(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                // System prompt should contain DSPy-style markers
                self::assertStringContainsString('[[ ## reasoning ## ]]', $messages[0]->content);
                self::assertStringContainsString('[[ ## answer ## ]]', $messages[0]->content);
                self::assertStringContainsString('[[ ## completed ## ]]', $messages[0]->content);

                return true;
            }))
            ->willReturn("[[ ## reasoning ## ]]\nStep 1...\n\n[[ ## answer ## ]]\nDone\n\n[[ ## completed ## ]]");

        $module = new ChainOfThought(CoTStub::class, $llm);
        $module->forward([
            'question' => 'Test',
        ]);
    }
}

#[Signature(description: 'Answer with reasoning')]
class CoTStub
{
    #[InputField(desc: 'The question')]
    public string $question;

    #[OutputField(desc: 'The answer')]
    public string $answer;
}
