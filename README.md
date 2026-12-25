# Letterpress: the Dev Bundle

The tools to make the emails of [letterpress-bundle](../letterpress-bundle), for the dev environment. Production does
not need it: the emails are the same without it.

> [!WARNING]
> **An independent open source package. Not affiliated with or endorsed by Symfony SAS or the Twig project.**
> It is not published on Packagist: install it from a local path repository only.

```bash
composer require --dev typefoundry/letterpress-dev-bundle
```

- `/_email`: every email on desktop and phone, in light and dark mode, as text and in the inbox, with its warnings, its
  Can I email compatibility and a test send.
- A panel of the emails in the Symfony profiler.
- `letterpress:export`, `letterpress:lint`, `letterpress:web-types`.

The documentation: [letterpress-twig-docs](../letterpress-twig-docs).

Without Flex, enable the bundle for `dev` and `test` and import the routes: see
[The Dev Bundle](../letterpress-twig-docs/index.md#the-dev-bundle). Do not enable it in production: `/_email` has no access
control and sends test emails.

The page of the preview is in [letterpress-preview](../letterpress-preview), the same for Laravel; Composer installs it.
