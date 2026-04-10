<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Storage;

use Tldev\DspyBundle\Module\AbstractModule;

interface ModuleStorageInterface
{
    public function save(AbstractModule $module, string $path): void;

    public function load(AbstractModule $module, string $path): void;
}
