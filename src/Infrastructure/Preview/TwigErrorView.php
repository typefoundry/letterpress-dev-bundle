<?php

namespace Typefoundry\LetterpressDevBundle\Infrastructure\Preview;

use Twig\Error\Error as TwigError;
use Typefoundry\Letterpress\Preview\ErrorView;

/**
 * ErrorView of an exception of a Twig template.
 *
 * @internal
 */
final class TwigErrorView
{
    /**
     * @return array<string, mixed>
     */
    public static function create(\Throwable $exception, ?string $projectDirectory = null, ?object $fileLinkFormatter = null): array
    {
        // The Twig error knows the template and the line; the cause under it knows what is wrong
        $chain = [];
        for ($current = $exception; null !== $current; $current = $current->getPrevious()) {
            $chain[] = $current;
        }
        $twigError = null;
        foreach ($chain as $current) {
            if ($current instanceof TwigError && null !== $current->getSourceContext()) {
                $twigError = $current;
                break;
            }
        }
        $cause = $chain[\count($chain) - 1];
        // "An exception has been thrown during the rendering": the cause is the error
        $main = $cause instanceof TwigError || null === $twigError ? ($twigError ?? $cause) : $cause;

        $message = $main instanceof TwigError ? $main->getRawMessage() : $main->getMessage();
        $source = null;
        if (null !== $twigError && $twigError->getTemplateLine() > 0) {
            $context = $twigError->getSourceContext();
            $path = $context?->getPath() ?: null;
            // The file as it is written: the code of the source is after <twig:...> is rewritten
            $code = null !== $path && is_file($path) ? (string) file_get_contents($path) : (string) $context?->getCode();
            $source = ['name' => (string) $context?->getName(), 'path' => $path, 'code' => $code, 'line' => $twigError->getTemplateLine()];
        }

        return ErrorView::create($exception, $main, $message, 'twig', $source, self::hints($main, $message), self::templateFrame(...), $projectDirectory, $fileLinkFormatter);
    }

    /**
     * A place in a compiled template: in a method of a __TwigTemplate_ class.
     *
     * @param array<string, mixed> $call
     *
     * @return array{template: string, function: string}|null
     */
    private static function templateFrame(array $call, ?string $file, ?int $line): ?array
    {
        $template = null !== $file && str_starts_with($call['class'] ?? '', '__TwigTemplate_') ? self::compiledTemplate($file, $line) : null;
        if (null === $template) {
            return null;
        }
        $method = (string) $call['function'];

        return ['template' => $template, 'function' => match (true) {
            str_starts_with($method, 'block_') => '{% block '.substr($method, 6).' %}',
            'doDisplay' === $method => 'the template',
            'doGetParent' === $method => '{% extends %}',
            str_starts_with($method, 'macro_') => '{% macro '.substr($method, 6).' %}',
            default => '{% … %}',
        }];
    }

    /**
     * A compiled template of the cache → "errors/order.html.twig:5", by its debug info.
     */
    private static function compiledTemplate(string $file, ?int $line): ?string
    {
        if (!is_file($file)) {
            return null;
        }
        $php = (string) file_get_contents($file);
        if (1 !== preg_match('#/\* (.+?) \*/\nclass __TwigTemplate_#', $php, $name)) {
            return null;
        }
        $templateLine = null;
        if (null !== $line && 1 === preg_match('/function getDebugInfo\(\): array\s*\{\s*return array \((.*?)\);/s', $php, $debug)) {
            preg_match_all('/(\d+) => (\d+)/', $debug[1], $pairs, \PREG_SET_ORDER);
            // The line of the template of the last PHP line at or before it
            $best = -1;
            foreach ($pairs as [, $phpLine, $twigLine]) {
                if ((int) $phpLine <= $line && (int) $phpLine > $best) {
                    $best = (int) $phpLine;
                    $templateLine = (int) $twigLine;
                }
            }
        }

        return $name[1].(null !== $templateLine ? ':'.$templateLine : '');
    }

    /**
     * @return list<string>
     */
    private static function hints(\Throwable $exception, string $message): array
    {
        return match (true) {
            str_contains($message, 'Unable to find template') => ['Check the name of the template and the paths of letterpress.paths.'],
            1 === preg_match('/Variable "[^"]+" does not exist/', $message) && !str_contains($message, 'Pass "') => ['Pass it to render() or give it a default: {{ name ?? \'\' }}.'],
            str_contains($message, 'Unknown "') && $exception instanceof TwigError => ['A filter or a function of the application? Add its extension to letterpress.twig_extensions.'],
            default => [],
        };
    }
}
