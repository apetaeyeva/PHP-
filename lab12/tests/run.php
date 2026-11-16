<?php

declare(strict_types=1);

/**
 * Запуск: php tests/run.php
 * Тесты работают с отдельной БД php_course_test (та же схема, что database/schema.sql).
 * Перед запуском очищаются таблицы тестовой БД — не указывайте здесь рабочую базу.
 */

use App\Database\ConnectionFactory;
use App\Exception\ConflictException;
use App\Exception\DuplicateNumberException;
use App\Http\Csrf;
use App\Http\View;
use App\Repository\InvoiceRepository;
use App\Service\InvoiceService;
use App\Validation\InvoiceValidator;

require __DIR__ . '/../vendor/autoload.php';

putenv('DB_NAME=' . (getenv('TEST_DB_NAME') ?: 'php_course_test'));

$pdo = ConnectionFactory::create();
$repo = new InvoiceRepository($pdo);
$validator = new InvoiceValidator();
$service = new InvoiceService($repo, $validator);

$results = [];
$failed = 0;

function check(string $name, callable $fn): void
{
    global $results, $failed;
    try {
        $fn();
        $results[] = ['PASS', $name, ''];
        echo "PASS  $name\n";
    } catch (Throwable $e) {
        $failed++;
        $results[] = ['FAIL', $name, $e->getMessage()];
        echo "FAIL  $name — " . $e->getMessage() . "\n";
    }
}

function assertTrue(bool $cond, string $message = 'assertion failed'): void
{
    if (!$cond) {
        throw new RuntimeException($message);
    }
}

function expectThrows(string $class, callable $fn): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        assertTrue($e instanceof $class, "ожидалось $class, получено " . $e::class);

        return $e;
    }
    throw new RuntimeException("исключение $class не выброшено");
}

function fresh(PDO $pdo): void
{
    $pdo->exec('DELETE FROM payments');
    $pdo->exec('DELETE FROM invoices');
}

function sample(string $number = 'INV-001', string $student = 'Айдар Сериков', string $amount = '1500.50'): array
{
    return ['number' => $number, 'student' => $student, 'amount' => $amount, 'status' => 'pending'];
}

fresh($pdo);

check('1. Корректное создание: строка сохранена, получен ID', function () use ($repo) {
    $id = $repo->create(sample());
    assertTrue($id > 0, 'ID не получен');
    $row = $repo->find($id);
    assertTrue($row !== null && $row['number'] === 'INV-001' && $row['amount'] === '1500.50');
});

