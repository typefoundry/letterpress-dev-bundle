<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Bundle;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Profiler\FileProfilerStorage;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Typefoundry\Letterpress\Preview\EmailPreviewController;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\Letterpress\Twig\EmailRendererBuilder;
use Typefoundry\LetterpressBundle\LetterpressBundle;
use Typefoundry\LetterpressDevBundle\Infrastructure\DataCollector\LetterpressDataCollector;
use Typefoundry\LetterpressDevBundle\Infrastructure\Preview\TwigPreviewEngine;
use Typefoundry\LetterpressDevBundle\LetterpressDevBundle;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\ThumbnailEmail;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\UrlGenerator;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\WelcomeEmail;

final class LetterpressDevBundleTest extends TestCase
{
    public function testLintKnowsTheComponents(): void
    {
        $command = $this->container()->get('test.lint');
        self::assertInstanceOf(\Symfony\Bridge\Twig\Command\LintCommand::class, $command);
        self::assertSame('letterpress:lint', $command->getName());

        $file = (string) tempnam(sys_get_temp_dir(), 'lint');
        $lint = static function (string $template) use ($command, $file): array {
            file_put_contents($file, $template);
            $tester = new \Symfony\Component\Console\Tester\CommandTester($command);

            return [$tester->execute(['filename' => [$file], '--format' => 'txt']), $tester->getDisplay()];
        };
        try {
            self::assertSame(0, $lint("{% props title = null %}\n<Section><Text>{{ title }}</Text></Section>")[0]);
            [$code, $display] = $lint('<Section><Text>a</Section>');
            self::assertSame(1, $code);
            self::assertStringContainsString('Expected closing tag "</Text>"', $display);
        } finally {
            unlink($file);
        }
    }

    public function testPreview(): void
    {
        $container = $this->container();

        // The e-mail class is found by its #[AsEmail] and is not a service
        self::assertFalse($container->has(WelcomeEmail::class));

        $controller = $container->get(EmailPreviewController::class);
        self::assertInstanceOf(EmailPreviewController::class, $controller);

        $index = (string) $controller->index()->getContent();
        self::assertStringContainsString('WelcomeEmail', $index);

        $id = str_replace('\\', '.', WelcomeEmail::class);
        $page = (string) $controller->email(new Request(['view' => 'text']), $id)->getContent();
        self::assertStringContainsString('Welcome, Ann', $page);
        self::assertStringContainsString('data-syntax="simple"', $page);
        // The text version with the substitutions
        self::assertStringContainsString('Hello, Ann {{Name}}!', $page);
        self::assertStringContainsString('Unsubscribe ({{UnsubscribeUrl}})', $page);

        self::assertStringContainsString('{{UnsubscribeUrl}}', (string) $controller->html(new Request(), $id)->getContent());
    }

    public function testInboxClients(): void
    {
        $controller = $this->container(config: ['inbox_clients' => ['ios_mail', 'mailru_web']])->get(EmailPreviewController::class);
        self::assertInstanceOf(EmailPreviewController::class, $controller);
        self::assertSame(['ios_mail', 'mailru_web'], (new \ReflectionProperty($controller, 'inboxClients'))->getValue($controller));

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('No mail client "outlok_web" for the Inbox view (did you mean "outlook_web"?)');
        $this->container(config: ['inbox_clients' => ['outlok_web']]);
    }

    public function testTemplateEnginesOfAsReceived(): void
    {
        $controller = $this->container()->get(EmailPreviewController::class);
        self::assertInstanceOf(EmailPreviewController::class, $controller);

        // In the package: the preview fills Liquid and Velocity offline
        foreach (['liquid.min.js' => 'liquidjs', 'velocity.min.js' => 'render'] as $file => $needle) {
            $response = $controller->asset($file);
            self::assertSame('text/javascript; charset=UTF-8', $response->headers->get('Content-Type'));
            self::assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
            self::assertStringContainsString($needle, (string) $response->getContent());
        }

        $this->expectException(NotFoundHttpException::class);
        $controller->asset('../../composer.json');
    }

    public function testPreviewFrameIsNotProfiled(): void
    {
        $renderer = $this->container()->get(EmailRenderer::class);
        self::assertInstanceOf(EmailRenderer::class, $renderer);
        $profiler = new Profiler(new FileProfilerStorage('file:'.sys_get_temp_dir().'/letterpress-profiler-'.bin2hex(random_bytes(4))));
        $controller = new EmailPreviewController(new TwigPreviewEngine($renderer, [WelcomeEmail::class]), new UrlGenerator(), $profiler);

        // The page of the preview is an application of its own: the web debug toolbar would cover its panel…
        $controller->index();
        self::assertFalse($profiler->isEnabled());

        // …and the e-mail in its frame does not get it either
        $profiler->enable();
        $controller->html(new Request(), EmailPreviewController::id(WelcomeEmail::class));
        self::assertFalse($profiler->isEnabled());
    }

