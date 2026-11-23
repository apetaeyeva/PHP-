<?php

declare(strict_types=1);

use App\Application;
use App\Database\ConnectionFactory;
use App\Http\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

session_start();

$app = new Application(ConnectionFactory::create(), dirname(__DIR__));
$app->handle(Request::fromGlobals())->send();
