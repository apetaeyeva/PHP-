<?php

declare(strict_types=1);

/**
 * Тесты без Web-сервера и без MySQL: Application::handle() + SQLite in-memory.
 * Запуск: php tests/run.php
 */

use App\Application;
use App\Http\Request;
use App\Http\Response;

require dirname(__DIR__) . '/vendor/autoload.php';

ini_set('error_log', '/dev/null'); // ожидаемые 500 не засоряют вывод

function freshPdo(bool $withSchema = true): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($withSchema) {
        $pdo->exec(
            "CREATE TABLE invoices (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                number VARCHAR(20) NOT NULL UNIQUE,
                student VARCHAR(120) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                status VARCHAR(10) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )"
        );
    }

    return $pdo;
}

function seed(PDO $pdo, string $number, string $student, string $amount = '1500.00', string $status = 'pending'): int
{
    $pdo->prepare('INSERT INTO invoices (number, student, amount, status) VALUES (?, ?, ?, ?)')
        ->execute([$number, $student, $amount, $status]);

    return (int) $pdo->lastInsertId();
}

function count_rows(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
}

function call(PDO $pdo, string $method, string $path, array $query = [], array $post = []): Response
{
    $app = new Application($pdo, dirname(__DIR__));

    return $app->handle(new Request($method, $path, $query, $post));
}

/** Данные формы с действительным CSRF-токеном. */
function validForm(array $override = []): array
{
    return $override + [
        '_csrf' => $_SESSION['_csrf'],
        'number' => 'INV-100',
        'student' => 'Иванов Иван',
        'amount' => '2500.50',
        'status' => 'pending',
    ];
}

$tests = [];

$tests['GET /invoices -> 200 и HTML-список'] = function (): array {
    $pdo = freshPdo();
    seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'GET', '/invoices');

    return [$r->status === 200 && str_contains($r->body, 'INV-001') && str_contains($r->body, '<table>'), "status={$r->status}"];
};

$tests['GET /invoices/{id} существующий -> 200 и карточка'] = function (): array {
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'GET', "/invoices/$id");

    return [$r->status === 200 && str_contains($r->body, 'Счёт INV-001') && str_contains($r->body, 'Иванов Иван'), "status={$r->status}"];
};

$tests['GET /invoices/{id} неизвестный -> 404'] = function (): array {
    $r = call(freshPdo(), 'GET', '/invoices/999');

    return [$r->status === 404, "status={$r->status}"];
};

$tests['Неизвестный путь -> 404'] = function (): array {
    $r = call(freshPdo(), 'GET', '/nothing/here');

    return [$r->status === 404, "status={$r->status}"];
};

$tests['POST на GET-only URI -> 405 + Allow'] = function (): array {
    $r = call(freshPdo(), 'POST', '/invoices/create');

    return [$r->status === 405 && ($r->headers['Allow'] ?? '') === 'GET', "status={$r->status}, Allow=" . ($r->headers['Allow'] ?? '-')];
};

$tests['Нечисловой id (/invoices/abc, /invoices/0) -> 404'] = function (): array {
    $pdo = freshPdo();
    $a = call($pdo, 'GET', '/invoices/abc');
    $b = call($pdo, 'GET', '/invoices/0');

    return [$a->status === 404 && $b->status === 404, "abc={$a->status}, 0={$b->status}"];
};

$tests['Корректный create -> 303, затем GET карточки с flash'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $r = call($pdo, 'POST', '/invoices', [], validForm());
    $location = $r->headers['Location'] ?? '';
    $follow = call($pdo, 'GET', $location);
    $again = call($pdo, 'GET', $location);

    $ok = $r->status === 303
        && preg_match('#^/invoices/\d+$#', $location) === 1
        && $follow->status === 200
        && str_contains($follow->body, 'Счёт добавлен.')
        && !str_contains($again->body, 'Счёт добавлен.')
        && count_rows($pdo) === 1;

    return [$ok, "status={$r->status}, Location=$location, flash показан один раз"];
};

$tests['Некорректный create -> 422 и заполненная форма'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $r = call($pdo, 'POST', '/invoices', [], validForm(['student' => 'Петров', 'amount' => '-5', 'number' => '!!']));

    $ok = $r->status === 422
        && str_contains($r->body, 'value="Петров"')
        && str_contains($r->body, 'class="error"')
        && count_rows($pdo) === 0;

    return [$ok, "status={$r->status}, строк в БД=" . count_rows($pdo)];
};

$tests['Дубликат номера при create -> 422'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    seed($pdo, 'INV-100', 'Иванов Иван');
    $r = call($pdo, 'POST', '/invoices', [], validForm());

    return [$r->status === 422 && count_rows($pdo) === 1, "status={$r->status}"];
};

