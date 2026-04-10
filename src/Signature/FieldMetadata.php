<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Signature;

final readonly class FieldMetadata
{
    public function __construct(
        public string $name,
        public string $desc,
        public string $prefix,
    ) {
    }
}
