<?php

declare(strict_types=1);

namespace Tldev\DspyBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class DspyBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
            ->scalarNode('model')
            ->defaultValue('claude-sonnet-4-20250514')
            ->info('Default LLM model identifier')
            ->end()
            ->integerNode('max_output_tokens')
            ->defaultValue(4096)
            ->info('Max output tokens for LLM calls')
            ->end()
            ->end()
        ;
    }

    /**
     * @phpstan-ignore-next-line missingType.iterableValue (matching parent signature)
     */
    public function loadExtension(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container->import('../config/services.php');

        $container->parameters()
            ->set('dspy.model', $config['model'])
            ->set('dspy.max_output_tokens', $config['max_output_tokens'])
        ;
    }
}
