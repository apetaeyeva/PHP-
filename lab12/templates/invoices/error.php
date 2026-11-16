<?php
/** @var string $message */
use App\Http\View;
?>
<h2>Ошибка</h2>
<p class="error"><?= View::e($message) ?></p>
<p><a href="?action=index">К списку</a></p>
