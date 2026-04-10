<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Storage;

use Tldev\DspyBundle\Dataset\Example;
use Tldev\DspyBundle\Module\AbstractModule;

final class JsonFileStorage implements ModuleStorageInterface
{
    public function save(AbstractModule $module, string $path): void
    {
        $data = [
            'signature' => $module->getSignatureClass(),
            'instructions' => $module->getInstructions(),
            'demos' => array_map(
                static fn (Example $demo): array => $demo->toArray(),
                $module->getDemos(),
            ),
        ];

        $dir = \dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0o755, true);
        }

        file_put_contents($path, json_encode($data, \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));
    }

    public function load(AbstractModule $module, string $path): void
    {
        if (! file_exists($path)) {
            throw new \InvalidArgumentException(\sprintf('Module file not found: %s', $path));
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException(\sprintf('Cannot read file: %s', $path));
        }

        /** @var array{instructions: string, demos: array<int, array<string, mixed>>} $data */
        $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);

        $module->setInstructions($data['instructions']);
        $module->setDemos(
            array_map(
                static fn (array $row): \Tldev\DspyBundle\Dataset\Example => new Example($row),
                $data['demos'],
            ),
        );
    }
}
