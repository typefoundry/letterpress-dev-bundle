<?php

namespace Typefoundry\LetterpressDevBundle\Tests\Bundle\Fixtures;

use Typefoundry\Letterpress\Email\AsEmail;
use Typefoundry\Letterpress\Email\EmailPreviewInterface;

/**
 * An e-mail with an image, for the cards of the index of the preview.
 */
#[AsEmail(template: 'thumbnail.html.twig')]
final readonly class ThumbnailEmail implements EmailPreviewInterface
{
    /**
     * @return array<string, mixed>
     */
    public static function previewProps(): array
    {
        return [];
    }
}