check('2. Пустое поле: ошибка валидации до SQL', function () use ($service, $pdo) {
    $before = (int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
    $r = $service->create(['number' => '', 'student' => '', 'amount' => '', 'status' => 'pending']);
    assertTrue($r['id'] === null, 'запись не должна создаваться');
    assertTrue(isset($r['errors']['number'], $r['errors']['student'], $r['errors']['amount']), 'нет ошибок по полям');
    $after = (int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
    assertTrue($before === $after, 'число строк изменилось');
});

check('3. Дубликат номера: конфликт', function () use ($repo) {
    expectThrows(DuplicateNumberException::class, fn () => $repo->create(sample('INV-001', 'Другой студент')));
});

check('4. Чтение существующего ID: корректная карточка', function () use ($repo) {
    $id = $repo->create(sample('INV-004', 'Мадина Ахметова', '200.00'));
    $row = $repo->find($id);
    assertTrue($row !== null && $row['student'] === 'Мадина Ахметова' && $row['status'] === 'pending');
});

check('5. Неизвестный ID: find возвращает null (контроллер отвечает 404)', function () use ($repo) {
    assertTrue($repo->find(999999999) === null);
});

check('6. Изменение значений: разрешённые поля сохранены', function () use ($repo) {
    $id = $repo->create(sample('INV-006', 'Старое имя', '100.00'));
    $ok = $repo->update($id, ['number' => 'INV-006', 'student' => 'Новое имя', 'amount' => '250.75', 'status' => 'cancelled']);
    $row = $repo->find($id);
    assertTrue($ok && $row['student'] === 'Новое имя' && $row['amount'] === '250.75' && $row['status'] === 'cancelled');
});

check('7. Прежние значения: нет ложной ошибки rowCount', function () use ($repo) {
    $data = sample('INV-007', 'Без изменений', '300.00');
    $id = $repo->create($data);
    assertTrue($repo->update($id, $data) === true, 'update вернул false при тех же значениях');
    assertTrue($repo->update(999999999, $data) === false, 'update несуществующей записи должен вернуть false');
});

check('8. Удаление записи: удалена одна строка', function () use ($repo) {
    $id = $repo->create(sample('INV-008', 'Удаляемый', '10.00'));
    assertTrue($repo->delete($id) === true);
    assertTrue($repo->find($id) === null);
    assertTrue($repo->delete($id) === false, 'повторное удаление должно вернуть false');
});

check('9. SQL-фрагмент в поиске обработан как текст', function () use ($repo, $pdo) {
    $found = $repo->findAll("' OR '1'='1");
    assertTrue($found === [], 'инъекция вернула строки');
    $found = $repo->findAll('1; DROP TABLE invoices; --');
    assertTrue($found === []);
    assertTrue((int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn() > 0, 'таблица повреждена');
    assertTrue(count($repo->findAll('%')) === 0, '% должен искаться буквально');
});

check('10. <script> в поле student не выполняется в HTML', function () use ($repo) {
    $id = $repo->create(sample('INV-010', '<script>alert(1)</script>', '5.00'));
    $invoice = $repo->find($id);
    $html = View::render('show', ['invoice' => $invoice, 'payments' => [], 'csrf' => 'x']);
    assertTrue(!str_contains($html, '<script>alert(1)</script>'), 'тег не экранирован');
    assertTrue(str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'нет экранированного текста');
});

check('11. Неверная сортировка: используется поле по умолчанию', function () use ($repo) {
    $default = $repo->findAll('', 'number');
    $bad = $repo->findAll('', 'number; DROP TABLE invoices');
    assertTrue($default === $bad && $bad !== [], 'результат отличается от сортировки по умолчанию');
});

check('12. Ошибка второго шага: транзакция отменена (rollback)', function () use ($repo) {
    $id = $repo->create(sample('INV-012', 'Откат', '999.00'));
    // method VARCHAR(20): слишком длинное значение ломает второй INSERT в строгом режиме.
    try {
        $repo->payWithPayment($id, str_repeat('x', 50));
        throw new RuntimeException('исключение не выброшено');
    } catch (PDOException) {
        // ожидаемо
    }
    assertTrue($repo->find($id)['status'] === 'pending', 'статус изменился несмотря на rollback');
    assertTrue($repo->paymentsFor($id) === [], 'платёж записан несмотря на rollback');
});

check('13. Успешная оплата: commit статуса и платежа вместе', function () use ($repo) {
    $id = $repo->create(sample('INV-013', 'Оплата', '1200.00'));
    $repo->payWithPayment($id, 'card');
    $payments = $repo->paymentsFor($id);
    assertTrue($repo->find($id)['status'] === 'paid');
    assertTrue(count($payments) === 1 && $payments[0]['amount'] === '1200.00' && $payments[0]['method'] === 'card');
});

check('14. Повторная оплата и удаление оплаченного: конфликт', function () use ($repo) {
    $id = $repo->create(sample('INV-014', 'Повтор', '50.00'));
    $repo->payWithPayment($id, 'cash');
    expectThrows(ConflictException::class, fn () => $repo->payWithPayment($id, 'cash'));
    expectThrows(ConflictException::class, fn () => $repo->delete($id));
});

check('15. Валидация суммы и CSRF-токена', function () use ($validator) {
    foreach (['0', '-5', 'abc', '10000000.01', '1.234', '1e3'] as $bad) {
        $r = $validator->validate(['number' => 'INV-100', 'student' => 'Тест', 'amount' => $bad]);
        assertTrue(isset($r['errors']['amount']), "сумма '$bad' принята");
    }
    $ok = $validator->validate(['number' => 'inv-100', 'student' => 'Тест', 'amount' => '1500,5']);
    assertTrue($ok['errors'] === [] && $ok['data']['number'] === 'INV-100' && $ok['data']['amount'] === '1500.50');

    $_SESSION = [];
    $token = Csrf::token();
    assertTrue(Csrf::verify($token) === true);
    assertTrue(Csrf::verify('wrong') === false && Csrf::verify(null) === false);
});

fresh($pdo);

$total = count($results);
echo "\nИтого: " . ($total - $failed) . " из $total успешно\n";
exit($failed === 0 ? 0 : 1);
