<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Prompt;

final readonly class PromptMessage
{
    public const string ROLE_SYSTEM = 'system';

    public const string ROLE_USER = 'user';

    public const string ROLE_ASSISTANT = 'assistant';

    public function __construct(
        public string $role,
        public string $content,
    ) {
    }

    public static function system(string $content): self
    {
        return new self(self::ROLE_SYSTEM, $content);
    }

    public static function user(string $content): self
    {
        return new self(self::ROLE_USER, $content);
    }

    public static function assistant(string $content): self
    {
        return new self(self::ROLE_ASSISTANT, $content);
    }
}
