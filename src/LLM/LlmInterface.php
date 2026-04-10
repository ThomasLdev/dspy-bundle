<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\LLM;

use Tldev\DspyBundle\Prompt\PromptMessage;

interface LlmInterface
{
    /**
     * @param PromptMessage[] $messages
     */
    public function generate(array $messages): string;
}
