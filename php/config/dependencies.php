<?php

declare(strict_types=1);

use CalmDaily\Database\ConnectionFactory;
use CalmDaily\Database\Db;
use CalmDaily\Database\DbProvider;
use CalmDaily\Middleware\SessionMiddleware;
use CalmDaily\Service\AuthService;
use CalmDaily\Service\ConfigStore;
use CalmDaily\Service\InterestService;
use CalmDaily\Service\LiveApiService;
use CalmDaily\Service\PasswordHasher;
use CalmDaily\Service\SpecialNewsService;
use CalmDaily\Service\UploadService;
use CalmDaily\Support\AppPaths;
use CalmDaily\Support\Csrf;
use CalmDaily\Support\Sanitizer;
use CalmDaily\Support\View;
use Psr\Container\ContainerInterface;

return [
    'settings' => static function (): array {
        return require dirname(__DIR__) . '/config/settings.php';
    },

    AppPaths::class => static function (ContainerInterface $c): AppPaths {
        /** @var array $settings */
        $settings = $c->get('settings');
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
        return new AppPaths($basePath === '/' ? '' : $basePath);
    },

    SessionMiddleware::class => static function (ContainerInterface $c): SessionMiddleware {
        return new SessionMiddleware($c->get('settings'));
    },

    mysqli::class => static function (ContainerInterface $c): mysqli {
        /** @var array $settings */
        $settings = $c->get('settings');
        return ConnectionFactory::create($settings);
    },

    Db::class => static function (ContainerInterface $c): Db {
        /** @var array $settings */
        $settings = $c->get('settings');
        return new Db($c->get(mysqli::class), (string) $settings['db']['time_zone']);
    },

    Sanitizer::class => static fn (): Sanitizer => new Sanitizer(),

    PasswordHasher::class => static fn (): PasswordHasher => new PasswordHasher(),

    Csrf::class => static fn (): Csrf => new Csrf(),

    View::class => static function (ContainerInterface $c): View {
        /** @var array $settings */
        $settings = $c->get('settings');
        return new View((string) $settings['app']['templates_dir']);
    },

    UploadService::class => static function (ContainerInterface $c): UploadService {
        /** @var array $settings */
        $settings = $c->get('settings');
        return new UploadService((string) $settings['app']['upload_dir']);
    },

    LiveApiService::class => static function (ContainerInterface $c): LiveApiService {
        /** @var array $settings */
        $settings = $c->get('settings');
        return new LiveApiService(
            $c->get(Sanitizer::class),
            (string) $settings['cyol']['api_url'],
            (string) $settings['cyol']['token'],
            (string) $settings['cyol']['client_type'],
        );
    },

    SpecialNewsService::class => static function (ContainerInterface $c): SpecialNewsService {
        /** @var array $settings */
        $settings = $c->get('settings');
        $token = (string) $settings['cyol']['token'];
        if ($token === '') {
            $token = 'Ecmmu18epJdP89fIlvX';
        }
        return new SpecialNewsService(
            $token,
            (string) $settings['cyol']['client_type'],
        );
    },

    DbProvider::class => static function (ContainerInterface $c): DbProvider {
        return new DbProvider($c);
    },

    ConfigStore::class => static function (ContainerInterface $c): ConfigStore {
        return new ConfigStore(
            $c->get(DbProvider::class),
            $c->get(Sanitizer::class),
            $c->get(LiveApiService::class),
            $c->get(UploadService::class),
            $c->get(PasswordHasher::class),
        );
    },

    InterestService::class => static function (ContainerInterface $c): InterestService {
        return new InterestService($c->get(DbProvider::class));
    },

    AuthService::class => static function (ContainerInterface $c): AuthService {
        /** @var array $settings */
        $settings = $c->get('settings');
        return new AuthService(
            $c->get(ConfigStore::class),
            $c->get(PasswordHasher::class),
            $c->get(Sanitizer::class),
            (int) $settings['session']['login_max_attempts'],
            (int) $settings['session']['login_lockout_seconds'],
        );
    },
];
