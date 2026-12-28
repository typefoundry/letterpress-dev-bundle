# Letterpress: the Dev Bundle

The tools to make the emails of [letterpress-bundle](https://github.com/typefoundry/letterpress-bundle), for the dev environment. Production does
not need it: the emails are the same without it.

> [!WARNING]
> **An independent open source package. Not affiliated with or endorsed by Symfony SAS or the Twig project.**

```bash
composer require --dev typefoundry/letterpress-dev-bundle
```

- `/_email`: every email on desktop and phone, in light and dark mode, as text and in the inbox, with its warnings, its
  Can I email compatibility and a test send.
- A panel of the emails in the Symfony profiler.
- `letterpress:export`, `letterpress:lint`, `letterpress:web-types`.
- A skill for the coding agents (Claude Code, Codex, Cursor…): [Symfony AI Mate](https://github.com/symfony/ai-mate)
  installs it with `vendor/bin/mate discover`. Without Mate: `npx skills add typefoundry/letterpress-dev-bundle`.

The documentation: [letterpress-twig-docs](https://typefoundry.github.io/letterpress-twig-docs/).

Flex enables the bundle for `dev` and `test`; without Flex, do it in `config/bundles.php`. Then import the routes of the
preview, one short file: see [The Dev Bundle](https://typefoundry.github.io/letterpress-twig-docs/#the-dev-bundle). Do not enable it in production: `/_email` has no access
control and sends test emails.

The page of the preview is in [letterpress-preview](https://github.com/typefoundry/letterpress-preview), the same for Laravel; Composer installs it.
