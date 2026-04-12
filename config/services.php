<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tldev\DspyBundle\Dataset\Loader\DatasetLoaderInterface;
use Tldev\DspyBundle\Dataset\Loader\JsonFileLoader;
use Tldev\DspyBundle\Storage\JsonFileStorage;
use Tldev\DspyBundle\Storage\ModuleStorageInterface;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure()
    ;

    // Auto-register all classes in src/
    $services->load('Tldev\\DspyBundle\\', '../src/')
        ->exclude('../src/DspyBundle.php')
        ->exclude('../src/Metric/')
    ;

    // Interface aliases for default implementations
    $services->alias(DatasetLoaderInterface::class, JsonFileLoader::class);
    $services->alias(ModuleStorageInterface::class, JsonFileStorage::class);
};
