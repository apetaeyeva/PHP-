<?php

declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Exception\ConflictException;
use App\Exception\DuplicateNumberException;
use App\Exception\NotFoundException;
use App\Http\Csrf;
use App\Http\View;
use App\Repository\InvoiceRepository;
use App\Service\InvoiceService;
use App\Validation\InvoiceValidator;

require __DIR__ . '/../vendor/autoload.php';

// Локальный .env (не попадает в Git) загружается только для переменных, которых ещё нет в среде.
$envFile = __DIR__ . '/../.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        if (getenv(trim($name)) === false) {
            putenv(trim($name) . '=' . trim($value));
        }
    }
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function respond(int $status, string $html): never
{
    http_response_code($status);
    echo $html;
    exit;
}

function fail(int $status, string $message): never
{
    respond($status, View::render('error', ['title' => 'Ошибка', 'message' => $message]));
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function logError(Throwable $e): void
{
    // В журнал попадает класс и сообщение без DSN и пароля.
    error_log(sprintf(
        "[%s] %s: %s\n",
        date('c'),
        $e::class,
        preg_replace('/password=\S+/i', 'password=***', $e->getMessage())
    ), 3, __DIR__ . '/../app.log');
}

$action = $_GET['action'] ?? 'index';
$allowed = ['index', 'show', 'create', 'store', 'edit', 'update', 'delete', 'pay'];
if (!is_string($action) || !in_array($action, $allowed, true)) {
    fail(404, 'Страница не найдена');
}

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if (in_array($action, ['store', 'update', 'delete', 'pay'], true)) {
    if (!$isPost) {
        fail(405, 'Метод не разрешён');
    }
    if (!Csrf::verify(isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
        fail(403, 'Операция отклонена');
    }
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$id = ($id === false || $id === null || $id < 1) ? null : $id;

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    try {
        $pdo = ConnectionFactory::create();
    } catch (PDOException $e) {
        logError($e);
        fail(503, 'Сервис временно недоступен. Попробуйте позже.');
    }

    $repository = new InvoiceRepository($pdo);
    $service = new InvoiceService($repository, new InvoiceValidator());
    $csrf = Csrf::token();

    switch ($action) {
        case 'index':
            $search = trim((string) ($_GET['q'] ?? ''));
            $sort = (string) ($_GET['sort'] ?? 'number');
            $perPage = 10;
            $total = $repository->count($search);
            $pages = max(1, (int) ceil($total / $perPage));
            $page = min(max(1, (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]])), $pages);
            $invoices = $repository->findAll($search, $sort, $perPage, ($page - 1) * $perPage);
            respond(200, View::render('index', compact('invoices', 'search', 'sort', 'page', 'pages', 'flash')));

        case 'show':
            $invoice = $id === null ? null : $repository->find($id);
            if ($invoice === null) {
                fail(404, 'Счёт не найден');
            }
            $payments = $repository->paymentsFor($id);
            respond(200, View::render('show', compact('invoice', 'payments', 'csrf', 'flash')));

        case 'create':
            respond(200, View::render('form', [
                'values' => [], 'errors' => [], 'csrf' => $csrf,
                'formAction' => '?action=store', 'id' => null, 'flash' => $flash,
            ]));

        case 'store':
            $result = $service->create($_POST);
            if ($result['id'] === null) {
                respond(422, View::render('form', [
                    'values' => $result['data'], 'errors' => $result['errors'], 'csrf' => $csrf,
                    'formAction' => '?action=store', 'id' => null,
                ]));
            }
            $_SESSION['flash'] = 'Счёт создан.';
            redirect('?action=show&id=' . $result['id']);

        case 'edit':
            $invoice = $id === null ? null : $repository->find($id);
            if ($invoice === null) {
                fail(404, 'Счёт не найден');
            }
            if ($invoice['status'] === 'paid') {
                fail(409, 'Оплаченный счёт изменять нельзя');
            }
            respond(200, View::render('form', [
                'values' => $invoice, 'errors' => [], 'csrf' => $csrf,
                'formAction' => '?action=update&id=' . $id, 'id' => $id, 'flash' => $flash,
            ]));

        case 'update':
            if ($id === null) {
                fail(404, 'Счёт не найден');
            }
            $result = $service->update($id, $_POST);
            if (!$result['ok']) {
                respond(422, View::render('form', [
                    'values' => $result['data'], 'errors' => $result['errors'], 'csrf' => $csrf,
                    'formAction' => '?action=update&id=' . $id, 'id' => $id,
                ]));
            }
            $_SESSION['flash'] = 'Изменения сохранены.';
            redirect('?action=show&id=' . $id);

        case 'delete':
            if ($id === null || !$repository->delete($id)) {
                fail(404, 'Счёт не найден');
            }
            $_SESSION['flash'] = 'Счёт удалён.';
            redirect('?action=index');

        case 'pay':
            if ($id === null) {
                fail(404, 'Счёт не найден');
            }
            $service->pay($id, (string) ($_POST['method'] ?? ''));
            $_SESSION['flash'] = 'Счёт оплачен, платёж записан.';
            redirect('?action=show&id=' . $id);
    }
} catch (NotFoundException) {
    fail(404, 'Счёт не найден');
} catch (DuplicateNumberException) {
    fail(409, 'Счёт с таким номером уже существует');
} catch (ConflictException) {
    fail(409, 'Операция невозможна в текущем состоянии счёта');
} catch (InvalidArgumentException) {
    fail(422, 'Некорректные данные');
} catch (Throwable $e) {
    logError($e);
    fail(500, 'Внутренняя ошибка. Попробуйте позже.');
}
