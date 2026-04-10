<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Dataset\Loader;

use Tldev\DspyBundle\Dataset\Dataset;
use Tldev\DspyBundle\Dataset\Example;

final class JsonFileLoader implements DatasetLoaderInterface
{
    /**
     * @param string[] $inputKeys
     */
    public function load(string $source, array $inputKeys): Dataset
    {
        if (! file_exists($source)) {
            throw new \InvalidArgumentException(\sprintf('File not found: %s', $source));
        }

        $content = file_get_contents($source);
        if ($content === false) {
            throw new \RuntimeException(\sprintf('Cannot read file: %s', $source));
        }

        /** @var array<int, array<string, mixed>> $rows */
        $rows = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);

        $dataset = new Dataset();

        foreach ($rows as $row) {
            $example = new Example($row);
            $dataset->add($example->withInputs($inputKeys));
        }

        return $dataset;
    }
}