    public function testThumbnailIsLight(): void
    {
        $renderer = EmailRendererBuilder::create()->addTemplatePath(__DIR__.'/Fixtures/templates')->build();
        $controller = new EmailPreviewController(new TwigPreviewEngine($renderer, [ThumbnailEmail::class]), new UrlGenerator());
        $id = EmailPreviewController::id(ThumbnailEmail::class);

        $full = (string) $controller->html(new Request(), $id)->getContent();
        self::assertStringContainsString(' src="https://a.test/a.png"', $full);
        self::assertStringContainsString('<!--[if mso]', $full);

        // The card asks for the images it shows; the text stays as it is
        $thumbnail = $controller->html(new Request(['thumb' => 1]), $id);
        $html = (string) $thumbnail->getContent();
        self::assertStringContainsString(' data-src="https://a.test/a.png"', $html);
        self::assertStringNotContainsString(' src="', $html);
        self::assertStringContainsString('alt="a > b src=1"', html_entity_decode($html));
        self::assertStringNotContainsString('<!--', $html);

        // Not changed: the browser has it
        $request = new Request(['thumb' => 1]);
        $request->headers->set('If-None-Match', (string) $thumbnail->getEtag());
        self::assertSame(304, $controller->html($request, $id)->getStatusCode());
    }

    public function testDataCollector(): void
    {
        $collector = new LetterpressDataCollector(new UrlGenerator(), [WelcomeEmail::class]);
        $collector->collect(new Request(), new Response());

        self::assertSame('letterpress', $collector->getName());
        self::assertSame('/'.EmailPreviewController::ROUTE_INDEX, $collector->getPreviewUrl());
        self::assertSame([[
            'class' => WelcomeEmail::class,
            'name' => 'WelcomeEmail',
            'namespace' => 'Typefoundry\\LetterpressDevBundle\\Tests\\Bundle\\Fixtures',
            'url' => '/'.EmailPreviewController::ROUTE_EMAIL.'?email='.urlencode(EmailPreviewController::id(WelcomeEmail::class)),
            'hasPreview' => true,
        ]], $collector->getEmails());
        self::assertSame(0, $collector->getWithoutPreviewCount());

        $collector->reset();
        self::assertSame([], $collector->getEmails());
    }

    public function testTheEmailsFoundAndTheConfiguredOnesInAnyOrderOfTheBundles(): void
    {
        foreach ([[new LetterpressBundle(), new LetterpressDevBundle()], [new LetterpressDevBundle(), new LetterpressBundle()]] as $bundles) {
            $controller = $this->container(['emails' => [ThumbnailEmail::class]], $bundles)->get(EmailPreviewController::class);
            self::assertInstanceOf(EmailPreviewController::class, $controller);
            $engine = (new \ReflectionProperty($controller, 'engine'))->getValue($controller);

            self::assertSame([ThumbnailEmail::class, WelcomeEmail::class], $engine->emails());
        }
    }

    public function testWithoutLetterpressBundle(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('LetterpressDevBundle needs LetterpressBundle');

        $this->container(bundles: [new LetterpressDevBundle()]);
    }

    /**
     * @param array<string, mixed>                              $config  of letterpress_dev
     * @param list<LetterpressBundle|LetterpressDevBundle>|null $bundles in the order of config/bundles.php
     */
    private function container(array $config = [], ?array $bundles = null): ContainerBuilder
    {
        $cacheDirectory = sys_get_temp_dir().'/letterpress-dev-bundle-test-'.bin2hex(random_bytes(4));
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.cache_dir' => $cacheDirectory,
            'kernel.build_dir' => $cacheDirectory,
            'kernel.debug' => true,
            'kernel.environment' => 'test',
            'kernel.project_dir' => __DIR__,
            'kernel.bundles' => [],
            'kernel.bundles_metadata' => [],
        ]));
        foreach ($bundles ?? [new LetterpressBundle(), new LetterpressDevBundle()] as $bundle) {
            $extension = $bundle->getContainerExtension();
            self::assertNotNull($extension);
            $container->registerExtension($extension);
            $bundle->build($container);
            $container->loadFromExtension($extension->getAlias(), $bundle instanceof LetterpressDevBundle ? $config : ['paths' => [__DIR__.'/Fixtures/templates' => null]]);
        }
        $container->register('router', UrlGenerator::class);
        // As the resource loading of an application makes it: an autoconfigured definition
        $container->register(WelcomeEmail::class)->setAutoconfigured(true);
        if ($container->hasExtension('letterpress')) {
            // Private: only the console has it
            $container->setAlias('test.lint', LetterpressDevBundle::LINT_COMMAND_ID)->setPublic(true);
        }

        $container->compile();

        return $container;
    }
}
