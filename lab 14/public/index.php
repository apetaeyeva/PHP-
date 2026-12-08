<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../storage/php_errors.log');

require_once __DIR__ . '/../src/Http/Json/ApiException.php';
require_once __DIR__ . '/../src/Http/Json/JsonHelper.php';
require_once __DIR__ . '/../src/Http/Json/BookValidator.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/BookRepository.php';
require_once __DIR__ . '/../src/Http/BookApiController.php';

use App\BookRepository;
use App\Database;
use App\Http\BookApiController;
use App\Http\Json\ApiException;
use App\Http\Json\JsonHelper;

$startTime = microtime(true);
$requestId = bin2hex(random_bytes(16));
header('X-Request-ID: ' . $requestId);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

function writeApiLog(string $level, string $requestId, string $method, string $route, float $startTime, array $extra = []): void
{
    $logEntry = array_merge([
        'time_utc' => gmdate('Y-m-d\TH:i:s\Z'),
        'level' => $level,
        'request_id' => $requestId,
        'method' => $method,
        'route' => $route,
        'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
    ], $extra);

    file_put_contents(
        __DIR__ . '/../storage/api.log',
        json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL,
        FILE_APPEND
    );
}

try {
    $pdo = Database::connect();
    $controller = new BookApiController(new BookRepository($pdo));

    // Маршрут /api/books
    if ($path === '/api/books') {
        if ($method === 'GET') {
            $controller->index();
        }
        if ($method === 'POST') {
            $controller->store();
        }
        JsonHelper::respond(
            ['title' => 'Метод не разрешён', 'status' => 405, 'code' => 'method_not_allowed', 'request_id' => $requestId],
            405,
            ['Allow' => 'GET, POST', 'Content-Type' => 'application/problem+json']
        );
    }

    // Маршрут /api/books/{id}
    if (preg_match('#^/api/books/([1-9][0-9]*)$#', $path, $matches)) {
        $id = (int)end($matches);
        if ($method === 'GET') {
            $controller->show($id);
        }
        if ($method === 'PATCH') {
            $controller->update($id);
        }
        if ($method === 'DELETE') {
            $controller->destroy($id);
        }
        JsonHelper::respond(
            ['title' => 'Метод не разрешён', 'status' => 405, 'code' => 'method_not_allowed', 'request_id' => $requestId],
            405,
            ['Allow' => 'GET, PATCH, DELETE', 'Content-Type' => 'application/problem+json']
        );
    }

    throw new ApiException(404, 'route_not_found');

} catch (ApiException $e) {
    JsonHelper::respond(
        [
            'title' => 'Запрос отклонён',
            'status' => $e->status,
            'code' => $e->apiCode,
            'errors' => $e->errors,
            'request_id' => $requestId,
        ],
        $e->status,
        ['Content-Type' => 'application/problem+json']
    );
} catch (Throwable $e) {
    writeApiLog('error', $requestId, $method, $path, $startTime, [
        'event' => 'api_failure',
        'exception_class' => get_class($e),
    ]);

    JsonHelper::respond(
        [
            'title' => 'Внутренняя ошибка сервера',
            'status' => 500,
            'code' => 'internal_error',
            'request_id' => $requestId,
        ],
        500,
        ['Content-Type' => 'application/problem+json']
    );
}
