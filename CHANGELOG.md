# CHANGELOG

## 1.3.2

-   The skill `letterpress-emails`: the class of the email picks the blocks of each user, `new WeeklyEmail($user)`

## 1.3.1

-   The skill `letterpress-emails` knows Letterpress 1.2.8, which is required now: different blocks for each user, any CSS
    in the rules of the names of the components, `.Button`, `.Section`

## 1.3.0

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
