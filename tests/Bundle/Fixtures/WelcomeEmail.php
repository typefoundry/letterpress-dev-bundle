<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures;

use Typefoundry\Letterpress\Email\AsEmail;
use Typefoundry\Letterpress\Email\EmailPreviewInterface;

#[AsEmail(template: 'welcome.html.twig')]
final readonly class WelcomeEmail implements EmailPreviewInterface
{
    public function __construct(
        public string $name,
    ) {
    }

    public function getSubject(): string
    {
        return 'Welcome, '.$this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public static function previewProps(): array
    {
        return ['name' => 'Ann'];
    }
}
