<?php

declare(strict_types=1);

namespace App\Validation;

final class InvoiceValidator
{
    public const STATUSES = ['pending', 'paid', 'cancelled'];
    public const METHODS = ['card', 'cash', 'transfer'];

    /**
     * @param array<string, mixed> $input
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    public function validate(array $input): array
    {
        $number = strtoupper(trim((string) ($input['number'] ?? '')));
        $student = trim((string) ($input['student'] ?? ''));
        $amountRaw = str_replace(',', '.', trim((string) ($input['amount'] ?? '')));
        $status = (string) ($input['status'] ?? 'pending');

        $errors = [];

        if (!preg_match('/^[A-Z]{2,10}-[0-9]{3,6}$/', $number)) {
            $errors['number'] = 'Формат номера: INV-001.';
        }
        if ($student === '' || mb_strlen($student) > 120) {
            $errors['student'] = 'Студент обязателен, максимум 120 символов.';
        }

        $amount = null;
        if (!preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/', $amountRaw)
            || (float) $amountRaw <= 0
            || (float) $amountRaw > 10000000) {
            $errors['amount'] = 'Сумма: число больше 0 и не более 10 000 000, до двух знаков после точки.';
        } else {
            $amount = number_format((float) $amountRaw, 2, '.', '');
        }

        if (!in_array($status, self::STATUSES, true)) {
            $errors['status'] = 'Недопустимый статус.';
        }

        return [
            'data' => [
                'number' => $number,
                'student' => $student,
                'amount' => $amount,
                'status' => $status,
            ],
            'errors' => $errors,
        ];
    }

    public function isValidMethod(string $method): bool
    {
        return in_array($method, self::METHODS, true);
    }
}
