<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Prompt;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Prompt\ResponseParser;
use Tldev\DspyBundle\Signature\FieldMetadata;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class ResponseParserTest extends TestCase
{
    private ResponseParser $parser;

    protected function setUp(): void
    {
        $this->parser = new ResponseParser();
    }

    #[Test]
    public function itExtractsSingleOutputField(): void
    {
        $signature = new SignatureMetadata(
            className: 'Test',
            description: '',
            inputFields: [],
            outputFields: [new FieldMetadata('answer', '', '')],
        );

        $response = "[[ ## answer ## ]]\n42";
        $prediction = $this->parser->parse($response, $signature);

        self::assertSame('42', $prediction->get('answer'));
    }

    #[Test]
    public function itExtractsMultipleOutputFields(): void
    {
        $signature = new SignatureMetadata(
            className: 'Test',
            description: '',
            inputFields: [],
            outputFields: [
                new FieldMetadata('reasoning', 'Step by step', ''),
                new FieldMetadata('answer', 'Final answer', ''),
            ],
        );

        $response = "[[ ## reasoning ## ]]\nI need to think carefully.\n\n[[ ## answer ## ]]\n42\n\n[[ ## completed ## ]]";
        $prediction = $this->parser->parse($response, $signature);

        self::assertSame('I need to think carefully.', $prediction->get('reasoning'));
        self::assertSame('42', $prediction->get('answer'));
    }

    #[Test]
    public function itHandlesCompletedMarker(): void
    {
        $signature = new SignatureMetadata(
            className: 'Test',
            description: '',
            inputFields: [],
            outputFields: [new FieldMetadata('answer', '', '')],
        );

        $response = "[[ ## answer ## ]]\nParis\n\n[[ ## completed ## ]]";
        $prediction = $this->parser->parse($response, $signature);

        self::assertSame('Paris', $prediction->get('answer'));
    }

    #[Test]
    public function itUsesFullResponseForSingleOutputWithoutMarkers(): void
    {
        $signature = new SignatureMetadata(
            className: 'Test',
            description: '',
            inputFields: [],
            outputFields: [new FieldMetadata('result', '', '')],
        );

        $prediction = $this->parser->parse('Just the raw result', $signature);

        self::assertSame('Just the raw result', $prediction->get('result'));
    }

    #[Test]
    public function itHandlesJsonOutput(): void
    {
        $signature = new SignatureMetadata(
            className: 'Test',
            description: '',
            inputFields: [],
            outputFields: [new FieldMetadata('translationJson', '', '')],
        );

        $response = "[[ ## translationJson ## ]]\n{\"locale\":\"de_DE\",\"translated_text\":\"Sehr gut\"}\n\n[[ ## completed ## ]]";
        $prediction = $this->parser->parse($response, $signature);

        self::assertSame('{"locale":"de_DE","translated_text":"Sehr gut"}', $prediction->get('translationJson'));
    }

    #[Test]
    public function itHandlesMultilineContentBetweenMarkers(): void
    {
        $signature = new SignatureMetadata(
            className: 'Test',
            description: '',
            inputFields: [],
            outputFields: [
                new FieldMetadata('reasoning', '', ''),
                new FieldMetadata('answer', '', ''),
            ],
        );

        $response = <<<RESPONSE
            [[ ## reasoning ## ]]
            Step 1: Consider the question.
            Step 2: Think about it.
            Step 3: Conclude.

            [[ ## answer ## ]]
            42

            [[ ## completed ## ]]
            RESPONSE;

        $prediction = $this->parser->parse($response, $signature);

        self::assertStringContainsString('Step 1', $prediction->get('reasoning'));
        self::assertStringContainsString('Step 3', $prediction->get('reasoning'));
        self::assertSame('42', $prediction->get('answer'));
    }
}
