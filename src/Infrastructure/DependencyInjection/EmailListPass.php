<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Typefoundry\LetterpressBundle\LetterpressBundle;
use Typefoundry\LetterpressDevBundle\Infrastructure\DataCollector\LetterpressDataCollector;
use Typefoundry\LetterpressDevBundle\Infrastructure\Preview\TwigPreviewEngine;

/**
 * The classes with #[AsEmail] LetterpressBundle has found, and the ones of letterpress_dev.emails → the preview, the
 * web debug toolbar and the export command.
 */
final class EmailListPass implements CompilerPassInterface
{
    /** letterpress_dev.emails: the classes besides the ones found */
    public const CONFIGURED_PARAMETER = 'letterpress_dev.emails';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(LetterpressBundle::EMAILS_PARAMETER)) {
            throw new LogicException('LetterpressDevBundle needs LetterpressBundle: enable it in config/bundles.php, "Typefoundry\LetterpressBundle\LetterpressBundle::class => [\'all\' => true]".');
        }
        /** @var list<class-string> $found */
        $found = $container->getParameter(LetterpressBundle::EMAILS_PARAMETER);
        /** @var list<class-string> $configured */
        $configured = $container->getParameter(self::CONFIGURED_PARAMETER);
        $classes = array_values(array_unique([...$configured, ...$found]));
        sort($classes);

        // The template of a class is not an e-mail of its own
        $container->getDefinition(LetterpressBundle::TEMPLATE_EMAILS_ID)->setArgument(2, $classes);
        foreach ([TwigPreviewEngine::class, LetterpressDataCollector::class] as $id) {
            $container->getDefinition($id)->setArgument('$emails', $classes);
        }
    }
}
