<?php

namespace App\Http\Controllers\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Profile\UpdateAddressRequest;
use App\Http\Requests\V1\Profile\UpdateProfileRequest;
use App\Http\Resources\V1\MerchantResource;
use OpenApi\Attributes as OA;

class ProfileController extends Controller
{
    #[OA\Get(
        path: '/api/v1/profile',
        summary: 'Get merchant profile',
        description: 'Returns the authenticated merchant with loaded province and district details.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Profile'],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/MerchantResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function show()
    {
        $merchant = auth()->user()->load(['province', 'district']);

        return ApiResponse::sendResponse(200, 'Profile retrieved', new MerchantResource($merchant));
    }

    #[OA\Put(
        path: '/api/v1/profile',
        summary: 'Update merchant profile',
        description: 'Updates validated merchant identity and contact fields.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Profile'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'email', type: 'string'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/MerchantResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function update(UpdateProfileRequest $request)
    {
        $merchant = auth()->user();
        $merchant->update($request->validated());

        return ApiResponse::sendResponse(200, 'Profile updated successfully', new MerchantResource($merchant));
    }

    #[OA\Put(
        path: '/api/v1/profile/address',
        summary: 'Update merchant address',
        description: 'Updates the merchant address after validating that the district belongs to the selected province.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Profile'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'province_id', type: 'integer'),
                    new OA\Property(property: 'district_id', type: 'integer'),
                    new OA\Property(property: 'address_details', type: 'string'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/MerchantResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function updateAddress(UpdateAddressRequest $request)
    {
        $merchant = auth()->user();
        $merchant->update($request->validated());

        return ApiResponse::sendResponse(200, 'Address updated successfully', new MerchantResource($merchant));
    }
}
