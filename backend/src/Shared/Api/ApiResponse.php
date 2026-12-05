<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ApiResponse
{
    public static function item(mixed $data, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse(['data' => $data], $status);
    }

    public static function list(PaginatedResult $result): JsonResponse
    {
        return new JsonResponse([
            'data' => $result->items,
            'meta' => [
                'page' => $result->page,
                'perPage' => $result->perPage,
                'total' => $result->total,
                'totalPages' => $result->totalPages(),
            ],
        ]);
    }

    public static function noContent(): Response
    {
        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}