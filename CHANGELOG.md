# CHANGELOG

## Unreleased

-   A skill for the coding agents, `letterpress-emails`: Symfony AI Mate installs it

## 1.2.0

-   Symfony 8

## 1.1.0

-   The tags of the template and the elements of the e-mail show each other in the preview

## 1.0.0

-   The package: the preview, the profiler panel and the commands, before in `typefoundry/letterpress-bundle`. Its changelog
    has their history and the steps to upgrade
-   The page of the preview and `letterpress:export` are in `typefoundry/letterpress-preview`, shared with Laravel: the classes
    are `Typefoundry\Letterpress\Preview\EmailPreviewController` and `ExportCommand`. The routes and the configuration are
    the same
-   The preview no longer shows the documentation (`/_email/docs`): it is a site of its own, built by `letterpress-twig-docs`
