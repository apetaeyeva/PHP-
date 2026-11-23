<?php
/**
 * Общий partial формы для режимов create и edit.
 *
 * @var array<string,mixed> $invoice
 * @var array<string,string> $errors
 * @var string $mode
 */
$isEdit = $mode === 'edit';
$action = $isEdit ? '/invoices/' . (int) $invoice['id'] . '/edit' : '/invoices';
?>
<h1><?= $isEdit ? 'Редактирование счёта' : 'Новый счёт' ?></h1>

<form method="post" action="<?= e($action) ?>" novalidate>
    <input type="hidden" name="_csrf" value="<?= e(\App\Support\Csrf::token()) ?>">

    <label for="number">Номер счёта</label>
    <input type="text" id="number" name="number" value="<?= e($invoice['number']) ?>">
    <?php if (isset($errors['number'])): ?><div class="error"><?= e($errors['number']) ?></div><?php endif; ?>

    <label for="student">Студент</label>
    <input type="text" id="student" name="student" value="<?= e($invoice['student']) ?>">
    <?php if (isset($errors['student'])): ?><div class="error"><?= e($errors['student']) ?></div><?php endif; ?>

    <label for="amount">Сумма</label>
    <input type="text" id="amount" name="amount" value="<?= e($invoice['amount']) ?>">
    <?php if (isset($errors['amount'])): ?><div class="error"><?= e($errors['amount']) ?></div><?php endif; ?>

    <label for="status">Статус</label>
    <select id="status" name="status">
        <?php foreach (\App\Validation\InvoiceValidator::STATUSES as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $value === $invoice['status'] ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])): ?><div class="error"><?= e($errors['status']) ?></div><?php endif; ?>

    <div><button type="submit"><?= $isEdit ? 'Сохранить' : 'Создать' ?></button></div>
</form>
