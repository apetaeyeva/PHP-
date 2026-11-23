<?php /** @var array<string,mixed> $invoice */ ?>
<h1>Счёт <?= e($invoice['number']) ?></h1>

<dl>
    <dt>Студент</dt>
    <dd><?= e($invoice['student']) ?></dd>
    <dt>Сумма</dt>
    <dd><?= e(number_format((float) $invoice['amount'], 2, '.', ' ')) ?></dd>
    <dt>Статус</dt>
    <dd><?= e(\App\Validation\InvoiceValidator::STATUSES[$invoice['status']] ?? $invoice['status']) ?></dd>
</dl>

<p>
    <a href="/invoices/<?= (int) $invoice['id'] ?>/edit">Редактировать</a> ·
    <a href="/invoices">К списку</a>
</p>

<form method="post" action="/invoices/<?= (int) $invoice['id'] ?>/delete">
    <input type="hidden" name="_csrf" value="<?= e(\App\Support\Csrf::token()) ?>">
    <button type="submit">Удалить</button>
</form>
