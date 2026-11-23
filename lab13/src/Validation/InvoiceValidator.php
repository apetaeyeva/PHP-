<?php

declare(strict_types=1);

namespace App\Validation;

final class InvoiceValidator
{
    public const STATUSES = [
        'pending' => 'Ожидает оплаты',
        'paid' => 'Оплачен',
        'cancelled' => 'Отменён',
    ];

    /**
     * @return array{0: array<string,string>, 1: array{number:string,student:string,amount:string,status:string}}
     */
    public static function validate(array $input): array
    {
        $number = self::text($input['number'] ?? '');
        $student = self::text($input['student'] ?? '');
        $amount = str_replace(',', '.', self::text($input['amount'] ?? ''));
        $status = self::text($input['status'] ?? '');

        $errors = [];

        if (preg_match('/^[A-Za-z0-9-]{3,20}$/', $number) !== 1) {
            $errors['number'] = 'Номер: 3–20 символов (латиница, цифры, дефис).';
        }

        $length = mb_strlen($student);
        if ($length < 2 || $length > 120) {
            $errors['student'] = 'Студент: от 2 до 120 символов.';
        }

        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amount) !== 1 || (float) $amount <= 0) {
            $errors['amount'] = 'Сумма: положительное число, не более двух знаков после точки.';
        } else {
            $amount = number_format((float) $amount, 2, '.', '');
        }

        if (!array_key_exists($status, self::STATUSES)) {
            $errors['status'] = 'Выберите статус из списка.';
        }

        return [
            $errors,
            ['number' => $number, 'student' => $student, 'amount' => $amount, 'status' => $status],
        ];
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
