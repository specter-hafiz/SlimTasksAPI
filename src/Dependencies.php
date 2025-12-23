<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\TodoController;
use App\Middleware\AuthMiddleware;
use App\Repositories\TodoRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\TodoService;
use MongoDB\Database;
use Psr\Container\ContainerInterface;

return [
    UserRepository::class => fn(ContainerInterface $c) => new UserRepository($c->get(Database::class)),
    TodoRepository::class => fn(ContainerInterface $c) => new TodoRepository($c->get(Database::class)),
    AuthService::class => function (ContainerInterface $c) {
        $settings = $c->get('settings');
        return new AuthService(
            $c->get(UserRepository::class),
            $settings['jwt']['secret'],
            $settings['jwt']['issuer'],
            $settings['jwt']['audience'],
            $settings['jwt']['ttl_seconds']
        );
    },
    TodoService::class => fn(ContainerInterface $c) => new TodoService($c->get(TodoRepository::class)),
    AuthController::class => fn(ContainerInterface $c) => new AuthController($c->get(AuthService::class)),
    TodoController::class => fn(ContainerInterface $c) => new TodoController($c->get(TodoService::class)),
    AuthMiddleware::class => function (ContainerInterface $c) {
        $settings = $c->get('settings');
        return new AuthMiddleware(
            $settings['jwt']['secret'],
            $settings['jwt']['issuer'],
            $settings['jwt']['audience']
        );
    },
];