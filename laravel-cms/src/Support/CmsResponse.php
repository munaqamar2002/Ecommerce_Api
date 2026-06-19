<?php

namespace HMsoft\Cms\Support;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class CmsResponse
{
    public function success(string $message = "", $data = [], int $code = 200, array $with = [], $pagination = null): Response|JsonResponse
    {
        return $this->format($message, $data, [], $code, true, $with, $pagination);
    }

    public function error(string $message = "", int $state = 500, array $errors = []): Response|JsonResponse
    {
        return $this->format($message, [], $errors, $state, false);
    }

    public function format($message, $data, $errors, $state, $success, $with = [], $pagination = null): Response|JsonResponse
    {
        return response()->json([
            "message"    => $message,
            "data"       => $data,
            "errors"     => $errors,
            "state"      => $state,
            "success"    => $success,
            "pagination" => $pagination,
            ...$with
        ], $state);
    }
}
