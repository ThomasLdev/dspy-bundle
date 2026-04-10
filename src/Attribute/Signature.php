<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Signature
{
    public function __construct(
        public string $description = '',
    ) {
    }
}
