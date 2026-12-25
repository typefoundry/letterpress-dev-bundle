<?php

/**
 * The preview of the e-mails. Import it in the dev environment only:
 *
 *     # config/routes/letterpress_dev.yaml
 *     when@dev:
 *         _email_preview:
 *             resource: '@LetterpressDevBundle/config/routes/preview.php'
 *             prefix: /_email
 */

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Typefoundry\Letterpress\Preview\EmailPreviewController;

return static function (RoutingConfigurator $routes): void {
    $routes->add(EmailPreviewController::ROUTE_INDEX, '/')
        ->controller([EmailPreviewController::class, 'index'])
        ->methods(['GET']);

    $routes->add(EmailPreviewController::ROUTE_ASSET, '/assets/{file}')
        ->controller([EmailPreviewController::class, 'asset'])
        ->requirements(['file' => '[a-z]+\\.min\\.js'])
        ->methods(['GET']);

    $routes->add(EmailPreviewController::ROUTE_EMAIL, '/{email}')
        ->controller([EmailPreviewController::class, 'email'])
        ->requirements(['email' => '[A-Za-z0-9_.-]+'])
        ->methods(['GET']);

    $routes->add(EmailPreviewController::ROUTE_HTML, '/{email}/html')
        ->controller([EmailPreviewController::class, 'html'])
        ->requirements(['email' => '[A-Za-z0-9_.-]+'])
        ->methods(['GET']);

    $routes->add(EmailPreviewController::ROUTE_TEXT, '/{email}/text')
        ->controller([EmailPreviewController::class, 'text'])
        ->requirements(['email' => '[A-Za-z0-9_.-]+'])
        ->methods(['GET']);

    $routes->add(EmailPreviewController::ROUTE_STATUS, '/{email}/status')
        ->controller([EmailPreviewController::class, 'status'])
        ->requirements(['email' => '[A-Za-z0-9_.-]+'])
        ->methods(['GET']);

    $routes->add(EmailPreviewController::ROUTE_SEND, '/{email}/send')
        ->controller([EmailPreviewController::class, 'send'])
        ->requirements(['email' => '[A-Za-z0-9_.-]+'])
        ->methods(['POST']);
};
