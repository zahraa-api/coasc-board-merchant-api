<?php

namespace App\Http\Controllers\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\DistrictResource;
use App\Http\Resources\V1\ProvinceResource;
use App\Models\District;
use App\Models\Province;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class LocationController extends Controller
{
    #[OA\Get(
        path: '/api/v1/locations/provinces',
        summary: 'Get active provinces',
        description: 'Returns active provinces ordered by Arabic name.',
        tags: ['Mobile - Locations'],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/ProvinceCollectionResponse'),
        ]
    )]
    public function provinces()
    {
        $provinces = Province::where('is_active', 1)
            ->orderBy('name_ar', 'ASC')
            ->get();

        return ApiResponse::sendResponse(200, 'Provinces retrieved', ProvinceResource::collection($provinces));
    }

    #[OA\Get(
        path: '/api/v1/locations/districts',
        summary: 'Get active districts by province',
        description: 'Returns active districts belonging to the requested province, ordered by Arabic name.',
        tags: ['Mobile - Locations'],
        parameters: [
            new OA\Parameter(name: 'province_id', in: 'query', description: 'Existing province identifier.', required: true, schema: new OA\Schema(type: 'integer', minimum: 1)),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/DistrictCollectionResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ]
    )]
    public function districts(Request $request)
    {
        $request->validate([
            'province_id' => 'required|exists:provinces,id',
        ]);

        $districts = District::where('province_id', $request->province_id)
            ->where('is_active', 1)
            ->orderBy('name_ar', 'ASC')
            ->get();

        return ApiResponse::sendResponse(200, 'Districts retrieved', DistrictResource::collection($districts));
    }
}