$tests['Корректный update -> 303 и новые данные'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'POST', "/invoices/$id/edit", [], validForm(['number' => 'INV-001', 'amount' => '999', 'status' => 'paid']));
    $row = $pdo->query("SELECT amount, status FROM invoices WHERE id = $id")->fetch();

    return [$r->status === 303 && (float) $row['amount'] === 999.0 && $row['status'] === 'paid', "status={$r->status}, amount={$row['amount']}, status={$row['status']}"];
};

$tests['Update несуществующего -> 404'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $r = call(freshPdo(), 'POST', '/invoices/77/edit', [], validForm());

    return [$r->status === 404, "status={$r->status}"];
};

$tests['Update с ошибками -> 422, данные не изменены'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'POST', "/invoices/$id/edit", [], validForm(['number' => 'INV-001', 'student' => '']));
    $student = $pdo->query("SELECT student FROM invoices WHERE id = $id")->fetchColumn();

    return [$r->status === 422 && $student === 'Иванов Иван', "status={$r->status}"];
};

$tests['Delete без CSRF -> 403, строка сохранена'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'POST', "/invoices/$id/delete", [], []);

    return [$r->status === 403 && count_rows($pdo) === 1, "status={$r->status}, строк=" . count_rows($pdo)];
};

$tests['GET /invoices/{id}/delete не удаляет -> 405'] = function (): array {
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'GET', "/invoices/$id/delete");

    return [$r->status === 405 && count_rows($pdo) === 1, "status={$r->status}, строк=" . count_rows($pdo)];
};

$tests['Корректный delete -> 303, строка отсутствует'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', 'Иванов Иван');
    $r = call($pdo, 'POST', "/invoices/$id/delete", [], ['_csrf' => 'tok']);

    return [$r->status === 303 && ($r->headers['Location'] ?? '') === '/invoices' && count_rows($pdo) === 0, "status={$r->status}, строк=" . count_rows($pdo)];
};

$tests['Create без CSRF -> 403, запись не создана'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $post = validForm();
    unset($post['_csrf']);
    $r = call($pdo, 'POST', '/invoices', [], $post);

    return [$r->status === 403 && count_rows($pdo) === 0, "status={$r->status}"];
};

$tests['<script> в student выводится как текст'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $id = seed($pdo, 'INV-001', '<script>alert(1)</script>');
    $list = call($pdo, 'GET', '/invoices');
    $show = call($pdo, 'GET', "/invoices/$id");
    $edit = call($pdo, 'GET', "/invoices/$id/edit");

    $ok = true;
    foreach ([$list, $show, $edit] as $r) {
        $ok = $ok && !str_contains($r->body, '<script>alert(1)') && str_contains($r->body, '&lt;script&gt;');
    }

    return [$ok, 'index, show, edit экранируют значение'];
};

$tests['Обновление страницы после POST не повторяет INSERT (PRG)'] = function (): array {
    $_SESSION = ['_csrf' => 'tok'];
    $pdo = freshPdo();
    $r = call($pdo, 'POST', '/invoices', [], validForm());
    $location = $r->headers['Location'];
    call($pdo, 'GET', $location);
    call($pdo, 'GET', $location); // «F5»

    return [$r->status === 303 && count_rows($pdo) === 1, 'строк в БД=' . count_rows($pdo)];
};

$tests['Фильтр по студенту'] = function (): array {
    $pdo = freshPdo();
    seed($pdo, 'INV-001', 'Иванов Иван');
    seed($pdo, 'INV-002', 'Петров Пётр');
    $r = call($pdo, 'GET', '/invoices', ['student' => 'Петров Пётр']);

    $ok = $r->status === 200
        && str_contains($r->body, 'INV-002')
        && !str_contains($r->body, 'INV-001</a>');

    return [$ok, "status={$r->status}"];
};

$tests['Ошибка БД -> 500 без утечки деталей'] = function (): array {
    $r = call(freshPdo(false), 'GET', '/invoices'); // таблицы нет

    return [$r->status === 500 && !str_contains($r->body, 'invoices'), "status={$r->status}"];
};

$tests['Попытка path traversal в имени шаблона отклоняется'] = function (): array {
    $views = new App\View\Renderer(dirname(__DIR__) . '/templates');
    try {
        $views->render('../config/routes');
    } catch (InvalidArgumentException) {
        return [true, 'InvalidArgumentException'];
    }

    return [false, 'исключение не выброшено'];
};

$passed = 0;
$n = 0;
printf("%-3s %-62s %-6s %s\n", '№', 'Сценарий', 'Итог', 'Фактический результат');
echo str_repeat('-', 110), "\n";

foreach ($tests as $name => $test) {
    $n++;
    try {
        [$ok, $actual] = $test();
    } catch (Throwable $e) {
        [$ok, $actual] = [false, get_class($e) . ': ' . $e->getMessage()];
    }
    $passed += $ok ? 1 : 0;
    printf("%-3d %-62s %-6s %s\n", $n, $name, $ok ? 'OK' : 'FAIL', $actual);
}

echo str_repeat('-', 110), "\n";
printf("Итого: %d из %d\n", $passed, $n);
exit($passed === $n ? 0 : 1);
