<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Standard envelope for every API response:
 * { success: bool, message: string, data: mixed, meta?: object, errors?: object }
 */
class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        if ($data instanceof ResourceCollection && $data->resource instanceof LengthAwarePaginator) {
            $meta = array_merge(self::paginationMeta($data->resource), $meta);
            $data = $data->collection;
        } elseif ($data instanceof LengthAwarePaginator) {
            $meta = array_merge(self::paginationMeta($data), $meta);
            $data = $data->items();
        }

        if ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }

        $payload = ['success' => true, 'message' => $message, 'data' => $data];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function created(mixed $data = null, string $message = 'Created successfully.'): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function error(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        $payload = ['success' => false, 'message' => $message, 'data' => null];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /** @return array{pagination: array<string, int|null>} */
    public static function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return ['pagination' => [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ]];
    }

    public static function perPage(): int
    {
        $perPage = (int) request()->integer('per_page', config('realestate.pagination.default'));

        return max(1, min($perPage, config('realestate.pagination.max')));
    }
}
