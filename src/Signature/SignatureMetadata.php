<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Signature;

final readonly class SignatureMetadata
{
    /**
     * @param FieldMetadata[] $inputFields
     * @param FieldMetadata[] $outputFields
     */
    public function __construct(
        public string $className,
        public string $description,
        public array $inputFields,
        public array $outputFields,
    ) {
    }

    /**
     * @return string[]
     */
    public function inputNames(): array
    {
        return array_map(static fn (FieldMetadata $f): string => $f->name, $this->inputFields);
    }

    /**
     * @return string[]
     */
    public function outputNames(): array
    {
        return array_map(static fn (FieldMetadata $f): string => $f->name, $this->outputFields);
    }
}
