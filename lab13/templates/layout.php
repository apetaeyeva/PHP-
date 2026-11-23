<?php
/** @var string $content */
$pageTitle = isset($title) ? (string) $title : 'Счета';
$flash = \App\Support\Flash::consume();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — Учёт оплаты</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 760px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        nav { border-bottom: 1px solid #ddd; padding-bottom: .75rem; margin-bottom: 1.5rem; }
        nav a { margin-right: 1rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #eee; padding: .4rem .5rem; text-align: left; }
        .flash { background: #e8f6ec; border: 1px solid #9ad2a8; padding: .6rem .8rem; margin-bottom: 1rem; }
        .error { color: #b00020; font-size: .9rem; }
        label { display: block; margin-top: .8rem; }
        input, select { padding: .35rem; min-width: 16rem; }
        button { margin-top: 1rem; padding: .4rem .9rem; }
    </style>
</head>
<body>
<nav>
    <a href="/invoices">Список счетов</a>
    <a href="/invoices/create">Новый счёт</a>
</nav>

<?php foreach ($flash as $type => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <div class="flash flash-<?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach; ?>
<?php endforeach; ?>

<main>
<?= $content ?>
</main>
</body>
</html>
