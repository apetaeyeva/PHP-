<?php
/** @var string $content */
use App\Http\View;

$title = $title ?? 'Счета на оплату';
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title) ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 860px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: .4rem .6rem; text-align: left; }
        th { background: #f3f3f3; }
        .error { color: #b00020; font-size: .9rem; }
        .flash { background: #e6f4ea; padding: .6rem 1rem; border-radius: 4px; }
        .flash.err { background: #fdecea; }
        label { display: block; margin-top: .8rem; }
        input, select { padding: .35rem; min-width: 18rem; }
        .inline { display: inline; }
        .pager a { margin-right: .5rem; }
    </style>
</head>
<body>
<h1><a href="?action=index" style="text-decoration:none;color:inherit">Счета на оплату</a></h1>
<?php if (!empty($flash)): ?>
    <p class="flash <?= !empty($flashError) ? 'err' : '' ?>"><?= View::e($flash) ?></p>
<?php endif; ?>
<?= $content ?>
</body>
</html>
