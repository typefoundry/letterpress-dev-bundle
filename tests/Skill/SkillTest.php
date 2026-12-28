<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Skill;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Command\LintCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;
use Typefoundry\Letterpress\Email\EmailPreviewInterface;
use Typefoundry\Letterpress\Infrastructure\Testing\EmailAssertions;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\LetterpressBundle\LetterpressBundle;
use Typefoundry\LetterpressDevBundle\LetterpressDevBundle;
use Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures\UrlGenerator;

/**
 * The skill for the coding agents, installed by Symfony AI Mate: the email it teaches is written to an application, as an
 * agent does, and works.
 */
final class SkillTest extends TestCase
{
    use EmailAssertions;

    private const SKILL = __DIR__.'/../../skills/letterpress-emails';

    private string $application;

    protected function setUp(): void
    {
        $this->application = sys_get_temp_dir().'/letterpress-skill-'.bin2hex(random_bytes(4));
        // The first line of an example is the comment with its path
        preg_match_all('~^```\w+\n(?:/\*|//|\{#|#) ([\w./-]+)(?: \*/| #\})?\n(.*?)^```$~ms', self::read('SKILL.md'), $examples, \PREG_SET_ORDER);
        foreach ($examples as [, $path, $source]) {
            (new Filesystem())->dumpFile($this->application.'/'.$path, (str_ends_with($path, '.php') ? "<?php\n" : '').$source);
        }
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->application);
    }

    public function testTheEmail(): void
    {
        require_once $this->application.'/src/Email/OrderPaidEmail.php';
        $class = 'App\Email\OrderPaidEmail';
        self::assertTrue(is_subclass_of($class, EmailPreviewInterface::class));

        $renderer = $this->container()->get(EmailRenderer::class);
        self::assertInstanceOf(EmailRenderer::class, $renderer);
        $email = $renderer->renderHtmlAndText(self::email($class, $class::previewProps()));

        self::assertEmailContainsText($email, 'Thank you, Ann!');
        self::assertEmailContainsText($email, 'Wool scarf');
        self::assertEmailHasLink($email, 'https://example.com/orders/1');
        self::assertEmailHasNoWarnings($email);
        // The theme
        self::assertEmailHtmlContains($email, '#4f46e5');
    }

    public function testTheTestOfTheEmailIsValid(): void
    {
        exec(escapeshellarg(\PHP_BINARY).' -l '.escapeshellarg($this->application.'/tests/Email/OrderPaidEmailTest.php').' 2>&1', $output, $code);
        self::assertSame(0, $code, implode("\n", $output));
    }

    public function testLint(): void
    {
        $command = $this->container()->get('test.lint');
        self::assertInstanceOf(LintCommand::class, $command);
        $tester = new CommandTester($command);

        self::assertSame(0, $tester->execute(['filename' => [$this->application.'/templates/emails'], '--format' => 'txt']), $tester->getDisplay());
        self::assertStringContainsString('2 Twig files', $tester->getDisplay());
    }

    public function testMateFindsTheSkill(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['skills' => ['skills']], $composer['extra']['ai-mate']);
        self::assertFileExists(self::SKILL.'/SKILL.md');
    }

    public function testTheDescription(): void
    {
        self::assertSame(1, preg_match('/\A---\nname: (\S+)\ndescription: (.+)\n/', self::read('SKILL.md'), $match));
        self::assertSame(basename(self::SKILL), $match[1]);
        // The limit of agentskills.io
        self::assertLessThanOrEqual(1024, \strlen($match[2]));
        // YAML reads "a: b" as a map
        self::assertStringNotContainsString(': ', $match[2]);
    }

    public function testTheLinks(): void
    {
        $files = ['SKILL.md', ...array_map(static fn (string $file): string => substr($file, \strlen(self::SKILL) + 1), [...glob(self::SKILL.'/references/*.md') ?: [], ...glob(self::SKILL.'/references/components/*.md') ?: []])];
        self::assertGreaterThan(20, \count($files));
        foreach ($files as $file) {
            preg_match_all('~\]\((?!https?://|#)([^)#]+)~', self::read($file), $links);
            foreach ($links[1] as $link) {
                self::assertFileExists(self::SKILL.'/'.\dirname($file).'/'.$link, $file);
            }
            self::assertStringNotContainsString('```demo', self::read($file), $file);
        }
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.cache_dir' => $this->application.'/var/cache',
            'kernel.build_dir' => $this->application.'/var/cache',
            'kernel.debug' => true,
            'kernel.environment' => 'test',
            'kernel.project_dir' => $this->application,
            'kernel.bundles' => [],
            'kernel.bundles_metadata' => [],
        ]));
        foreach ([new LetterpressBundle(), new LetterpressDevBundle()] as $bundle) {
            $extension = $bundle->getContainerExtension();
            self::assertNotNull($extension);
            $container->registerExtension($extension);
            $bundle->build($container);
        }
        // The YAML of the skill, without the Twig extensions of the application
        $container->loadFromExtension('letterpress', [
            'paths' => [$this->application.'/templates' => null],
            'themes' => ['app' => ['default' => true, 'css' => '%kernel.project_dir%/templates/emails/themes/app.css']],
        ]);
        $container->loadFromExtension('letterpress_dev', []);
        $container->register('router', UrlGenerator::class);
        $container->setAlias('test.lint', LetterpressDevBundle::LINT_COMMAND_ID)->setPublic(true);
        $container->compile();

        return $container;
    }

    /**
     * @param array<string, mixed> $props
     */
    private static function email(string $class, array $props): object
    {
        return new $class(...$props);
    }

    private static function read(string $file): string
    {
        return (string) file_get_contents(self::SKILL.'/'.$file);
    }
}
