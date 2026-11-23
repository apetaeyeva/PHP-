<?php

declare(strict_types=1);

namespace App;

use App\Controller\InvoiceController;
use App\Http\Request;
use App\Http\Response;
use App\Repository\InvoiceRepository;
use App\Routing\Router;
use App\View\Renderer;
use PDO;
use Throwable;

/**
 * Собирает граф объектов и превращает Request в Response.
 * Не вызывает send(), поэтому полностью тестируется без Web-сервера.
 */
final class Application
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $basePath,
    ) {}

    public function handle(Request $request): Response
    {
        try {
            $renderer = new Renderer($this->basePath . '/templates');
            $controller = new InvoiceController(new InvoiceRepository($this->pdo), $renderer);

            $router = new Router();
            require $this->basePath . '/config/routes.php';

            return $router->dispatch($request->method, $request->path);
        } catch (Throwable $error) {
            error_log($error->__toString());

            return Response::html('Внутренняя ошибка сервера', 500);
        }
    }
}
