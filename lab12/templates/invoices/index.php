<?php
/**
 * @var list<array<string, mixed>> $invoices
 * @var string $search
 * @var string $sort
 * @var int $page
 * @var int $pages
 */
use App\Http\View;

$e = View::e(...);
$link = static fn (array $extra): string => '?' . http_build_query(
    array_merge(['action' => 'index', 'q' => $search, 'sort' => $sort, 'page' => $page], $extra)
);
?>
<form method="get" action="">
    <input type="hidden" name="action" value="index">
    <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Студент или номер">
    <select name="sort" style="min-width:auto">
        <?php foreach (['number' => 'Номер', 'student' => 'Студент', 'amount' => 'Сумма', 'status' => 'Статус', 'created_at' => 'Дата'] as $key => $label): ?>
            <option value="<?= $e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Найти</button>
    <a href="?action=create">+ Новый счёт</a>
</form>

<?php if ($invoices === []): ?>
    <p>Ничего не найдено.</p>
<?php else: ?>
    <table>
        <thead><tr><th>ID</th><th>Номер</th><th>Студент</th><th>Сумма</th><th>Статус</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $invoice): ?>
            <tr>
                <td><?= (int) $invoice['id'] ?></td>
                <td><a href="?action=show&amp;id=<?= (int) $invoice['id'] ?>"><?= $e($invoice['number']) ?></a></td>
                <td><?= $e($invoice['student']) ?></td>
                <td><?= $e(number_format((float) $invoice['amount'], 2, '.', ' ')) ?></td>
                <td><?= $e($invoice['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($pages > 1): ?>
    <p class="pager">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <?php if ($p === $page): ?>
                <strong><?= $p ?></strong>
            <?php else: ?>
                <a href="<?= $e($link(['page' => $p])) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </p>
<?php endif; ?>
