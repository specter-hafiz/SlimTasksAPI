<?php
declare(strict_types=1);

use DI\ContainerBuilder;
use Dotenv\Dotenv;
use MongoDB\Client as MongoClient;
use Psr\Container\ContainerInterface;
use Slim\Factory\AppFactory;
use Tuupola\Middleware\CorsMiddleware;

require __DIR__ . '/../vendor/autoload.php';

// Load .env
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$containerBuilder = new ContainerBuilder();

// App settings and Mongo
$containerBuilder->addDefinitions([
    'settings' => [
        'app_env' => $_ENV['APP_ENV'] ?? 'production',
        'app_debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
        'app_url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
        'mongo_dsn' => $_ENV['MONGO_DSN'] ?? 'mongodb://127.0.0.1:27017',
        'mongo_db' => $_ENV['MONGO_DB'] ?? 'todo_demo',
        'jwt' => [
            'secret' => $_ENV['JWT_SECRET'] ?? 'change-me',
            'issuer' => $_ENV['JWT_ISSUER'] ?? 'todo-api',
            'audience' => $_ENV['JWT_AUDIENCE'] ?? 'todo-client',
            'ttl_seconds' => (int)($_ENV['JWT_TTL_SECONDS'] ?? 604800),
        ],
    ],
    MongoClient::class => function (ContainerInterface $c) {
        $dsn = $c->get('settings')['mongo_dsn'];
        return new MongoClient($dsn);
    },
    MongoDB\Database::class => function (ContainerInterface $c) {
        /** @var MongoClient $client */
        $client = $c->get(MongoClient::class);
        $dbName = $c->get('settings')['mongo_db'];
        return $client->selectDatabase($dbName);
    },
]);

// Wire app dependencies
$containerBuilder->addDefinitions(require __DIR__ . '/../src/Dependencies.php');

$container = $containerBuilder->build();
AppFactory::setContainer($container);
$app = AppFactory::create();

// Error handling
$app->addErrorMiddleware(
    $container->get('settings')['app_debug'],
    true,
    true
);

// Body parsing
$app->addBodyParsingMiddleware();

// CORS (relaxed for dev)
$app->add(new CorsMiddleware([
    "origin" => ["*"],
    "methods" => ["GET", "POST", "PUT", "DELETE", "OPTIONS"],
    "headers.allow" => ["Content-Type", "Authorization"],
    "headers.expose" => [],
    "credentials" => false,
    "cache" => 0,
]));

// Register routes
(require __DIR__ . '/../src/Routes/routes.php')($app);

$app->run();