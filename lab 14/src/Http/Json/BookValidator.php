<?php
declare(strict_types=1);

namespace App\Http\Json;

final class BookValidator
{
    public static function validate(array $input, bool $partial = false): array
    {
        $errors = [];
        $data = [];
        $allowed = ['code', 'title', 'copies'];

        foreach (array_diff(array_keys($input), $allowed) as $key) {
            $errors[$key][] = 'Неизвестное поле';
        }

        foreach ($allowed as $key) {
            if (!array_key_exists($key, $input)) {
                if (!$partial) {
                    $errors[$key][] = 'Обязательное поле';
                }
                continue;
            }

            $v = $input[$key];

            if ($key === 'copies') {
                if (!is_int($v) || $v < 1 || $v > 100) {
                    $errors[$key][] = 'Ожидается integer от 1 до 100';
                } else {
                    $data[$key] = $v;
                }
                continue;
            }

            if (!is_string($v)) {
                $errors[$key][] = 'Ожидается строка';
                continue;
            }

            $v = trim($v);
            $ok = ($key === 'code')
                ? preg_match('/^[A-Z]{2,6}[0-9]{2,4}$/', $v) === 1
                : ($v !== '' && mb_strlen($v) <= 150);

            if (!$ok) {
                $errors[$key][] = 'Недопустимое значение';
            } else {
                $data[$key] = $v;
            }
        }

        if ($partial && $input === []) {
            $errors['_body'][] = 'Нет полей для изменения';
        }

        if ($errors !== []) {
            throw new ApiException(422, 'validation_failed', $errors);
        }

        return $data;
    }
}
