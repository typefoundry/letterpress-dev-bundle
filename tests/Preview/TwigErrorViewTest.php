<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Preview;

use PHPUnit\Framework\TestCase;
use Typefoundry\Letterpress\Component\UnknownComponentException;
use Typefoundry\Letterpress\Twig\EmailRendererBuilder;
use Typefoundry\LetterpressDevBundle\Infrastructure\Preview\TwigErrorView;

final class TwigErrorViewTest extends TestCase
{
    public function testUnknownComponent(): void
    {
        $directory = sys_get_temp_dir().'/error-view-'.bin2hex(random_bytes(4));
        mkdir($directory);
        file_put_contents($directory.'/broken.html.twig', "<Html>\n<Body>\n<p>Hi</p>\n<Buton href=\"https://example.com\">Go</Buton>\n</Body>\n</Html>\n");

        try {
            EmailRendererBuilder::create()->addTemplatePath($directory)->setCacheDirectory($directory.'/cache')->build()->render('broken.html.twig', [], \Typefoundry\Letterpress\TemplateSyntax::NONE);
            self::fail('No exception');
        } catch (\Throwable $exception) {
            $view = TwigErrorView::create($exception, $directory);
        } finally {
            exec('rm -rf '.escapeshellarg($directory));
        }

        self::assertSame('UnknownComponentException', $view['shortClass']);
        self::assertStringStartsWith('Unknown e-mail component <Buton>', $view['message']);
        self::assertStringNotContainsString('Did you mean', $view['message']);
        self::assertSame(['Button'], $view['suggestions']);

        self::assertNotNull($view['source']);
        self::assertSame('broken.html.twig', $view['source']['path']);
        self::assertSame(4, $view['source']['line']);
        $error = array_values(array_filter($view['source']['lines'], static fn (array $line): bool => $line['error']));
        self::assertSame(4, $error[0]['number']);
        self::assertStringContainsString('<span class="t-tag">Buton</span>', $error[0]['html']);

        // The frames of the compiled templates are the lines of their templates
        $templates = array_filter($view['frames'], static fn (array $frame): bool => 'template' === $frame['kind']);
        self::assertNotEmpty($templates);
        self::assertStringStartsWith('broken.html.twig:', array_values($templates)[0]['template']);
        self::assertStringContainsString('<code>&lt;Buton&gt;</code>', $view['messageHtml']);
    }

    public function testSuggestions(): void
    {
        self::assertSame(['Button'], UnknownComponentException::suggest('Buton', ['Button', 'Text', 'Hero:Centered']));
        self::assertSame(['Hero:Centered'], UnknownComponentException::suggest('hero:centred', ['Button', 'Hero:Centered']));
        self::assertSame([], UnknownComponentException::suggest('Xyzzy', ['Button', 'Text']));
    }
}
