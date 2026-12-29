<?php

declare(strict_types=1);

use CalmDaily\Controller\Admin\DashboardController;
use CalmDaily\Controller\Admin\LoginController;
use CalmDaily\Controller\Admin\LogoutController;
use CalmDaily\Controller\Admin\ParseLiveController;
use CalmDaily\Controller\Api\InterestController;
use CalmDaily\Controller\Api\SiteController;
use CalmDaily\Middleware\CsrfMiddleware;
use CalmDaily\Middleware\RequireAdminMiddleware;
use CalmDaily\Middleware\SessionMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return static function (App $app): void {
    $app->add(SessionMiddleware::class);

    $app->get('/api/site', [SiteController::class, 'show']);
    $app->get('/api/interest', [InterestController::class, 'scores']);
    $app->post('/api/interest/click', [InterestController::class, 'click']);

    $app->map(['GET', 'POST'], '/admin/login', [LoginController::class, 'handle']);
    $app->get('/admin/logout', [LogoutController::class, 'handle']);

    $app->group('/admin', function (RouteCollectorProxy $group): void {
        $group->map(['GET', 'POST'], '', [DashboardController::class, 'handle']);
        $group->post('/parse-live', [ParseLiveController::class, 'handle'])
            ->add(CsrfMiddleware::class);
    })->add(RequireAdminMiddleware::class);
};
