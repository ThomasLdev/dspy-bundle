<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Storage;

use Tldev\DspyBundle\Module\AbstractModule;

// TODO : make it extendable to have a DoctrineStorage available, for instance, to save result into Prompts in database
interface ModuleStorageInterface
{
    public function save(AbstractModule $module, string $path): void;

    public function load(AbstractModule $module, string $path): void;
}
