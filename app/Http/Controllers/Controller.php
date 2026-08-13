<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

abstract class Controller
{
    #[OA\Get(
        path: '/api/ping',
        summary: 'Ping endpoint',
        description: 'Returns a success response to verify API is up and running.',
        tags: ['System'],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
        ]
    )]
    public function ping(): JsonResponse
    {
        return ApiResponse::sendResponse(200, 'API is operational.', []);
    }
}
