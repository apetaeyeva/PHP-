<?php
/**
 * @var array<string, mixed> $values
 * @var array<string, string> $errors
 * @var string $csrf
 * @var string $formAction
 * @var ?int $id
 */
use App\Http\View;

$e = View::e(...);
$isEdit = $id !== null;
$field = static fn (string $name): string => (string) ($values[$name] ?? '');
?>
<h2><?= $isEdit ? 'Изменение счёта' : 'Новый счёт' ?></h2>
<form method="post" action="<?= $e($formAction) ?>" novalidate>
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

    <label>Номер
        <input name="number" value="<?= $e($field('number')) ?>" maxlength="20">
    </label>
    <?php if (isset($errors['number'])): ?><div class="error"><?= $e($errors['number']) ?></div><?php endif; ?>

    <label>Студент
        <input name="student" value="<?= $e($field('student')) ?>" maxlength="120">
    </label>
    <?php if (isset($errors['student'])): ?><div class="error"><?= $e($errors['student']) ?></div><?php endif; ?>

    <label>Сумма
        <input name="amount" value="<?= $e($field('amount')) ?>" inputmode="decimal">
    </label>
    <?php if (isset($errors['amount'])): ?><div class="error"><?= $e($errors['amount']) ?></div><?php endif; ?>

    <?php if ($isEdit): ?>
        <label>Статус
            <select name="status">
                <?php foreach (['pending' => 'Ожидает оплаты', 'cancelled' => 'Отменён'] as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $field('status') === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (isset($errors['status'])): ?><div class="error"><?= $e($errors['status']) ?></div><?php endif; ?>
    <?php endif; ?>

    <p><button type="submit">Сохранить</button> <a href="?action=index">Отмена</a></p>
</form>
