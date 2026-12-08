<?php
declare(strict_types=1);

$baseUrl = 'http://127.0.0.1:8000';
$createdIds = [];

function callApi(
    string $method,
    string $path,
    mixed $body = null,
    string $contentType = 'application/json',
    bool $rawBody = false
): array {
    global $baseUrl;
    $ch = curl_init($baseUrl . $path);
    $responseHeaders = [];

    $headers = ['Accept: application/json'];
    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$responseHeaders): int {
            $len = strlen($header);
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                list($hName, $hValue) = $parts;
                $responseHeaders[strtolower(trim($hName))] = trim($hValue);
            }
            return $len;
        },
    ];

    if ($body !== null) {
        if ($contentType !== '') {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        $options[CURLOPT_POSTFIELDS] = $rawBody
            ? (string)$body
            : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);

    $raw = curl_exec($ch);
    if ($raw === false) {
        throw new RuntimeException('cURL error: ' . curl_error($ch));
    }

    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    return [$status, $raw, $responseHeaders];
}

function check(bool $ok, string $id, string $label, int $status, string $raw, array $headers = []): void
{
    if (!$ok) {
        echo "FAIL [$id] $label | HTTP $status | Body: $raw" . PHP_EOL;
        exit(1);
    }
    $loc = isset($headers['location']) ? " | Location: {$headers['location']}" : '';
    $allow = isset($headers['allow']) ? " | Allow: {$headers['allow']}" : '';
    echo "PASS [$id] $label (HTTP $status$loc$allow)" . PHP_EOL;
}

