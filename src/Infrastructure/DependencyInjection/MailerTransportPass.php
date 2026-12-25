<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Typefoundry\Letterpress\Preview\EmailPreviewController;

/**
 * The transports of the mailer of the application (the DSNs FrameworkBundle gives mailer.transports: MAILER_DSN) →
 * the preview, which says that null://null sends nowhere instead of saying "sent".
 */
final class MailerTransportPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(EmailPreviewController::class) || !$container->hasDefinition('mailer.transports')) {
            return;
        }
        $dsns = $container->getDefinition('mailer.transports')->getArguments()[0] ?? [];
        if (\is_array($dsns)) {
            $container->getDefinition(EmailPreviewController::class)->setArgument('$mailerDsns', $dsns);
        }
    }
}
