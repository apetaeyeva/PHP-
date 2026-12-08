<?php
declare(strict_types=1);

namespace App\Http\Json;

use JsonException;
use stdClass;

final class JsonHelper
{
    public static function readJson(): array
    {
        $contentTypeParts = explode(';', $_SERVER['CONTENT_TYPE'] ?? '');
        $type = strtolower(trim((string)reset($contentTypeParts)));
        if ($type !== 'application/json') {
            throw new ApiException(415, 'unsupported_media_type');
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            throw new ApiException(400, 'empty_body');
        }

        if (strlen($raw) > 65536) {
            throw new ApiException(413, 'payload_too_large');
        }

        try {
            $value = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ApiException(400, 'invalid_json');
        }

        if (!$value instanceof stdClass) {
            throw new ApiException(400, 'object_required');
        }

        return get_object_vars($value);
    }

    public static function respond(array $body, int $status = 200, array $headers = []): never
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $json;
        exit;
    }
}