try {
    // T1: Список в пустой БД
    [$status, $raw, $headers] = callApi('GET', '/api/books');
    $json = json_decode($raw, true);
    check(
        $status === 200 && ($json['data'] ?? null) === [] && isset($headers['x-request-id']),
        'T1',
        'Список в пустой БД',
        $status,
        $raw,
        $headers
    );

    // T2: Корректное создание
    $code1 = 'BK' . random_int(1000, 9999);
    [$status, $raw, $headers] = callApi('POST', '/api/books', [
        'code' => $code1,
        'title' => 'Чистый код',
        'copies' => 10,
    ]);
    $json = json_decode($raw, true);
    $bookId = $json['data']['id'] ?? 0;
    if ($bookId > 0) {
        $createdIds[] = $bookId;
    }
    check(
        $status === 201 && is_int($bookId) && $bookId > 0 && ($headers['location'] ?? '') === "/api/books/$bookId",
        'T2',
        'Корректное создание',
        $status,
        $raw,
        $headers
    );

    // T3: Чтение созданной записи
    [$status, $raw, $headers] = callApi('GET', "/api/books/$bookId");
    $json = json_decode($raw, true);
    check(
        $status === 200 && ($json['data']['code'] ?? '') === $code1 && ($json['data']['copies'] ?? 0) === 10,
        'T3',
        'Чтение созданной записи',
        $status,
        $raw,
        $headers
    );

    // T4: Частичное изменение title
    [$status, $raw, $headers] = callApi('PATCH', "/api/books/$bookId", [
        'title' => 'Чистый код (2-е издание)',
    ]);
    $json = json_decode($raw, true);
    check(
        $status === 200 && ($json['data']['title'] ?? '') === 'Чистый код (2-е издание)' && ($json['data']['copies'] ?? 0) === 10,
        'T4',
        'Частичное изменение title',
        $status,
        $raw,
        $headers
    );

    // T5: Повтор PATCH тех же значений
    [$status, $raw, $headers] = callApi('PATCH', "/api/books/$bookId", [
        'title' => 'Чистый код (2-е издание)',
    ]);
    check(
        $status === 200,
        'T5',
        'Повтор PATCH тех же значений',
        $status,
        $raw,
        $headers
    );

    // T15: Повтор уникального code
    [$status, $raw, $headers] = callApi('POST', '/api/books', [
        'code' => $code1,
        'title' => 'Дубликат книги',
        'copies' => 5,
    ]);
    $json = json_decode($raw, true);
    check(
        $status === 409 && ($json['code'] ?? '') === 'duplicate_code',
        'T15',
        'Повтор уникального code',
        $status,
        $raw,
        $headers
    );

    // T6: Удаление
    [$status, $raw, $headers] = callApi('DELETE', "/api/books/$bookId");
    check(
        $status === 204 && $raw === '',
        'T6',
        'Удаление',
        $status,
        $raw,
        $headers
    );

    // T7: Повторное чтение удалённой записи
    [$status, $raw, $headers] = callApi('GET', "/api/books/$bookId");
    check(
        $status === 404,
        'T7',
        'Повторное чтение удалённой записи',
        $status,
        $raw,
        $headers
    );

    // T8: Сломанный JSON
    [$status, $raw, $headers] = callApi('POST', '/api/books', '{"code": "BK10', 'application/json', true);
    $json = json_decode($raw, true);
    check(
        $status === 400 && ($json['code'] ?? '') === 'invalid_json',
        'T8',
        'Сломанный JSON',
        $status,
        $raw,
        $headers
    );

    // T9: Тело [] или null
    [$status, $raw, $headers] = callApi('POST', '/api/books', '[]', 'application/json', true);
    $json = json_decode($raw, true);
    check(
        $status === 400 && ($json['code'] ?? '') === 'object_required',
        'T9',
        'Тело [] вместо объекта',
        $status,
        $raw,
        $headers
    );

    // T10: Content-Type text/plain
    [$status, $raw, $headers] = callApi('POST', '/api/books', '{"code":"BK100"}', 'text/plain', true);
    check(
        $status === 415,
        'T10',
        'Content-Type text/plain',
        $status,
        $raw,
        $headers
    );

    // T11: copies строкой или вне диапазона
    [$status, $raw, $headers] = callApi('POST', '/api/books', [
        'code' => 'BK200',
        'title' => 'Тест',
        'copies' => '10',
    ]);
    $json = json_decode($raw, true);
    check(
        $status === 422 && isset($json['errors']['copies']),
        'T11',
        'copies строкой (ожидается 422)',
        $status,
        $raw,
        $headers
    );

    // T12: POST пустого объекта
    [$status, $raw, $headers] = callApi('POST', '/api/books', '{}', 'application/json', true);
    check(
        $status === 422,
        'T12',
        'POST пустого объекта',
        $status,
        $raw,
        $headers
    );

    // T13: PATCH пустого объекта
    [$status, $raw, $headers] = callApi('PATCH', '/api/books/1', '{}', 'application/json', true);
    check(
        $status === 422,
        'T13',
        'PATCH пустого объекта',
        $status,
        $raw,
        $headers
    );

    // T14: Неизвестное поле или id
    [$status, $raw, $headers] = callApi('POST', '/api/books', [
        'id' => 999,
        'code' => 'BK300',
        'title' => 'Тест',
        'copies' => 5,
    ]);
    check(
        $status === 422,
        'T14',
        'Передача запрещённого поля id',
        $status,
        $raw,
        $headers
    );

    // T16: Запрещённый метод на известном пути
    [$status, $raw, $headers] = callApi('PUT', '/api/books');
    check(
        $status === 405 && isset($headers['allow']),
        'T16',
        'Запрещённый метод PUT на /api/books',
        $status,
        $raw,
        $headers
    );

    // T18: Граница copies 1 и 100
    [$statusMin, $rawMin, $headersMin] = callApi('POST', '/api/books', [
        'code' => 'MIN' . random_int(100, 999),
        'title' => 'Минимум копий',
        'copies' => 1,
    ]);
    $idMin = json_decode($rawMin, true)['data']['id'] ?? 0;
    if ($idMin > 0) {
        $createdIds[] = $idMin;
    }

    [$statusMax, $rawMax, $headersMax] = callApi('POST', '/api/books', [
        'code' => 'MAX' . random_int(100, 999),
        'title' => 'Максимум копий',
        'copies' => 100,
    ]);
    $idMax = json_decode($rawMax, true)['data']['id'] ?? 0;
    if ($idMax > 0) {
        $createdIds[] = $idMax;
    }

    check(
        $statusMin === 201 && $statusMax === 201,
        'T18',
        'Границы copies: 1 и 100',
        $statusMax,
        $rawMax,
        $headersMax
    );

    echo PHP_EOL . "Все автоматические сценарии (кроме T17) успешно пройдены!" . PHP_EOL;

} finally {
    foreach ($createdIds as $idToClean) {
        callApi('DELETE', "/api/books/$idToClean");
    }
}
