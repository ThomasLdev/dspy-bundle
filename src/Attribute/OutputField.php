<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Attribute;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class OutputField
{
    public function __construct(
        public string $desc = '',
        public string $prefix = '',
    ) {
    }
}
