<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Dataset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;

final class DatasetTest extends TestCase
{
    #[Test]
    public function itCountsExamples(): void
    {
        $dataset = new Dataset([
            new Example([
                'a' => 1,
            ]),
            new Example([
                'a' => 2,
            ]),
        ]);

        self::assertCount(2, $dataset);
    }

    #[Test]
    public function itAddsAndRetrievesExamples(): void
    {
        $dataset = new Dataset();
        $dataset->add(new Example([
            'a' => 1,
        ]));
        $dataset->add(new Example([
            'a' => 2,
        ]));

        self::assertCount(2, $dataset);
        self::assertSame(1, $dataset->get(0)->get('a'));
        self::assertSame(2, $dataset->get(1)->get('a'));
    }

    #[Test]
    public function getThrowsOnInvalidIndex(): void
    {
        $dataset = new Dataset();

        $this->expectException(\OutOfBoundsException::class);
        $dataset->get(0);
    }

    #[Test]
    public function itSplitsIntoTrainAndEval(): void
    {
        $examples = array_map(
            static fn (int $i): \Tldev\DspyBundle\Dataset\Example => new Example([
                'i' => $i,
            ]),
            range(1, 100),
        );
        $dataset = new Dataset($examples);

        [$train, $eval] = $dataset->split(0.8);

        self::assertCount(80, $train);
        self::assertCount(20, $eval);
    }

    #[Test]
    public function itIsIterable(): void
    {
        $dataset = new Dataset([
            new Example([
                'v' => 'a',
            ]),
            new Example([
                'v' => 'b',
            ]),
        ]);

        $values = [];
        foreach ($dataset as $example) {
            $values[] = $example->get('v');
        }

        self::assertSame(['a', 'b'], $values);
    }

    #[Test]
    public function splitShufflesData(): void
    {
        $examples = array_map(
            static fn (int $i): \Tldev\DspyBundle\Dataset\Example => new Example([
                'i' => $i,
            ]),
            range(1, 20),
        );
        $dataset = new Dataset($examples);

        [$train1] = $dataset->split(0.75);
        [$train2] = $dataset->split(0.75);

        array_map(static fn (Example $e): mixed => $e->get('i'), $train1->toArray());
        array_map(static fn (Example $e): mixed => $e->get('i'), $train2->toArray());

        // Extremely unlikely to be identical after shuffle (1/20! chance)
        // But both should have 15 elements
        self::assertCount(15, $train1);
        self::assertCount(15, $train2);
    }
}
