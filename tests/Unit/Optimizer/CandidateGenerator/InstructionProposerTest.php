<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Optimizer\CandidateGenerator;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Optimizer\CandidateGenerator\InstructionProposer;
use Tldev\DspyBundle\Signature\FieldMetadata;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class InstructionProposerTest extends TestCase
{
    private SignatureMetadata $signature;

    private Dataset $trainset;

    protected function setUp(): void
    {
        $this->signature = new SignatureMetadata(
            className: 'TestSignature',
            description: 'Translate reviews',
            inputFields: [new FieldMetadata('reviewText', 'The review', '')],
            outputFields: [new FieldMetadata('translation', 'Translated text', '')],
        );

        $this->trainset = new Dataset([
            new Example([
                'reviewText' => 'Très bien',
                'translation' => 'Very good',
            ])->withInputs(['reviewText']),
        ]);
    }

    #[Test]
    public function itParsesJsonArrayResponse(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn(
            '["Be precise and natural", "Translate faithfully", "Preserve tone and idioms"]',
        );

        $proposer = new InstructionProposer($llm);
        $instructions = $proposer->propose($this->signature, $this->trainset, numCandidates: 3);

        self::assertCount(3, $instructions);
        self::assertSame('Be precise and natural', $instructions[0]);
        self::assertSame('Translate faithfully', $instructions[1]);
    }

    #[Test]
    public function itParsesJsonWithMarkdownFences(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn(
            "```json\n[\"Instruction A\", \"Instruction B\"]\n```",
        );

        $proposer = new InstructionProposer($llm);
        $instructions = $proposer->propose($this->signature, $this->trainset, numCandidates: 2);

        self::assertCount(2, $instructions);
    }

    #[Test]
    public function itFallsBackToNumberedListParsing(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn(
            "1. Be precise and accurate\n2. Focus on natural language\n3. Preserve cultural context",
        );

        $proposer = new InstructionProposer($llm);
        $instructions = $proposer->propose($this->signature, $this->trainset, numCandidates: 3);

        self::assertCount(3, $instructions);
        self::assertSame('Be precise and accurate', $instructions[0]);
    }

    #[Test]
    public function itProvidesTaskContextToLlm(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                $userMessage = $messages[1]->content;
                self::assertStringContainsString('Translate reviews', $userMessage);
                self::assertStringContainsString('reviewText', $userMessage);
                self::assertStringContainsString('Très bien', $userMessage);

                return true;
            }))
            ->willReturn('["Instruction 1"]');

        $proposer = new InstructionProposer($llm);
        $proposer->propose($this->signature, $this->trainset, numCandidates: 1);
    }

    #[Test]
    public function itCapsAtRequestedNumber(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')->willReturn(
            "1. A\n2. B\n3. C\n4. D\n5. E",
        );

        $proposer = new InstructionProposer($llm);
        $instructions = $proposer->propose($this->signature, $this->trainset, numCandidates: 3);

        self::assertCount(3, $instructions);
    }
}
