<?php

declare(strict_types=1);

namespace App\Exception;

/** Конфликт состояния или данных: HTTP 409. */
class ConflictException extends \RuntimeException
{
}
