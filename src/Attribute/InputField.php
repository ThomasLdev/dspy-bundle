<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class InputField
{
    public function __construct(
        public string $desc = '',
        public string $prefix = '',
    ) {
    }
}
