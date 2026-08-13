<?php

namespace App\Http\Controllers\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ApproveCompanyVersionRequest;
use App\Http\Resources\V1\Admin\AdminCompanyResource;
use App\Models\Company;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OpenApi\Attributes as OA;

class AdminCompanyController extends Controller
{
    use AuthorizesRequests;

    #[OA\Get(
        path: '/api/v1/admin/companies',
        summary: 'List companies with optional filters',
        description: 'Returns a bounded paginated company list for dashboard review with optional status and merchant filters.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Companies'],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', description: 'Filter by status (pending-approval, verified)', required: false, schema: new OA\Schema(type: 'string', enum: ['pending-approval', 'verified'])),
            new OA\Parameter(name: 'merchant_id', in: 'query', description: 'Filter by specific merchant ID', required: false, schema: new OA\Schema(type: 'integer')),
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
        $this->authorize('viewAny', Company::class);

        $perPage = max(1, min((int) $request->input('per_page', 15), 100));

        $query = Company::query()
            ->with(['merchant', 'importLicense'])
            ->whereNull('deleted_at');

        if ($request->query('status') === 'pending-approval') {
            $query->where('is_verified', false)->where('is_archived', false);
        } elseif ($request->query('status') === 'verified') {
            $query->where('is_verified', true)->where('is_archived', false);
        }

        if ($request->filled('merchant_id')) {
            $query->where('merchant_id', $request->query('merchant_id'));
        }

        $companies = $query->orderByDesc('created_at')->paginate($perPage);

        return ApiResponse::sendResponse(200, 'Companies retrieved successfully', [
            'items' => AdminCompanyResource::collection($companies->items()),
            'pagination' => [
                'total' => $companies->total(),
                'per_page' => $companies->perPage(),
                'current_page' => $companies->currentPage(),
                'last_page' => $companies->lastPage(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/api/v1/admin/companies/{company}/approve-version',
        summary: 'Approve a new company version and archive the old one',
        description: 'Atomically verifies the selected draft version and archives its parent version when present.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Companies'],
        parameters: [
            new OA\Parameter(name: 'company', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    required: ['note'],
                    properties: [
                        new OA\Property(property: 'note', type: 'string'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
            new OA\Response(response: 500, ref: '#/components/responses/ServerErrorResponse'),
        ]
    )]
    public function approveVersion(ApproveCompanyVersionRequest $request, Company $company)
    {
        $this->authorize('update', $company);

        if ($company->is_verified) {
            return ApiResponse::sendResponse(422, 'Company version is already verified.');
        }

        try {
            DB::transaction(function () use ($company) {
                if ($company->parent_company_id) {
                    Company::where('id', $company->parent_company_id)
                        ->update([
                            'is_archived' => true,
                            'updated_at' => now(),
                        ]);
                }

                $company->update([
                    'is_verified' => true,
                    'is_archived' => false,
                ]);
            });
        } catch (\Throwable $e) {
            return ApiResponse::sendResponse(500, 'Failed to approve the company version.');
        }

        return ApiResponse::sendResponse(200, 'Company version approved successfully.');
    }

    #[OA\Get(
        path: '/api/v1/admin/companies/{company}/version-history',
        summary: 'Get version history for a specific company',
        description: 'Returns all versions in the selected company revision chain ordered by version descending.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Companies'],
        parameters: [
            new OA\Parameter(name: 'company', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/CompanyCollectionResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function versionHistory(Company $company)
    {
        $this->authorize('view', $company);

        $history = Company::query()
            ->with('importLicense')
            ->where(function ($query) use ($company) {
                $query->where('id', $company->id)
                    ->orWhere('parent_company_id', $company->id)
                    ->orWhere('parent_company_id', $company->parent_company_id)
                    ->orWhere('id', $company->parent_company_id);
            })
            ->orderByDesc('version')
            ->get();

        return ApiResponse::sendResponse(200, 'Version history retrieved successfully', AdminCompanyResource::collection($history));
    }

    #[OA\Delete(
        path: '/api/v1/admin/companies/{company}',
        summary: 'Soft-delete a company',
        description: 'Soft-deletes a company unless an attestation request references it.',
        security: [['sanctum' => []]],
        tags: ['Dashboard - Companies'],
        parameters: [
            new OA\Parameter(name: 'company', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/SuccessResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
            new OA\Response(response: 500, ref: '#/components/responses/ServerErrorResponse'),
        ]
    )]
    public function destroy(Company $company)
    {
        $this->authorize('delete', $company);

        if (Schema::hasTable('attestation_requests')) {
            $hasAttestations = DB::table('attestation_requests')
                ->where('company_id', $company->id)
                ->exists();

            if ($hasAttestations) {
                return ApiResponse::sendResponse(422, 'Cannot delete this company because it is linked to existing attestation requests');
            }
        }

        $deleted = $company->delete();

        if (! $deleted) {
            return ApiResponse::sendResponse(500, 'Failed to delete the company.');
        }

        return ApiResponse::sendResponse(200, 'Company deleted successfully');
    }
}
