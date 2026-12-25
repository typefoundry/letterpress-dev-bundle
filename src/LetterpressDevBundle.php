<?php

namespace Typefoundry\LetterpressDevBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection\Configuration;
use Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection\EmailListPass;
use Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection\MailerTransportPass;
use Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection\ServicesLoader;

/**
 * The tools to make the e-mails of LetterpressBundle: the preview (/_email), the panel of the
 * profiler, the commands letterpress:export, letterpress:lint and letterpress:web-types.
 *
 * For the development: composer require --dev, and ['dev' => true, 'test' => true] in config/bundles.php. To be enabled
 * is to be on, there is no other switch.
 *
 *     when@dev:
 *         letterpress_dev:
 *             inbox_clients: [gmail_web, outlook_web]
 */
final class LetterpressDevBundle extends AbstractBundle
{
    public const EXPORT_COMMAND_ID = 'letterpress_dev.command.export';
    public const LINT_COMMAND_ID = 'letterpress_dev.command.lint';
    public const WEB_TYPES_COMMAND_ID = 'letterpress_dev.command.web_types';

    protected string $extensionAlias = 'letterpress_dev';

    public function configure(DefinitionConfigurator $definition): void
    {
        Configuration::define($definition);
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        ServicesLoader::load($config, $container, $builder);
    }

    public function build(ContainerBuilder $container): void
    {
        // After EmailClassPass of LetterpressBundle, in any order of config/bundles.php
        $container->addCompilerPass(new EmailListPass(), priority: -10);
        $container->addCompilerPass(new MailerTransportPass());
    }
}
