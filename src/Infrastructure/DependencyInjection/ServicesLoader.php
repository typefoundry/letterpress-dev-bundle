<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\DependencyInjection;

use Symfony\Bridge\Twig\Command\LintCommand;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Typefoundry\Letterpress\Infrastructure\Compatibility\CanIEmail;
use Typefoundry\Letterpress\Inspection\Compatibility\CompatibilityChecker;
use Typefoundry\Letterpress\Preview\EmailPreviewController;
use Typefoundry\Letterpress\Preview\ExportCommand;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\Letterpress\Twig\Ide\WebTypesGenerator;
use Typefoundry\LetterpressBundle\LetterpressBundle;
use Typefoundry\LetterpressDevBundle\Infrastructure\Command\WebTypesCommand;
use Typefoundry\LetterpressDevBundle\Infrastructure\DataCollector\LetterpressDataCollector;
use Typefoundry\LetterpressDevBundle\Infrastructure\Preview\TwigPreviewEngine;
use Typefoundry\LetterpressDevBundle\LetterpressDevBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * The services of the bundle: the commands, the preview, the panel of the profiler. The renderer, its Twig and the
 * themes are the services of LetterpressBundle: the preview shows what the application sends.
 *
 * The $emails of each are given by EmailListPass.
 *
 * @internal
 */
final class ServicesLoader
{
    /**
     * @param array{emails: list<class-string>, locales: list<string>, inbox_clients: list<string>, compatibility_clients: list<string>} $config
     */
    public static function load(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->setParameter(EmailListPass::CONFIGURED_PARAMETER, $config['emails']);
        $services = $container->services();

        // The components for PhpStorm: bin/console letterpress:web-types
        $services->set('letterpress_dev.web_types_generator', WebTypesGenerator::class)
            ->args([
                service(LetterpressBundle::REGISTRY_ID),
                service(LetterpressBundle::COMPONENT_CONTEXT_FACTORY_ID),
                service(LetterpressBundle::TWIG_LOADER_ID),
                param(LetterpressBundle::TAG_PREFIXES_PARAMETER),
                service(LetterpressBundle::THEMES_ID),
            ]);
        $services->set(LetterpressDevBundle::WEB_TYPES_COMMAND_ID, WebTypesCommand::class)
            ->args([service('letterpress_dev.web_types_generator'), '%kernel.project_dir%'])
            ->tag('console.command');

        // bin/console letterpress:lint templates/emails: lint:twig with the Twig of the e-mails, the one of the application
        // knows neither {% props %} nor the tags of the components
        if (class_exists(LintCommand::class)) {
            $services->set(LetterpressDevBundle::LINT_COMMAND_ID, LintCommand::class)
                ->args([service(LetterpressBundle::TWIG_ID)])
                ->call('setName', ['letterpress:lint'])
                ->tag('console.command', ['command' => 'letterpress:lint', 'description' => 'Lints the templates of the e-mails, their components too']);
        }

        // The e-mails of the preview and of the export, and how they are built
        $services->set(TwigPreviewEngine::class)
            ->args([
                '$renderer' => service(EmailRenderer::class),
                '$emails' => [],
                '$templateEmails' => service(LetterpressBundle::TEMPLATE_EMAILS_ID),
                '$translator' => service('translator')->nullOnInvalid(),
            ]);

        // bin/console letterpress:export: the e-mails as static HTML
        $services->set(LetterpressDevBundle::EXPORT_COMMAND_ID, ExportCommand::class)
            ->args([
                '$engine' => service(TwigPreviewEngine::class),
                '$projectDirectory' => '%kernel.project_dir%',
            ])
            ->tag('console.command');

        $services->set(EmailPreviewController::class)
            ->args([
                '$engine' => service(TwigPreviewEngine::class),
                '$urlGenerator' => service('router'),
                '$profiler' => service('profiler')->nullOnInvalid(),
                // A test send from the preview, with the mailer of the application
                '$mailer' => service('mailer.mailer')->nullOnInvalid(),
                '$compatibility' => inline_service(CompatibilityChecker::class)->args([inline_service(CanIEmail::class), $config['compatibility_clients']]),
                '$projectDirectory' => '%kernel.project_dir%',
                // The files of an error open in the IDE: framework.ide
                '$fileLinkFormatter' => service('debug.file_link_formatter')->nullOnInvalid(),
                // The switch of the languages: the translator, locales or framework.enabled_locales
                '$translator' => service('translator')->nullOnInvalid(),
                '$locales' => [] !== $config['locales'] ? $config['locales'] : ($builder->hasParameter('kernel.enabled_locales') ? '%kernel.enabled_locales%' : []),
                '$inboxClients' => array_values(array_unique($config['inbox_clients'])),
            ])
            ->tag('controller.service_arguments')
            ->public();

        // The e-mails on the web debug toolbar, a link to the preview: used only with WebProfilerBundle
        $services->set(LetterpressDataCollector::class)
            ->args(['$urlGenerator' => service('router'), '$emails' => []])
            ->tag('data_collector', [
                'id' => LetterpressDataCollector::NAME,
                'template' => '@LetterpressDev/Collector/letterpress.html.twig',
                'priority' => 245,
            ]);
    }
}
