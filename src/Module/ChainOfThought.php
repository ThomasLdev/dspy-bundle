<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module;

use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Prompt\PromptBuilder;
use Tldev\DspyBundle\Prompt\ResponseParser;
use Tldev\DspyBundle\Signature\FieldMetadata;
use Tldev\DspyBundle\Signature\SignatureMetadata;
use Tldev\DspyBundle\Signature\SignatureParser;

/**
 * ChainOfThought module.
 *
 * Extends Predict by injecting a "reasoning" output field before the actual
 * output fields. This forces the LLM to reason step-by-step before producing
 * the final answer, typically improving output quality.
 */
final class ChainOfThought extends AbstractModule implements ParameterInterface
{
    private readonly SignatureMetadata $extendedMetadata;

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
        $signatureMetadata = $parser->parse($signatureClass);
        $this->promptBuilder = $promptBuilder ?? new PromptBuilder();
        $this->responseParser = $responseParser ?? new ResponseParser();

        // Insert reasoning field before other output fields
        $reasoningField = new FieldMetadata(
            name: 'reasoning',
            desc: 'Think step by step to arrive at the answer',
            prefix: '',
        );

        $this->extendedMetadata = new SignatureMetadata(
            className: $signatureMetadata->className,
            description: $signatureMetadata->description,
            inputFields: $signatureMetadata->inputFields,
            outputFields: [$reasoningField, ...$signatureMetadata->outputFields],
        );
    }

    /**
     * @param array<string, mixed> $inputs
     */
    public function forward(array $inputs): Prediction
    {
        $messages = $this->promptBuilder->buildMessages(
            $this->extendedMetadata,
            $inputs,
            $this->demos,
            $this->instructions,
        );

        $response = $this->llm->generate($messages);

        return $this->responseParser->parse($response, $this->extendedMetadata);
    }

    public function getSignatureClass(): string
    {
        return $this->signatureClass;
    }

    public function getSignatureMetadata(): SignatureMetadata
    {
        return $this->extendedMetadata;
    }
}
