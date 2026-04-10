<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Signature;

use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;

final class SignatureParser
{
    /**
     * @param class-string $className
     */
    public function parse(string $className): SignatureMetadata
    {
        $reflection = new \ReflectionClass($className);

        $signatureAttr = $reflection->getAttributes(Signature::class);
        $description = $signatureAttr !== [] ? $signatureAttr[0]->newInstance()->description : '';

        $inputFields = [];
        $outputFields = [];

        foreach ($reflection->getProperties() as $property) {
            $inputAttrs = $property->getAttributes(InputField::class);
            if ($inputAttrs !== []) {
                $attr = $inputAttrs[0]->newInstance();
                $inputFields[] = new FieldMetadata(
                    name: $property->getName(),
                    desc: $attr->desc,
                    prefix: $attr->prefix,
                );

                continue;
            }

            $outputAttrs = $property->getAttributes(OutputField::class);
            if ($outputAttrs !== []) {
                $attr = $outputAttrs[0]->newInstance();
                $outputFields[] = new FieldMetadata(
                    name: $property->getName(),
                    desc: $attr->desc,
                    prefix: $attr->prefix,
                );
            }
        }

        if ($outputFields === []) {
            throw new \InvalidArgumentException(\sprintf('Signature class %s must have at least one #[OutputField]', $className));
        }

        return new SignatureMetadata(
            className: $className,
            description: $description,
            inputFields: $inputFields,
            outputFields: $outputFields,
        );
    }
}
