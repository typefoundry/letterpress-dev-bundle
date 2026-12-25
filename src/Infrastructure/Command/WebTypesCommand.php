<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Typefoundry\Letterpress\Twig\Ide\WebTypesGenerator;

/**
 * Writes the web-types of the e-mail components and adds them to the package.json of the project:
 * PhpStorm then completes <Button>, its props, and shows the description and the template of a component.
 */
#[AsCommand(name: 'letterpress:web-types', description: 'Writes the web-types of the e-mail components for PhpStorm')]
final class WebTypesCommand extends Command
{
    public function __construct(
        private readonly WebTypesGenerator $generator,
        private readonly string $projectDirectory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'The web-types file, relative to the project', 'letterpress.web-types.json')
            ->addOption('no-package-json', null, InputOption::VALUE_NONE, 'Do not add the file to package.json')
            ->addOption('ide-project', null, InputOption::VALUE_REQUIRED, 'The name of the project in the IDE: the class and the template in the description open in it; "" for no links (default: .idea/.name or the directory of the project)')
            ->addOption('bare-output', null, InputOption::VALUE_REQUIRED, 'The web-types of the tags without a prefix (<Button>), relative to the project; "" for none', 'letterpress.bare.web-types.json')
            ->setHelp(<<<'HELP'
                The <info>%command.name%</info> command describes the e-mail components for PhpStorm and the other
                JetBrains IDEs (https://github.com/JetBrains/web-types): the tags, their props, the description and
                the template of each component.

                In the description of a component, its class and its template are links that open them in the IDE
                (jetbrains://php-storm/navigate/...): <info>--ide-project</info> is the name of the project there.

                Run it again when you add a component. The IDE reads the file through the "web-types" key of
                package.json, which the command adds:

                  <info>php %command.full_name%</info>
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $file = $this->projectDirectory.'/'.ltrim((string) $input->getOption('output'), '/');
        $ideProject = $this->ideProject($input);
        $webTypes = $this->generator->generate(\dirname($file), ideProject: $ideProject);
        file_put_contents($file, json_encode($webTypes, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n");

        $elements = $webTypes['contributions']['html']['elements'];
        $io->success(\sprintf('%d components written to %s', \count($elements), $input->getOption('output')));

        if (!$input->getOption('no-package-json')) {
            $this->addToPackageJson('./'.ltrim((string) $input->getOption('output'), './'), $io);
        }

        // <Button> without a prefix: a file of its own, its element names are case-sensitive
        $bare = (string) $input->getOption('bare-output');
        if ('' !== $bare) {
            $bareFile = $this->projectDirectory.'/'.ltrim($bare, '/');
            file_put_contents($bareFile, json_encode($this->generator->generateBare(\dirname($bareFile), ideProject: $ideProject), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n");
            $io->success(\sprintf('The tags without a prefix (<Button>) written to %s', $bare));
            if (!$input->getOption('no-package-json')) {
                $this->addToPackageJson('./'.ltrim($bare, './'), $io);
            }
        }

        return Command::SUCCESS;
    }

    /**
     * The name of the project in the IDE: the one given in .idea/.name, the directory of the project otherwise.
     */
    private function ideProject(InputInterface $input): ?string
    {
        $project = $input->getOption('ide-project');
        if (null !== $project) {
            return '' !== $project ? (string) $project : null;
        }
        $name = $this->projectDirectory.'/.idea/.name';
        $name = is_file($name) ? trim((string) file_get_contents($name)) : '';

        return '' !== $name ? $name : basename($this->projectDirectory);
    }

    private function addToPackageJson(string $webTypesFile, SymfonyStyle $io): void
    {
        $packageJson = $this->projectDirectory.'/package.json';
        $package = is_file($packageJson)
            ? json_decode((string) file_get_contents($packageJson), true, flags: \JSON_THROW_ON_ERROR)
            : ['name' => basename($this->projectDirectory), 'private' => true];

        $files = (array) ($package['web-types'] ?? []);
        if (\in_array($webTypesFile, $files, true)) {
            return;
        }
        $files[] = $webTypesFile;
        $package['web-types'] = 1 === \count($files) ? $files[0] : $files;

        file_put_contents($packageJson, json_encode($package, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR)."\n");
        $io->note(\sprintf('Added "web-types": "%s" to package.json: PhpStorm reads the components from it.', $webTypesFile));
    }
}
