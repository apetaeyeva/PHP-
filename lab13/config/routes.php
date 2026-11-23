<?php

declare(strict_types=1);

/**
 * Таблица маршрутов. Файл подключается из Application::handle(),
 * где доступны $router, $controller и $request.
 *
 * Статический /invoices/create регистрируется раньше /invoices/{id}.
 */

$router->get('/invoices', fn () => $controller->index($request->query));
$router->get('/invoices/create', fn () => $controller->create());
$router->post('/invoices', fn () => $controller->store($request->post));
$router->get('/invoices/{id}', fn (string $id) => $controller->show($id));
$router->get('/invoices/{id}/edit', fn (string $id) => $controller->edit($id));
$router->post(
    '/invoices/{id}/edit',
    fn (string $id) => $controller->update($id, $request->post)
);
$router->post(
    '/invoices/{id}/delete',
    fn (string $id) => $controller->destroy($id, $request->post)
);
