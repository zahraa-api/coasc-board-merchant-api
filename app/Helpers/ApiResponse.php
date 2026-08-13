<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function sendResponse(int $code = 200, ?string $msg = null, mixed $data = null): JsonResponse
    {
        $response = [
            'status' => $code >= 200 && $code < 300,
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
        ];

        return response()->json($response, $code);
    }
}
