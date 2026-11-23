<?php
/**
 * @var list<array<string,mixed>> $invoices
 * @var list<string> $students
 * @var string $filter
 */
?>
<h1>Счета на оплату</h1>

<form method="get" action="/invoices">
    <label for="student">Фильтр по студенту</label>
    <select name="student" id="student">
        <option value="">Все студенты</option>
        <?php foreach ($students as $name): ?>
            <option value="<?= e($name) ?>"<?= $name === $filter ? ' selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Показать</button>
</form>

<?php if ($invoices === []): ?>
    <p>Счетов не найдено.</p>
<?php else: ?>
    <table>
        <thead>
        <tr><th>Номер</th><th>Студент</th><th>Сумма</th><th>Статус</th></tr>
        </thead>
        <tbody>
        <?php foreach ($invoices as $invoice): ?>
            <tr>
                <td><a href="/invoices/<?= (int) $invoice['id'] ?>"><?= e($invoice['number']) ?></a></td>
                <td><?= e($invoice['student']) ?></td>
                <td><?= e(number_format((float) $invoice['amount'], 2, '.', ' ')) ?></td>
                <td><?= e(\App\Validation\InvoiceValidator::STATUSES[$invoice['status']] ?? $invoice['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
