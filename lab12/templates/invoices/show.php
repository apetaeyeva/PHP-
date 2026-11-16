<?php
/**
 * @var array<string, mixed> $invoice
 * @var list<array<string, mixed>> $payments
 * @var string $csrf
 */
use App\Http\View;

$e = View::e(...);
$id = (int) $invoice['id'];
?>
<h2>Счёт <?= $e($invoice['number']) ?></h2>
<table>
    <tr><th>ID</th><td><?= $id ?></td></tr>
    <tr><th>Номер</th><td><?= $e($invoice['number']) ?></td></tr>
    <tr><th>Студент</th><td><?= $e($invoice['student']) ?></td></tr>
    <tr><th>Сумма</th><td><?= $e(number_format((float) $invoice['amount'], 2, '.', ' ')) ?></td></tr>
    <tr><th>Статус</th><td><?= $e($invoice['status']) ?></td></tr>
    <tr><th>Создан</th><td><?= $e($invoice['created_at']) ?></td></tr>
    <tr><th>Изменён</th><td><?= $e($invoice['updated_at']) ?></td></tr>
</table>

<?php if ($payments !== []): ?>
    <h3>Платежи</h3>
    <table>
        <thead><tr><th>ID</th><th>Сумма</th><th>Способ</th><th>Дата</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $payment): ?>
            <tr>
                <td><?= (int) $payment['id'] ?></td>
                <td><?= $e($payment['amount']) ?></td>
                <td><?= $e($payment['method']) ?></td>
                <td><?= $e($payment['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<div>
    <?php if ($invoice['status'] === 'pending'): ?>
        <form class="inline" method="post" action="?action=pay&amp;id=<?= $id ?>">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <select name="method" style="min-width:auto">
                <option value="card">Карта</option>
                <option value="cash">Наличные</option>
                <option value="transfer">Перевод</option>
            </select>
            <button type="submit">Оплатить</button>
        </form>
    <?php endif; ?>
    <?php if ($invoice['status'] !== 'paid'): ?>
        <a href="?action=edit&amp;id=<?= $id ?>">Изменить</a>
    <?php endif; ?>
    <form class="inline" method="post" action="?action=delete&amp;id=<?= $id ?>"
          onsubmit="return confirm('Удалить счёт?');">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit">Удалить</button>
    </form>
    <a href="?action=index">К списку</a>
</div>
