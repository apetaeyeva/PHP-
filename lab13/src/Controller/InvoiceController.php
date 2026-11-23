<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Repository\InvoiceRepository;
use App\Support\Csrf;
use App\Support\Flash;
use App\Validation\InvoiceValidator;
use App\View\Renderer;

/** Координирует HTTP-сценарии. Нет SQL и нет HTML-разметки. */
final readonly class InvoiceController
{
    private const EMPTY_INVOICE = [
        'number' => '',
        'student' => '',
        'amount' => '',
        'status' => 'pending',
    ];

    public function __construct(
        private InvoiceRepository $invoices,
        private Renderer $views,
    ) {}

    public function index(array $query): Response
    {
        $student = $query['student'] ?? '';
        $student = is_string($student) && $student !== '' ? $student : null;

        return $this->page('invoices/index', [
            'title' => 'Счета',
            'invoices' => $this->invoices->all($student),
            'students' => $this->invoices->students(),
            'filter' => $student ?? '',
        ]);
    }

    public function show(string $id): Response
    {
        $invoice = $this->invoices->find((int) $id);

        if ($invoice === null) {
            return $this->notFound();
        }

        return $this->page('invoices/show', [
            'title' => 'Счёт ' . $invoice['number'],
            'invoice' => $invoice,
        ]);
    }

    public function create(): Response
    {
        return $this->form(self::EMPTY_INVOICE, [], 'create');
    }

    public function store(array $input): Response
    {
        if (!Csrf::isValid($input['_csrf'] ?? null)) {
            return $this->forbidden();
        }

        [$errors, $data] = InvoiceValidator::validate($input);

        if ($errors === [] && $this->invoices->numberExists($data['number'])) {
            $errors['number'] = 'Счёт с таким номером уже существует.';
        }

        if ($errors !== []) {
            return $this->form($data, $errors, 'create', 422);
        }

        $id = $this->invoices->create($data);
        Flash::success('Счёт добавлен.');

        return Response::redirect('/invoices/' . $id);
    }

    public function edit(string $id): Response
    {
        $invoice = $this->invoices->find((int) $id);

        if ($invoice === null) {
            return $this->notFound();
        }

        return $this->form($invoice, [], 'edit');
    }

    public function update(string $id, array $input): Response
    {
        $invoice = $this->invoices->find((int) $id);

        if ($invoice === null) {
            return $this->notFound();
        }

        if (!Csrf::isValid($input['_csrf'] ?? null)) {
            return $this->forbidden();
        }

        [$errors, $data] = InvoiceValidator::validate($input);

        if ($errors === [] && $this->invoices->numberExists($data['number'], (int) $id)) {
            $errors['number'] = 'Счёт с таким номером уже существует.';
        }

        if ($errors !== []) {
            return $this->form(['id' => $invoice['id']] + $data, $errors, 'edit', 422);
        }

        $this->invoices->update((int) $id, $data);
        Flash::success('Изменения сохранены.');

        return Response::redirect('/invoices/' . (int) $id);
    }

    public function destroy(string $id, array $input): Response
    {
        $invoice = $this->invoices->find((int) $id);

        if ($invoice === null) {
            return $this->notFound();
        }

        if (!Csrf::isValid($input['_csrf'] ?? null)) {
            return $this->forbidden();
        }

        $this->invoices->delete((int) $id);
        Flash::success('Счёт удалён.');

        return Response::redirect('/invoices');
    }

    private function form(array $invoice, array $errors, string $mode, int $status = 200): Response
    {
        return $this->page('invoices/form', [
            'title' => $mode === 'create' ? 'Новый счёт' : 'Редактирование счёта',
            'invoice' => $invoice,
            'errors' => $errors,
            'mode' => $mode,
        ], $status);
    }

    private function notFound(): Response
    {
        return $this->page('errors/404', ['title' => 'Не найдено'], 404);
    }

    private function forbidden(): Response
    {
        return $this->page('errors/403', ['title' => 'Доступ запрещён'], 403);
    }

    private function page(string $template, array $data, int $status = 200): Response
    {
        return Response::html($this->views->render($template, $data), $status);
    }
}
