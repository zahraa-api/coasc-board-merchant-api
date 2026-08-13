<?php

namespace App\Http\Controllers\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\StoreMerchantRequest;
use App\Http\Requests\V1\Admin\UnblockMerchantRequest;
use App\Http\Requests\V1\Admin\UpdateMerchantRequest;
use App\Http\Resources\V1\Admin\AdminMerchantResource;
use App\Http\Resources\V1\Admin\MerchantLoginLogResource;
use App\Models\Merchant;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AdminMerchantController extends Controller
{
    use AuthorizesRequests;

    #[OA\Get(
        path: '/api/v1/admin/merchants',
        summary: 'List merchants with filtering and pagination',
        description: 'Returns a bounded paginated merchant list with optional location, blocked-state, and escaped text filters.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15, maximum: 100)),
            new OA\Parameter(name: 'province_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'district_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'is_blocked', in: 'query', required: false, schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function index(Request $request)
    {
        $this->authorize('viewAny', Merchant::class);

        // Cap per_page to prevent DoS via Pagination Limits
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));

        $query = Merchant::query()
            ->with(['province', 'district']);

        // Geo Filtering
        if ($request->filled('province_id')) {
            $query->where('province_id', $request->province_id);
        }
        if ($request->filled('district_id')) {
            $query->where('district_id', $request->district_id);
        }

        // Status Filtering
        if ($request->filled('is_blocked')) {
            $query->where('is_blocked', $request->boolean('is_blocked'));
        }

        // Search
        if ($request->filled('search')) {
            // Escape special LIKE characters for security (wildcard injection)
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $merchants = $query->orderByDesc('id')->paginate($perPage);

        return ApiResponse::sendResponse(200, 'Merchants retrieved successfully', [
            'items' => AdminMerchantResource::collection($merchants->items()),
            'pagination' => [
                'total' => $merchants->total(),
                'per_page' => $merchants->perPage(),
                'current_page' => $merchants->currentPage(),
                'last_page' => $merchants->lastPage(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/api/v1/admin/merchants',
        summary: 'Create a new merchant',
        description: 'Creates a merchant account from validated dashboard input.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'phone_prefix', 'phone'],
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'phone_prefix', type: 'string'),
                    new OA\Property(property: 'phone', type: 'string'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
                    new OA\Property(property: 'province_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'district_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'address_details', type: 'string', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, ref: '#/components/responses/MerchantCreatedResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function store(StoreMerchantRequest $request)
    {
        $this->authorize('create', Merchant::class);

        $merchant = Merchant::create($request->validated());
        $merchant->load(['province', 'district']);

        return ApiResponse::sendResponse(201, 'Merchant created successfully', new AdminMerchantResource($merchant));
    }

    #[OA\Get(
        path: '/api/v1/admin/merchants/{merchant}',
        summary: 'Get merchant details',
        description: 'Returns one merchant with province and district details.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        parameters: [
            new OA\Parameter(name: 'merchant', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/MerchantResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function show(Merchant $merchant)
    {
        $this->authorize('view', $merchant);

        $merchant->load(['province', 'district']);

        return ApiResponse::sendResponse(200, 'Merchant retrieved successfully', new AdminMerchantResource($merchant));
    }

    #[OA\Put(
        path: '/api/v1/admin/merchants/{merchant}',
        summary: 'Update an existing merchant',
        description: 'Updates the selected merchant using validated dashboard fields.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        parameters: [
            new OA\Parameter(name: 'merchant', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'phone_prefix', type: 'string'),
                    new OA\Property(property: 'phone', type: 'string'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
                    new OA\Property(property: 'province_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'district_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'address_details', type: 'string', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean', nullable: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/MerchantResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function update(UpdateMerchantRequest $request, Merchant $merchant)
    {
        $this->authorize('update', $merchant);

        $merchant->update($request->validated());
        $merchant->load(['province', 'district']);

        return ApiResponse::sendResponse(200, 'Merchant updated successfully', new AdminMerchantResource($merchant));
    }

    #[OA\Delete(
        path: '/api/v1/admin/merchants/{merchant}',
        summary: 'Soft-delete a merchant',
        description: 'Soft-deletes the selected merchant after policy authorization.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        parameters: [
            new OA\Parameter(name: 'merchant', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function destroy(Merchant $merchant)
    {
        $this->authorize('delete', $merchant);

        $merchant->delete(); // Soft delete

        return ApiResponse::sendResponse(200, 'Merchant deleted successfully');
    }

    #[OA\Get(
        path: '/api/v1/admin/merchants/{merchant}/login-locations',
        summary: 'Get GPS login logs for a merchant',
        description: 'Returns up to 50 most recent merchant login records that contain GPS coordinates.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        parameters: [
            new OA\Parameter(name: 'merchant', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function loginLocations(Merchant $merchant)
    {
        $this->authorize('view', $merchant);

        $logs = $merchant->loginLogs()
            ->whereNotNull('latitude')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return ApiResponse::sendResponse(200, 'Login locations retrieved successfully', MerchantLoginLogResource::collection($logs));
    }

    #[OA\Post(
        path: '/api/v1/admin/merchants/{merchant}/unblock',
        summary: 'Unblock a merchant',
        description: 'Clears the merchant block state, revokes existing tokens, and records the administrator and reason.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Merchants'],
        parameters: [
            new OA\Parameter(name: 'merchant', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['unblock_reason'],
                properties: [
                    new OA\Property(property: 'unblock_reason', type: 'string'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequestResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function unblock(UnblockMerchantRequest $request, Merchant $merchant)
    {
        $this->authorize('unblock', $merchant);

        if (! $merchant->is_blocked) {
            return ApiResponse::sendResponse(400, 'Merchant is not blocked');
        }

        $merchant->update([
            'is_blocked' => false,
            'blocked_at' => null,
            'blocked_reason' => null,
            'unblocked_by_employee_id' => auth()->id(), // the logged-in admin employee
        ]);

        // Ensure tokens are revoked when unblocked, just in case (optional but good practice)
        $merchant->tokens()->delete();

        // Pass unblock reason to the observer dynamically
        $merchant->audit_unblock_reason = $request->unblock_reason;

        return ApiResponse::sendResponse(200, 'Merchant unblocked successfully');
    }
}
