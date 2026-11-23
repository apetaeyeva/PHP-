<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/** Единственное место проекта, где допускается SQL. */
final readonly class InvoiceRepository
{
    private const COLUMNS = 'id, number, student, amount, status';

    public function __construct(private PDO $pdo) {}

    /** Список счетов; обязательный фильтр варианта — по студенту. */
    public function all(?string $student = null): array
    {
        if ($student === null) {
            return $this->pdo->query(
                'SELECT ' . self::COLUMNS . ' FROM invoices ORDER BY id DESC'
            )->fetchAll();
        }

        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM invoices
             WHERE student = :student ORDER BY id DESC'
        );
        $stmt->execute(['student' => $student]);

        return $stmt->fetchAll();
    }

    /** Значения для выпадающего списка фильтра. */
    public function students(): array
    {
        return $this->pdo
            ->query('SELECT DISTINCT student FROM invoices ORDER BY student')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM invoices WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @param array{number:string,student:string,amount:string,status:string} $data */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO invoices (number, student, amount, status)
             VALUES (:number, :student, :amount, :status)'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array{number:string,student:string,amount:string,status:string} $data */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE invoices
             SET number = :number, student = :student, amount = :amount,
                 status = :status, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute($data + ['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM invoices WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /** Проверка уникальности номера (при update исключается текущая запись). */
    public function numberExists(string $number, ?int $exceptId = null): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM invoices
             WHERE number = :number AND id <> :except'
        );
        $stmt->execute(['number' => $number, 'except' => $exceptId ?? 0]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
