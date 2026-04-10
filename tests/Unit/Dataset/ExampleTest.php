<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Dataset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Dataset\Example;

final class ExampleTest extends TestCase
{
    #[Test]
    public function itStoresAndRetrievesData(): void
    {
        $example = new Example([
            'name' => 'John',
            'age' => 30,
        ]);

        self::assertSame('John', $example->get('name'));
        self::assertSame(30, $example->get('age'));
        self::assertNull($example->get('missing'));
    }

    #[Test]
    public function itSplitsInputsAndLabels(): void
    {
        $example = new Example([
            'question' => 'What is PHP?',
            'context' => 'Programming',
            'answer' => 'A language',
        ])->withInputs(['question', 'context']);

        self::assertSame([
            'question' => 'What is PHP?',
            'context' => 'Programming',
        ], $example->inputs());
        self::assertSame([
            'answer' => 'A language',
        ], $example->labels());
    }

    #[Test]
    public function inputsReturnsAllDataWhenNoInputKeys(): void
    {
        $example = new Example([
            'a' => 1,
            'b' => 2,
        ]);

        self::assertSame([
            'a' => 1,
            'b' => 2,
        ], $example->inputs());
        self::assertSame([], $example->labels());
    }

    #[Test]
    public function withInputsIsImmutable(): void
    {
        $original = new Example([
            'a' => 1,
            'b' => 2,
        ]);
        $withInputs = $original->withInputs(['a']);

        self::assertSame([
            'a' => 1,
            'b' => 2,
        ], $original->inputs());
        self::assertSame([
            'a' => 1,
        ], $withInputs->inputs());
    }

    #[Test]
    public function withCreatesNewInstance(): void
    {
        $original = new Example([
            'a' => 1,
        ]);
        $modified = $original->with('b', 2);

        self::assertNull($original->get('b'));
        self::assertSame(2, $modified->get('b'));
    }

    #[Test]
    public function itSupportsArrayAccess(): void
    {
        $example = new Example([
            'key' => 'value',
        ]);

        self::assertTrue(isset($example['key']));
        self::assertSame('value', $example['key']);

        $example['new'] = 'data';
        self::assertSame('data', $example['new']);

        unset($example['new']);
        self::assertFalse(isset($example['new']));
    }
}
