---
name: letterpress-emails
description: Build, restyle, preview and test HTML emails in Symfony with Letterpress, Twig components such as <Html>, <Container>, <Row> and <Button>. Use when creating or changing a TemplatedEmail, a class with AsEmail, an email template in templates/emails or the email theme, or when an email looks broken in Outlook, Gmail or dark mode.
license: MIT
---

# Emails with Letterpress

The markup is components, the look is CSS. Letterpress turns them into the tables and inline styles mail clients need:
never write those by hand.

## Workflow

1. Look at what the project has: `config/packages/letterpress.yaml`, the theme it names, `templates/emails` and
   `templates/emails/components`. Reuse its classes and components.
2. Write the template, and the class with `previewProps()`.
3. Run `bin/console letterpress:lint templates/emails`: it finds tags left open. `lint:twig` does not know the components.
4. Render the email in a test with `assertEmailHasNoWarnings`: it finds CSS and props that do not work in emails.
5. Tell the user to look at it at `/_email`, in the `dev` environment.

Do not send a real email to check your work.

## A Complete Email

The configuration:

```yaml
# config/packages/letterpress.yaml
letterpress:
    themes:
        app:
            default: true
            css: '%kernel.project_dir%/templates/emails/themes/app.css'
    twig_extensions:
        - twig.extension.trans      # |trans
        - twig.extension.routing    # url(), path()
```

The theme, the look of all the emails:

```css
/* templates/emails/themes/app.css */
@theme {
    --color-primary: #4f46e5;
    --color-background: #f4f4f5;
    --color-surface: #ffffff;
}
@media (prefers-color-scheme: dark) {
    @theme { --color-primary: #818cf8; --color-background: #09090b; --color-surface: #18181b; }
}
.page { padding: 40px 16px; background-color: var(--color-background); }
.sheet { gap: 24px; padding: 32px; background-color: var(--color-surface); border-radius: 12px; }
.lines { gap: 8px; }
.price { width: 120px; text-align: right; }
.muted { color: var(--color-muted); }
@media (max-width: 600px) { .sheet { padding: 24px 16px !important; } }
```

A component of the project, for what the emails share:

```twig
{# templates/emails/components/OrderLine.html.twig #}
{% props title, price %}
<Row nostack>
    <Column><Text>{{ title }}</Text></Column>
    <Column class="price"><Text>{{ price }}</Text></Column>
</Row>
```

The template:

```twig
{# templates/emails/order_paid.html.twig #}
<Html>
    <Body class="page">
        <Preview>We are packing your order</Preview>
        <Container class="sheet">
            <Heading>Thank you, {{ name }}!</Heading>
            <Section class="lines">
                {% for item in items %}
                    <OrderLine :title="item.title" :price="item.price" />
                {% endfor %}
            </Section>
            <Button :href="url">View the order</Button>
            <Text size="sm" class="muted">Questions? Reply to this email.</Text>
        </Container>
    </Body>
</Html>
```

The class is the data. Its public properties are the variables of the template, `previewProps()` returns the arguments of
the constructor, for the preview:

```php
// src/Email/OrderPaidEmail.php
namespace App\Email;

use Typefoundry\Letterpress\Email\AsEmail;
use Typefoundry\Letterpress\Email\EmailPreviewInterface;

#[AsEmail(template: 'emails/order_paid.html.twig')]
final readonly class OrderPaidEmail implements EmailPreviewInterface
{
    /** @param list<array{title: string, price: string}> $items */
    public function __construct(public string $name, public array $items, public string $url) {}

    public function getSubject(): string
    {
        return 'Your order is paid';
    }

    public static function previewProps(): array
    {
        return [
            'name' => 'Ann',
            'items' => [['title' => 'Linen shirt', 'price' => '$49'], ['title' => 'Wool scarf', 'price' => '$29']],
            'url' => 'https://example.com/orders/1',
        ];
    }
}
```

With Symfony Mailer there is nothing to render: a `TemplatedEmail` with
`->htmlTemplate('emails/order_paid.html.twig')->context([...])` is built by Letterpress, with its text version. Without
the Mailer, inject `Typefoundry\Letterpress\Twig\EmailRenderer`.

The test:

```php
// tests/Email/OrderPaidEmailTest.php
namespace App\Tests\Email;

use App\Email\OrderPaidEmail;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Typefoundry\Letterpress\Infrastructure\Testing\EmailAssertions;
use Typefoundry\Letterpress\Twig\EmailRenderer;

final class OrderPaidEmailTest extends KernelTestCase
{
    use EmailAssertions;

    public function testTheEmail(): void
    {
        $email = self::getContainer()->get(EmailRenderer::class)->renderHtmlAndText(new OrderPaidEmail(...OrderPaidEmail::previewProps()));

        self::assertEmailContainsText($email, 'Thank you, Ann!');
        self::assertEmailHasLink($email, 'https://example.com/orders/1');
        self::assertEmailHasNoWarnings($email);
    }
}
```

## Rules

- **Use only the tags** of [components.md](references/components.md) and of the project. `<twig:Button>` is the same as
  `<Button>`: keep to the one the project has. A list is plain `<ul>` and `<li>`.
- **No `<table>` for the layout.** Columns are `<Row>` with `<Column>`, not `flex` or `grid`. `<Table>` is for data.
- **The look is a class**, never `style="…"` or `padding="…"` on a component. Its CSS goes to the theme, or to a `<Style>`
  in the `<Head>` when one email needs it.
- **Space between blocks is the `gap`** of the box around them, not margins.
- **Phones are `@media (max-width: 600px)`**, always with `!important`.
- **Colors are `var(--color-…)`** of the theme: they have their dark version. A hex color needs one of its own.
- **A colon is a Twig expression**: `:href="url('order', {id: id})"`, but `href="https://example.com/{{ id }}"`.
- **Links and images are absolute URLs**: `url()`, not `path()`. An image has an `alt`; PNG or JPG, not SVG.
- **A filter or a function of the application** needs its Twig extension in `twig_extensions`.
- `[[Name]]` is for a mail service that fills it in later, with `<Html syntax="…">`. With the Mailer write `{{ name }}`.

## References

Read the one you need, not all of them:

- [references/components.md](references/components.md): every tag, the CSS of the boxes, dark mode, Tailwind, common mistakes
- `references/components/<Name>.md`: the props and the examples of one tag, such as
  [Button](references/components/Button.md), [Row](references/components/Row.md) or [Img](references/components/Img.md)
- [references/index.md](references/index.md): the theme, your own components, sending, substitutions, the preview, the
  tests, the configuration
