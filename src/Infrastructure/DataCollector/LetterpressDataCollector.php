<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\DataCollector;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Typefoundry\Letterpress\Email\EmailPreview;
use Typefoundry\Letterpress\Preview\EmailPreviewController;

/**
 * The e-mails of the application on the web debug toolbar: their number, a link to the preview (/_email) and to the
 * preview of each e-mail. Registered with the preview; used only when WebProfilerBundle is enabled.
 */
final class LetterpressDataCollector extends DataCollector
{
    public const NAME = 'letterpress';

    /**
     * @param list<class-string> $emails the classes with #[AsEmail], collected by EmailListPass
     */
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly array $emails = [],
    ) {
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        // null: the routes of the preview are not imported
        $previewUrl = $this->url(EmailPreviewController::ROUTE_INDEX, []);

        $emails = [];
        foreach ($this->emails as $class) {
            $emails[] = [
                'class' => $class,
                'name' => substr(strrchr('\\'.$class, '\\') ?: $class, 1),
                'namespace' => substr($class, 0, max(0, (int) strrpos($class, '\\'))),
                'url' => null === $previewUrl
                    ? null
                    : $this->url(EmailPreviewController::ROUTE_EMAIL, ['email' => EmailPreviewController::id($class)]),
                'hasPreview' => EmailPreview::has($class),
            ];
        }

        $this->data = ['previewUrl' => $previewUrl, 'emails' => $emails];
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function reset(): void
    {
        $this->data = [];
    }

    public function getPreviewUrl(): ?string
    {
        return $this->data['previewUrl'] ?? null;
    }

    /**
     * @return list<array{class: class-string, name: string, namespace: string, url: ?string, hasPreview: bool}>
     */
    public function getEmails(): array
    {
        return $this->data['emails'] ?? [];
    }

    /**
     * The e-mails without previewProps(): the preview shows them, but cannot render them.
     */
    public function getWithoutPreviewCount(): int
    {
        return \count(array_filter($this->getEmails(), static fn (array $email): bool => !$email['hasPreview']));
    }

    /**
     * @param array<string, string> $parameters
     */
    private function url(string $route, array $parameters): ?string
    {
        try {
            return $this->urlGenerator->generate($route, $parameters);
        } catch (RoutingException) {
            return null;
        }
    }
}
