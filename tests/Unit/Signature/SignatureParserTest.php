<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Signature;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;
use Tldev\DspyBundle\Signature\SignatureParser;

final class SignatureParserTest extends TestCase
{
    private SignatureParser $parser;

    protected function setUp(): void
    {
        $this->parser = new SignatureParser();
    }

    #[Test]
    public function itParsesSignatureWithInputsAndOutputs(): void
    {
        $metadata = $this->parser->parse(TranslateReviewStub::class);

        self::assertSame(TranslateReviewStub::class, $metadata->className);
        self::assertSame('Translate a product review', $metadata->description);
        self::assertCount(3, $metadata->inputFields);
        self::assertCount(1, $metadata->outputFields);
    }

    #[Test]
    public function itExtractsFieldNames(): void
    {
        $metadata = $this->parser->parse(TranslateReviewStub::class);

        self::assertSame(['reviewText', 'sourceLocale', 'targetLocale'], $metadata->inputNames());
        self::assertSame(['translationJson'], $metadata->outputNames());
    }

    #[Test]
    public function itExtractsFieldDescriptions(): void
    {
        $metadata = $this->parser->parse(TranslateReviewStub::class);

        self::assertSame('The review text', $metadata->inputFields[0]->desc);
        self::assertSame('JSON output', $metadata->outputFields[0]->desc);
    }

    #[Test]
    public function itExtractsFieldPrefixes(): void
    {
        $metadata = $this->parser->parse(TranslateReviewStub::class);

        self::assertSame('Review:', $metadata->inputFields[0]->prefix);
        self::assertSame('', $metadata->inputFields[1]->prefix);
    }

    #[Test]
    public function itThrowsWhenNoOutputField(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must have at least one #[OutputField]');

        $this->parser->parse(NoOutputStub::class);
    }

    #[Test]
    public function itHandlesSignatureWithoutDescription(): void
    {
        $metadata = $this->parser->parse(MinimalStub::class);

        self::assertSame('', $metadata->description);
        self::assertCount(0, $metadata->inputFields);
        self::assertCount(1, $metadata->outputFields);
    }
}

#[Signature(description: 'Translate a product review')]
class TranslateReviewStub
{
    #[InputField(desc: 'The review text', prefix: 'Review:')]
    public string $reviewText;

    #[InputField(desc: 'Source locale')]
    public string $sourceLocale;

    #[InputField(desc: 'Target locale')]
    public string $targetLocale;

    #[OutputField(desc: 'JSON output')]
    public string $translationJson;
}

#[Signature(description: 'No outputs')]
class NoOutputStub
{
    #[InputField(desc: 'Some input')]
    public string $input;
}

class MinimalStub
{
    #[OutputField(desc: 'Result')]
    public string $result;
}
