<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\TodoController;
use App\Middleware\AuthMiddleware;
use App\Utils\JsonResponder;
use Slim\App;

return function (App $app) {
    $container = $app->getContainer();

    // Root welcome/info endpoint
    $app->get('/', function ($req, $res) use ($container) {
        $settings = $container->get('settings');
        return JsonResponder::json($res, [
            'name' => 'SlimTasks API',
            'env' => $settings['app_env'] ?? 'production',
            'version' => '1.0.0',
            'endpoints' => [
                'GET /health',
                'GET /health/db',
                'POST /register',
                'POST /login',
                'GET /todos',
                'POST /todos',
                'PUT /todos/{id}',
                'DELETE /todos/{id}',
            ],
        ], 200);
    });

    // Simple health
    $app->get('/health', fn($req, $res) => $res->withStatus(200));

    // DB health ping (Atlas connectivity)
    $app->get('/health/db', function ($req, $res) use ($container) {
        /** @var \MongoDB\Database $db */
        $db = $container->get(\MongoDB\Database::class);
        $db->command(['ping' => 1]);
        return $res->withStatus(200);
    });

    // Controllers/middleware
    $authController = $container->get(AuthController::class);
    $todoController = $container->get(TodoController::class);
    $authMiddleware = $container->get(AuthMiddleware::class);

    // Auth
    $app->post('/register', [$authController, 'register']);
    $app->post('/login', [$authController, 'login']);

    // Todos (protected)
    $app->get('/todos', [$todoController, 'list'])->add($authMiddleware);
    $app->post('/todos', [$todoController, 'create'])->add($authMiddleware);
    $app->put('/todos/{id}', [$todoController, 'update'])->add($authMiddleware);
    $app->delete('/todos/{id}', [$todoController, 'delete'])->add($authMiddleware);
};