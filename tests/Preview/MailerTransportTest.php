<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Preview;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;
use Typefoundry\Letterpress\Preview\EmailPreviewController;
use Typefoundry\Letterpress\Twig\EmailRendererBuilder;
use Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection\MailerTransportPass;
use Typefoundry\LetterpressDevBundle\Infrastructure\Preview\TwigPreviewEngine;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\UrlGenerator;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\WelcomeEmail;

/**
 * The send of the preview with a mailer that sends nowhere (MAILER_DSN=null://null): an error, not "sent".
 */
final class MailerTransportTest extends TestCase
{
    public function testThePassGivesTheTransportsToThePreview(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('mailer.transports', new Definition(\stdClass::class, [['main' => '%env(MAILER_DSN)%']]));
        $container->setDefinition(EmailPreviewController::class, new Definition(EmailPreviewController::class));

        (new MailerTransportPass())->process($container);

        self::assertSame(['main' => '%env(MAILER_DSN)%'], $container->getDefinition(EmailPreviewController::class)->getArgument('$mailerDsns'));
    }

    public function testANullTransportIsSaid(): void
    {
        $mailer = new class implements MailerInterface {
            public int $sent = 0;

            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                ++$this->sent;
            }
        };
        $send = static fn (array $dsns) => (new EmailPreviewController(new TwigPreviewEngine(EmailRendererBuilder::create()->addTemplatePath(\dirname(__DIR__).'/Bundle/Fixtures/templates')->build(), [WelcomeEmail::class]), new UrlGenerator(), mailer: $mailer, mailerDsns: $dsns))
            ->send(new Request(content: '{"to": "ann@example.com", "from": "shop@example.com"}'), EmailPreviewController::id(WelcomeEmail::class));

        $response = $send(['main' => 'null://null']);
        self::assertSame(400, $response->getStatusCode());
        self::assertStringContainsString('sends nowhere (null://null)', (string) json_decode((string) $response->getContent(), true)['error']);
        self::assertSame(0, $mailer->sent);

        // A real transport, or one of several: sent
        self::assertSame(200, $send(['main' => 'null://null', 'mailpit' => 'smtp://localhost:1025'])->getStatusCode());
        self::assertSame(1, $mailer->sent);
    }
}
