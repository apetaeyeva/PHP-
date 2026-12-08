<?php
declare(strict_types=1);

namespace App\Http;

use App\BookRepository;
use App\Http\Json\ApiException;
use App\Http\Json\BookValidator;
use App\Http\Json\JsonHelper;

final class BookApiController
{
    public function __construct(private BookRepository $repo) {}

    public function index(): never
    {
        $limit = null;
        if (isset($_GET['limit'])) {
            $rawLimit = $_GET['limit'];
            if (!ctype_digit((string)$rawLimit) || (int)$rawLimit < 1 || (int)$rawLimit > 1000) {
                throw new ApiException(400, 'invalid_limit');
            }
            $limit = (int)$rawLimit;
        }

        JsonHelper::respond(['data' => $this->repo->findAll($limit)], 200);
    }

    public function show(int $id): never
    {
        $book = $this->repo->findById($id);
        if ($book === null) {
            throw new ApiException(404, 'not_found');
        }
        JsonHelper::respond(['data' => $book], 200);
    }

    public function store(): never
    {
        $input = JsonHelper::readJson();
        $data = BookValidator::validate($input, false);
        $book = $this->repo->create($data);

        JsonHelper::respond(
            ['data' => $book],
            201,
            ['Location' => '/api/books/' . $book['id']]
        );
    }

    public function update(int $id): never
    {
        $input = JsonHelper::readJson();
        $data = BookValidator::validate($input, true);
        $book = $this->repo->update($id, $data);

        if ($book === null) {
            throw new ApiException(404, 'not_found');
        }

        JsonHelper::respond(['data' => $book], 200);
    }

    public function destroy(int $id): never
    {
        if (!$this->repo->delete($id)) {
            throw new ApiException(404, 'not_found');
        }

        http_response_code(204);
        exit;
    }
}
