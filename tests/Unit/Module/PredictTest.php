<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Module;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;
use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Prompt\PromptMessage;
use Tldev\DspyBundle\Storage\JsonFileStorage;

final class PredictTest extends TestCase
{
    #[Test]
    public function itGeneratesPredictionFromLlmResponse(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->willReturn("[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]");

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $prediction = $module->forward([
            'question' => 'What is the capital of France?',
        ]);

        self::assertSame('Paris', $prediction->get('answer'));
    }

    #[Test]
    public function itSendsMultiTurnMessagesToLlm(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                // system + user = 2 messages minimum
                self::assertGreaterThanOrEqual(2, \count($messages));
                self::assertInstanceOf(PromptMessage::class, $messages[0]);
                self::assertSame(PromptMessage::ROLE_SYSTEM, $messages[0]->role);
                self::assertSame(PromptMessage::ROLE_USER, $messages[\count($messages) - 1]->role);

                return true;
            }))
            ->willReturn("[[ ## answer ## ]]\n42\n\n[[ ## completed ## ]]");

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $module->forward([
            'question' => 'Meaning of life?',
        ]);
    }

    #[Test]
    public function itIncludesSignatureDescriptionInSystemPrompt(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                self::assertStringContainsString('Answer questions', $messages[0]->content);

                return true;
            }))
            ->willReturn("[[ ## answer ## ]]\n42\n\n[[ ## completed ## ]]");

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $module->forward([
            'question' => 'Meaning of life?',
        ]);
    }

    #[Test]
    public function itIncludesCustomInstructionsInSystemPrompt(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                self::assertStringContainsString('Be concise', $messages[0]->content);

                return true;
            }))
            ->willReturn("[[ ## answer ## ]]\n42\n\n[[ ## completed ## ]]");

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $module->setInstructions('Be concise');
        $module->forward([
            'question' => 'Test?',
        ]);
    }

    #[Test]
    public function itIncludesDemosAsUserAssistantPairs(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->with(self::callback(function (array $messages): bool {
                // system + demo_user + demo_assistant + user = 4
                self::assertCount(4, $messages);
                self::assertSame(PromptMessage::ROLE_USER, $messages[1]->role);
                self::assertSame(PromptMessage::ROLE_ASSISTANT, $messages[2]->role);
                self::assertStringContainsString('Berlin', $messages[2]->content);
                self::assertStringContainsString('[[ ## completed ## ]]', $messages[2]->content);

                return true;
            }))
            ->willReturn("[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]");

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $module->setDemos([
            new Example([
                'question' => 'Capital of Germany?',
                'answer' => 'Berlin',
            ]),
        ]);
        $module->forward([
            'question' => 'Capital of France?',
        ]);
    }

    #[Test]
    public function itSavesAndLoadsState(): void
    {
        $llm = $this->createMock(LlmInterface::class);

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $module->setInstructions('Be precise');
        $module->setDemos([
            new Example([
                'question' => 'Q1',
                'answer' => 'A1',
            ]),
        ]);

        $path = sys_get_temp_dir() . '/dspy_test_' . uniqid() . '.json';

        try {
            $storage = new JsonFileStorage();
            $storage->save($module, $path);

            $loaded = new Predict(QuestionAnswerStub::class, $llm);
            $storage->load($loaded, $path);

            self::assertSame('Be precise', $loaded->getInstructions());
            self::assertCount(1, $loaded->getDemos());
            self::assertSame('Q1', $loaded->getDemos()[0]->get('question'));
        } finally {
            @unlink($path);
        }
    }

    #[Test]
    public function itHandlesRawResponseWithoutMarkers(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->expects(self::once())
            ->method('generate')
            ->willReturn('{"locale":"de_DE","translated_text":"Sehr gut"}');

        $module = new Predict(QuestionAnswerStub::class, $llm);
        $prediction = $module->forward([
            'question' => 'Translate',
        ]);

        // With single output, raw response becomes the value
        self::assertSame('{"locale":"de_DE","translated_text":"Sehr gut"}', $prediction->get('answer'));
    }
}

#[Signature(description: 'Answer questions')]
class QuestionAnswerStub
{
    #[InputField(desc: 'The question')]
    public string $question;

    #[OutputField(desc: 'The answer')]
    public string $answer;
}
