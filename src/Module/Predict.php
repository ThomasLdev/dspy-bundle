<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module;

use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Prompt\PromptBuilder;
use Tldev\DspyBundle\Prompt\ResponseParser;
use Tldev\DspyBundle\Signature\SignatureMetadata;
use Tldev\DspyBundle\Signature\SignatureParser;

class Predict extends AbstractModule implements ParameterInterface
{
    private readonly SignatureMetadata $signatureMetadata;

    private readonly PromptBuilder $promptBuilder;

    private readonly ResponseParser $responseParser;

    /**
     * @param class-string $signatureClass
     */
    public function __construct(
        private readonly string $signatureClass,
        private readonly LlmInterface $llm,
        ?SignatureParser $signatureParser = null,
        ?PromptBuilder $promptBuilder = null,
        ?ResponseParser $responseParser = null,
    ) {
        $parser = $signatureParser ?? new SignatureParser();
        $this->signatureMetadata = $parser->parse($signatureClass);
        $this->promptBuilder = $promptBuilder ?? new PromptBuilder();
        $this->responseParser = $responseParser ?? new ResponseParser();
    }

    /**
     * @param array<string, mixed> $inputs
     */
    public function forward(array $inputs): Prediction
    {
        $messages = $this->promptBuilder->buildMessages(
            $this->signatureMetadata,
            $inputs,
            $this->demos,
            $this->instructions,
        );

        $response = $this->llm->generate($messages);

        return $this->responseParser->parse($response, $this->signatureMetadata);
    }

    public function getSignatureClass(): string
    {
        return $this->signatureClass;
    }

    public function getSignatureMetadata(): SignatureMetadata
    {
        return $this->signatureMetadata;
    }
}
