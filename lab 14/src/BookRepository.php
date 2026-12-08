<?php
declare(strict_types=1);

namespace App;

use App\Http\Json\ApiException;
use PDO;
use PDOException;

final class BookRepository
{
    public function __construct(private PDO $pdo) {}

    private function normalize(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'code' => (string)$row['code'],
            'title' => (string)$row['title'],
            'copies' => (int)$row['copies'],
        ];
    }

    private function isDuplicateError(PDOException $e): bool
    {
        $info = $e->errorInfo ?? [];
        $driverCode = count($info) >= 2 ? next($info) : 0;
        return $e->getCode() === '23000' && $driverCode === 1062;
    }

    public function findAll(?int $limit = null): array
    {
        if ($limit !== null) {
            $stmt = $this->pdo->prepare('SELECT id, code, title, copies FROM books ORDER BY id ASC LIMIT :limit');
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->pdo->query('SELECT id, code, title, copies FROM books ORDER BY id ASC');
        }

        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, code, title, copies FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->normalize($row) : null;
    }

    public function create(array $data): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO books (code, title, copies) VALUES (:code, :title, :copies)'
            );
            $stmt->execute($data);
        } catch (PDOException $e) {
            if ($this->isDuplicateError($e)) {
                throw new ApiException(409, 'duplicate_code');
            }
            throw $e;
        }

        $id = (int)$this->pdo->lastInsertId();
        return $this->findById($id);
    }

    public function update(int $id, array $data): ?array
    {
        if ($this->findById($id) === null) {
            return null;
        }

        $set = [];
        $params = ['id' => $id];
        foreach (['code', 'title', 'copies'] as $field) {
            if (array_key_exists($field, $data)) {
                $set[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        try {
            $sql = 'UPDATE books SET ' . implode(', ', $set) . ' WHERE id = :id';
            $this->pdo->prepare($sql)->execute($params);
        } catch (PDOException $e) {
            if ($this->isDuplicateError($e)) {
                throw new ApiException(409, 'duplicate_code');
            }
            throw $e;
        }

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
