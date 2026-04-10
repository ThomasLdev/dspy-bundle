<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\LLM;

use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\PlatformInterface;
use Tldev\DspyBundle\Prompt\PromptMessage;

final readonly class SymfonyAiAdapter implements LlmInterface
{
    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        private PlatformInterface $platform,
        /**
         * @var non-empty-string
         */
        private string $model,
        private array $options = [
            'max_output_tokens' => 4096,
        ],
    ) {
    }

    /**
     * @param PromptMessage[] $messages
     */
    public function generate(array $messages): string
    {
        $aiMessages = array_map(
            static fn (PromptMessage $msg): \Symfony\AI\Platform\Message\SystemMessage|\Symfony\AI\Platform\Message\AssistantMessage|\Symfony\AI\Platform\Message\UserMessage => match ($msg->role) {
                PromptMessage::ROLE_SYSTEM => Message::forSystem($msg->content),
                PromptMessage::ROLE_ASSISTANT => Message::ofAssistant($msg->content),
                default => Message::ofUser($msg->content),
            },
            $messages,
        );

        $messageBag = new MessageBag(...$aiMessages);
        $result = $this->platform->invoke($this->model, $messageBag, $this->options);

        return $result->asText();
    }
}
