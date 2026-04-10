<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Dataset\Loader;

use Tldev\DspyBundle\Dataset\Dataset;

interface DatasetLoaderInterface
{
    /**
     * @param string[] $inputKeys
     */
    public function load(string $source, array $inputKeys): Dataset;
}
