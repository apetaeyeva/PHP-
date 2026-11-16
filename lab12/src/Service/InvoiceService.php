<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ConflictException;
use App\Exception\NotFoundException;
use App\Repository\InvoiceRepository;
use App\Validation\InvoiceValidator;

final readonly class InvoiceService
{
    public function __construct(
        private InvoiceRepository $repository,
        private InvoiceValidator $validator,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array{id: ?int, errors: array<string, string>, data: array<string, mixed>}
     */
    public function create(array $input): array
    {
        $result = $this->validator->validate($input);
        if ($result['errors'] !== []) {
            return ['id' => null, 'errors' => $result['errors'], 'data' => $result['data']];
        }

        // Статус нового счёта определяет только система.
        $result['data']['status'] = 'pending';
        $id = $this->repository->create($result['data']);

        return ['id' => $id, 'errors' => [], 'data' => $result['data']];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<string, string>, data: array<string, mixed>}
     */
    public function update(int $id, array $input): array
    {
        $current = $this->repository->find($id);
        if ($current === null) {
            throw new NotFoundException('Invoice not found');
        }
        if ($current['status'] === 'paid') {
            throw new ConflictException('Paid invoice cannot be edited');
        }

        $result = $this->validator->validate($input);
        if ($result['errors'] === [] && $result['data']['status'] === 'paid') {
            $result['errors']['status'] = 'Статус «оплачен» ставится только операцией оплаты.';
        }
        if ($result['errors'] !== []) {
            return ['ok' => false, 'errors' => $result['errors'], 'data' => $result['data']];
        }

        $ok = $this->repository->update($id, $result['data']);

        return ['ok' => $ok, 'errors' => [], 'data' => $result['data']];
    }

    public function pay(int $id, string $method): void
    {
        if (!$this->validator->isValidMethod($method)) {
            throw new \InvalidArgumentException('Unknown payment method');
        }
        $this->repository->payWithPayment($id, $method);
    }
}
