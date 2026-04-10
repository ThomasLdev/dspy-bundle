<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Prompt;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Prompt\PromptBuilder;
use Tldev\DspyBundle\Prompt\PromptMessage;
use Tldev\DspyBundle\Signature\FieldMetadata;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class PromptBuilderTest extends TestCase
{
    private PromptBuilder $builder;

    private SignatureMetadata $signature;

    protected function setUp(): void
    {
        $this->builder = new PromptBuilder();
        $this->signature = new SignatureMetadata(
            className: 'TestSignature',
            description: 'Translate a review',
            inputFields: [
                new FieldMetadata('reviewText', 'The review text', ''),
                new FieldMetadata('targetLocale', 'Target locale', ''),
            ],
            outputFields: [
                new FieldMetadata('translationJson', 'JSON output', ''),
            ],
        );
    }

    #[Test]
    public function itBuildsSystemPromptWithFieldDescriptions(): void
    {
        $prompt = $this->builder->buildSystemPrompt($this->signature);

        self::assertStringContainsString('`reviewText` (str): The review text', $prompt);
        self::assertStringContainsString('`translationJson` (str): JSON output', $prompt);
    }

    #[Test]
    public function itBuildsSystemPromptWithFieldStructure(): void
    {
        $prompt = $this->builder->buildSystemPrompt($this->signature);

        self::assertStringContainsString('[[ ## reviewText ## ]]', $prompt);
        self::assertStringContainsString('[[ ## translationJson ## ]]', $prompt);
        self::assertStringContainsString('[[ ## completed ## ]]', $prompt);
    }

    #[Test]
    public function itIncludesTaskDescription(): void
    {
        $prompt = $this->builder->buildSystemPrompt($this->signature);

        self::assertStringContainsString('your objective is: Translate a review', $prompt);
    }

    #[Test]
    public function itUsesCustomInstructionsOverDescription(): void
    {
        $prompt = $this->builder->buildSystemPrompt($this->signature, 'Be very precise');

        self::assertStringContainsString('your objective is: Be very precise', $prompt);
    }

    #[Test]
    public function itBuildsMultiTurnMessagesWithoutDemos(): void
    {
        $messages = $this->builder->buildMessages(
            $this->signature,
            [
                'reviewText' => 'Excellent produit',
                'targetLocale' => 'de_DE',
            ],
        );

        self::assertCount(2, $messages); // system + user
        self::assertSame(PromptMessage::ROLE_SYSTEM, $messages[0]->role);
        self::assertSame(PromptMessage::ROLE_USER, $messages[1]->role);
        self::assertStringContainsString('[[ ## reviewText ## ]]', $messages[1]->content);
        self::assertStringContainsString('Excellent produit', $messages[1]->content);
    }

    #[Test]
    public function itBuildsMultiTurnMessagesWithDemos(): void
    {
        $demo = new Example([
            'reviewText' => 'Bon rapport qualité/prix',
            'targetLocale' => 'en_GB',
            'translationJson' => '{"locale":"en_GB","translated_text":"Good value"}',
        ]);

        $messages = $this->builder->buildMessages(
            $this->signature,
            [
                'reviewText' => 'Très bien',
                'targetLocale' => 'de_DE',
            ],
            [$demo],
        );

        // system + demo_user + demo_assistant + current_user = 4
        self::assertCount(4, $messages);
        self::assertSame(PromptMessage::ROLE_SYSTEM, $messages[0]->role);
        self::assertSame(PromptMessage::ROLE_USER, $messages[1]->role);
        self::assertSame(PromptMessage::ROLE_ASSISTANT, $messages[2]->role);
        self::assertSame(PromptMessage::ROLE_USER, $messages[3]->role);

        // Demo user has inputs
        self::assertStringContainsString('Bon rapport', $messages[1]->content);

        // Demo assistant has outputs + completed marker
        self::assertStringContainsString('[[ ## translationJson ## ]]', $messages[2]->content);
        self::assertStringContainsString('Good value', $messages[2]->content);
        self::assertStringContainsString('[[ ## completed ## ]]', $messages[2]->content);

        // Current input
        self::assertStringContainsString('Très bien', $messages[3]->content);
    }

    #[Test]
    public function mainRequestIncludesOutputRequirements(): void
    {
        $messages = $this->builder->buildMessages(
            $this->signature,
            [
                'reviewText' => 'Test',
                'targetLocale' => 'de_DE',
            ],
        );

        $userMessage = $messages[1]->content;
        self::assertStringContainsString('Respond with the corresponding output fields', $userMessage);
        self::assertStringContainsString('[[ ## translationJson ## ]]', $userMessage);
        self::assertStringContainsString('[[ ## completed ## ]]', $userMessage);
    }
}
