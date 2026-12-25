<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\Preview;

use Symfony\Contracts\Translation\TranslatorInterface;
use Typefoundry\Letterpress\Email\EmailMetadata;
use Typefoundry\Letterpress\Email\EmailPreview;
use Typefoundry\Letterpress\Preview\TagTracingEngine;
use Typefoundry\Letterpress\RenderedEmail;
use Typefoundry\Letterpress\Theme\Themes;
use Typefoundry\Letterpress\Twig\EmailComponentExtension;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\Letterpress\Twig\TemplateEmailFinder;

/**
 * The e-mails of a Symfony application for the preview: the classes with #[AsEmail], then the templates alone, found by
 * their syntax; built by the renderer of LetterpressBundle.
 */
final readonly class TwigPreviewEngine implements TagTracingEngine
{
    /**
     * @param list<class-string>       $emails     the classes with #[AsEmail], collected by EmailListPass
     * @param TranslatorInterface|null $translator for getSubject(?TranslatorInterface $translator = null)
     */
    public function __construct(
        private EmailRenderer $renderer,
        private array $emails = [],
        private ?TemplateEmailFinder $templateEmails = null,
        private ?object $translator = null,
    ) {
    }

    public function language(): string
    {
        return 'twig';
    }

    public function help(): string
    {
        return 'Put an e-mail class with <code>#[AsEmail]</code> into a directory with <code>autoconfigure: true</code>, or start a template with <code>&lt;Html&gt;</code>.';
    }

    public function emails(): array
    {
        return [...$this->emails, ...$this->templateEmails?->ids() ?? []];
    }

    public function hasPreview(string $email): bool
    {
        return EmailPreview::has($email);
    }

    public function folder(string $email): ?string
    {
        try {
            return EmailMetadata::ofClass($email)->folder();
        } catch (\Throwable) {
            return null;
        }
    }

    public function create(string $email, ?string $scenario = null): object
    {
        return EmailPreview::create($email, $scenario);
    }

    public function template(object $email): string
    {
        return EmailMetadata::of($email)->template;
    }

    public function subject(object $email): ?string
    {
        if (!method_exists($email, 'getSubject')) {
            return null;
        }
        // getSubject(?TranslatorInterface $translator = null): the subject in the language of the switch
        $parameters = (new \ReflectionMethod($email, 'getSubject'))->getParameters();
        if ([] !== $parameters && $this->translator instanceof TranslatorInterface && ($type = $parameters[0]->getType()) instanceof \ReflectionNamedType && is_a(TranslatorInterface::class, $type->getName(), true)) {
            return (string) $email->getSubject($this->translator);
        }

        return (string) $email->getSubject();
    }

    public function render(object $email, ?string $theme = null): RenderedEmail
    {
        return $this->renderer->renderHtmlAndText($email, theme: $theme);
    }

    public function renderTraced(object $email, ?string $theme = null): RenderedEmail
    {
        return $this->renderer->getTwig()->getExtension(EmailComponentExtension::class)->getTagTrace()->during(fn (): RenderedEmail => $this->render($email, $theme));
    }

    public function themes(): Themes
    {
        return $this->renderer->getTwig()->getExtension(EmailComponentExtension::class)->getThemes();
    }

    public function source(string $template): array
    {
        $source = $this->renderer->getTwig()->getLoader()->getSourceContext($template);
        $path = $source->getPath() ?: null;

        // The file as it is written: the code of the source is after <twig:...> is rewritten
        return ['name' => $source->getName(), 'path' => $path, 'code' => null !== $path && is_file($path) ? (string) file_get_contents($path) : $source->getCode()];
    }

    public function errorView(\Throwable $exception, ?string $projectDirectory, ?object $fileLinkFormatter): array
    {
        return TwigErrorView::create($exception, $projectDirectory, $fileLinkFormatter);
    }
}
