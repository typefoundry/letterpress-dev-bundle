<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Typefoundry\Letterpress\Preview\ExportCommand;
use Typefoundry\Letterpress\Twig\EmailRendererBuilder;
use Typefoundry\LetterpressDevBundle\Infrastructure\Preview\TwigPreviewEngine;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\WelcomeEmail;

final class ExportCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/email-export-test-'.bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->directory));
    }

    public function testExport(): void
    {
        $renderer = EmailRendererBuilder::create()->addTemplatePath(\dirname(__DIR__).'/Bundle/Fixtures/templates')->build();
        $tester = new CommandTester(new ExportCommand(new TwigPreviewEngine($renderer, [WelcomeEmail::class, \stdClass::class]), $this->directory));

        self::assertSame(0, $tester->execute(['directory' => 'out']));
        self::assertFileExists($this->directory.'/out/WelcomeEmail.html');
        self::assertStringContainsString('Hello, Ann', (string) file_get_contents($this->directory.'/out/WelcomeEmail.html'));
        self::assertFileExists($this->directory.'/out/WelcomeEmail.txt');
        self::assertStringContainsString('skipped: no previewProps(), implement EmailPreviewInterface', $tester->getDisplay());

        self::assertSame(1, $tester->execute(['--only' => ['NoSuchEmail']]));
    }
}
