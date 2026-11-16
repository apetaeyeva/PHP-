<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\ConflictException;
use App\Exception\DuplicateNumberException;
use App\Exception\NotFoundException;
use PDO;
use PDOException;

final readonly class InvoiceRepository
{
    private const SORT_ALLOWLIST = ['number', 'student', 'amount', 'status', 'created_at'];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param array{number: string, student: string, amount: string, status: string} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO invoices (number, student, amount, status)
             VALUES (:number, :student, :amount, :status)'
        );

        try {
            $stmt->execute($data);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, number, student, amount, status, created_at, updated_at
             FROM invoices WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function findAll(
        string $search = '',
        string $sort = 'number',
        int $limit = 20,
        int $offset = 0,
    ): array {
        if (!in_array($sort, self::SORT_ALLOWLIST, true)) {
            $sort = 'number';
        }

        // Имя столбца подставляется только из allowlist; значения — параметрами.
        // Один и тот же именованный параметр дважды при ATTR_EMULATE_PREPARES=false
        // недопустим, поэтому :search1 и :search2.
        $sql = "SELECT id, number, student, amount, status
                FROM invoices
                WHERE student LIKE :search1 OR number LIKE :search2
                ORDER BY $sort, id
                LIMIT :limit OFFSET :offset";

        $pattern = $this->likePattern($search);
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('search1', $pattern, PDO::PARAM_STR);
        $stmt->bindValue('search2', $pattern, PDO::PARAM_STR);
        $stmt->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function count(string $search = ''): int
    {
        $pattern = $this->likePattern($search);
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM invoices
             WHERE student LIKE :search1 OR number LIKE :search2'
        );
        $stmt->execute(['search1' => $pattern, 'search2' => $pattern]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{number: string, student: string, amount: string, status: string} $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE invoices
             SET number = :number, student = :student,
                 amount = :amount, status = :status
             WHERE id = :id'
        );

        try {
            $stmt->execute(['id' => $id] + $data);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        // rowCount() = 0 возможен и при записи прежних значений,
        // поэтому существование записи проверяется отдельно.
        return $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM invoices WHERE id = :id');

        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            throw $this->translate($e);
        }

        return $stmt->rowCount() === 1;
    }

    /**
     * Составная операция: перевод счёта в статус paid и запись платежа
     * применяются вместе или не применяются вообще.
     */
    public function payWithPayment(int $id, string $method): void
    {
        try {
            $this->pdo->beginTransaction();

            $select = $this->pdo->prepare(
                'SELECT status, amount FROM invoices WHERE id = :id FOR UPDATE'
            );
            $select->execute(['id' => $id]);
            $invoice = $select->fetch();

            if ($invoice === false) {
                throw new NotFoundException('Invoice not found');
            }
            if ($invoice['status'] !== 'pending') {
                throw new ConflictException('Invoice is not payable');
            }

            $update = $this->pdo->prepare(
                "UPDATE invoices SET status = 'paid' WHERE id = :id"
            );
            $update->execute(['id' => $id]);
            if ($update->rowCount() !== 1) {
                throw new \RuntimeException('Invoice status was not changed');
            }

            $payment = $this->pdo->prepare(
                'INSERT INTO payments (invoice_id, amount, method)
                 VALUES (:invoice_id, :amount, :method)'
            );
            $payment->execute([
                'invoice_id' => $id,
                'amount' => $invoice['amount'],
                'method' => $method,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /** @return list<array<string, mixed>> */
    public function paymentsFor(int $invoiceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, amount, method, created_at
             FROM payments WHERE invoice_id = :id ORDER BY id'
        );
        $stmt->execute(['id' => $invoiceId]);

        return $stmt->fetchAll();
    }

    private function likePattern(string $search): string
    {
        // Символы % и _ в пользовательском тексте трактуются буквально.
        return '%' . addcslashes($search, '\\%_') . '%';
    }

    private function translate(PDOException $e): \Throwable
    {
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return match ($driverCode) {
            1062 => new DuplicateNumberException('Duplicate invoice number', 0, $e),
            1451 => new ConflictException('Invoice has related payments', 0, $e),
            default => $e,
        };
    }
}
