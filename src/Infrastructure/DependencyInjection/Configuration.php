<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Typefoundry\Letterpress\Component\UnknownComponentException;
use Typefoundry\Letterpress\Inspection\Compatibility\CompatibilityChecker;
use Typefoundry\Letterpress\Preview\EmailPreviewController;

/**
 * The configuration tree of the bundle (letterpress_dev: ...).
 *
 * @internal
 */
final class Configuration
{
    public static function define(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('emails')
                    ->info('E-mail classes to show besides the ones found by autoconfiguration')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('locales')
                    ->info('The languages of the switch of the preview; empty: framework.enabled_locales')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('inbox_clients')
                    ->info('The mail clients of the Inbox view, in this order: '.implode(', ', EmailPreviewController::INBOX_CLIENTS))
                    ->scalarPrototype()->end()
                    ->requiresAtLeastOneElement()
                    ->defaultValue(EmailPreviewController::INBOX_CLIENTS)
                    ->validate()
                        ->ifTrue(static fn (array $clients): bool => [] !== array_diff($clients, EmailPreviewController::INBOX_CLIENTS))
                        ->then(static function (array $clients): never {
                            $unknown = array_values(array_diff($clients, EmailPreviewController::INBOX_CLIENTS));
                            $suggestions = UnknownComponentException::suggest((string) $unknown[0], EmailPreviewController::INBOX_CLIENTS);
                            throw new InvalidConfigurationException(\sprintf('No mail client "%s" for the Inbox view%s; the clients: %s.', implode('", "', $unknown), [] !== $suggestions ? ' (did you mean "'.$suggestions[0].'"?)' : '', implode(', ', EmailPreviewController::INBOX_CLIENTS)));
                        })
                    ->end()
                ->end()
                ->arrayNode('compatibility_clients')
                    ->info('The mail clients the e-mails are checked for against Can I email (caniemail.com): families ("gmail") or clients ("gmail.android")')
                    ->scalarPrototype()->end()
                    ->defaultValue(CompatibilityChecker::DEFAULT_CLIENTS)
                ->end()
            ->end();
    }
}
