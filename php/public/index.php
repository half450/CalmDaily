<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use DI\Bridge\Slim\Bridge;

require dirname(__DIR__) . '/vendor/autoload.php';

$phpRoot = dirname(__DIR__);

$dotenv = Dotenv\Dotenv::createImmutable($phpRoot);
$dotenv->safeLoad();

\CalmDaily\Support\QueryRoute::applyToGlobals();

date_default_timezone_set('Asia/Shanghai');

$containerBuilder = new ContainerBuilder();
$containerBuilder->addDefinitions($phpRoot . '/config/dependencies.php');
$container = $containerBuilder->build();

$app = Bridge::create($container);

$settings = $container->get('settings');
$basePath = (string) ($settings['app']['base_path'] ?? '');
if ($basePath === '') {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $detected = str_replace('\\', '/', dirname($scriptName));
    if ($detected !== '/' && $detected !== '.') {
        if (str_ends_with($detected, '/public')) {
            $detected = substr($detected, 0, -strlen('/public'));
        }
        $basePath = rtrim($detected, '/');
    }
}
if ($basePath !== '' && $basePath !== '/') {
    $app->setBasePath($basePath);
}

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(
    ($settings['app']['env'] ?? 'local') !== 'production',
    true,
    true
);

(require $phpRoot . '/config/routes.php')($app);

$uploadDir = (string) $settings['app']['upload_dir'];
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0750, true);
}

$app->run();
