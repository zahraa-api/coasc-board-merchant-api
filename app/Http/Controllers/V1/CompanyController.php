<?php

namespace App\Http\Controllers\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Company\StoreCompanyRequest;
use App\Http\Requests\V1\Company\UpdateCompanyRequest;
use App\Http\Resources\V1\CompanyResource;
use App\Models\Company;
use App\Models\CompanyDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class CompanyController extends Controller
{
    use AuthorizesRequests;

    #[OA\Get(
        path: '/api/v1/companies',
        summary: 'List active companies for the authenticated merchant',
        description: 'Returns only the authenticated merchant’s active, non-archived companies with district and import-license data.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Companies'],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/CompanyCollectionResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function index()
    {
        $this->authorize('viewAny', Company::class);

        $companies = Company::query()
            ->where('merchant_id', auth()->id())
            ->active()
            ->with(['district', 'importLicense'])
            ->orderByDesc('id')
            ->get();

        return ApiResponse::sendResponse(200, 'Companies retrieved successfully', CompanyResource::collection($companies));
    }

    #[OA\Post(
        path: '/api/v1/companies',
        summary: 'Create a new company with import license',
        description: 'Creates an unverified first company version and stores its required PDF import license.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Companies'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['company_name', 'importer_code', 'district_id', 'import_license_file'],
                    properties: [
                        new OA\Property(property: 'company_name', type: 'string'),
                        new OA\Property(property: 'importer_code', type: 'string'),
                        new OA\Property(property: 'district_id', type: 'integer'),
                        new OA\Property(property: 'import_license_file', type: 'string', format: 'binary'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 201, ref: '#/components/responses/CompanyCreatedResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function store(StoreCompanyRequest $request)
    {
        $this->authorize('create', Company::class);

        $company = DB::transaction(function () use ($request) {
            $company = Company::create([
                'merchant_id' => auth()->id(),
                'company_name' => $request->company_name,
                'importer_code' => $request->importer_code,
                'district_id' => $request->district_id,
                'is_verified' => false,
                'version' => 1,
                'is_archived' => false,
            ]);

            $file = $request->file('import_license_file');
            $fileName = (string) Str::uuid7().'.'.$file->extension();
            $filePath = $file->storeAs('documents/companies', $fileName, 'local');

            CompanyDocument::create([
                'company_id' => $company->id,
                'document_type' => 'import_license',
                'file_path' => $filePath,
            ]);

            return $company;
        });

        $company->load(['district', 'importLicense']);

        return ApiResponse::sendResponse(201, 'Company created successfully', new CompanyResource($company));
    }

    #[OA\Get(
        path: '/api/v1/companies/{company}',
        summary: 'Get company details',
        description: 'Returns a company owned by the authenticated merchant with its district and import license.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Companies'],
        parameters: [
            new OA\Parameter(name: 'company', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/CompanyResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function show(Company $company)
    {
        $this->authorize('view', $company);

        $company->load(['district', 'importLicense']);

        return ApiResponse::sendResponse(200, 'Company retrieved successfully', new CompanyResource($company));
    }

    #[OA\Put(
        path: '/api/v1/companies/{company}',
        summary: 'Update a company (creates draft revision if verified)',
        description: 'Updates an unverified company in place or creates a new unverified revision when the current version is verified.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Companies'],
        parameters: [
            new OA\Parameter(name: 'company', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: 'company_name', type: 'string'),
                        new OA\Property(property: 'importer_code', type: 'string'),
                        new OA\Property(property: 'district_id', type: 'integer'),
                        new OA\Property(property: 'import_license_file', type: 'string', format: 'binary'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/CompanyResponse'),
            new OA\Response(response: 401, ref: '#/components/responses/UnauthenticatedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFoundResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $this->authorize('update', $company);

        $result = DB::transaction(function () use ($request, $company) {
            if ($company->is_verified) {
                // SCD Type 2: create a new draft revision
                $newCompany = Company::create([
                    'merchant_id' => $company->merchant_id,
                    'parent_company_id' => $company->id,
                    'company_name' => $request->input('company_name', $company->company_name),
                    'importer_code' => $request->input('importer_code', $company->importer_code),
                    'district_id' => $request->input('district_id', $company->district_id),
                    'is_verified' => false,
                    'version' => $company->version + 1,
                    'is_archived' => false,
                ]);

                $this->handleDocumentUpload($request, $newCompany, $company);

                return $newCompany;
            }

            // Not yet verified — update in-place
            $company->update($request->safe()->except('import_license_file'));
            $this->handleDocumentUpload($request, $company);

            return $company;
        });

        $result->load(['district', 'importLicense']);

        return ApiResponse::sendResponse(200, 'Company updated successfully', new CompanyResource($result));
    }

    #[OA\Delete(
        path: '/api/v1/companies/{company}',
        summary: 'Soft-delete a company (blocked if linked to attestation requests)',
        description: 'Soft-deletes an owned company unless an attestation request references it.',
        security: [['sanctum' => []]],
        tags: ['Mobile - Companies'],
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
        ]
    )]
    public function destroy(Company $company)
    {
        $this->authorize('delete', $company);

        // Guard: prevent deletion if attestation_requests table exists and has linked records
        if (Schema::hasTable('attestation_requests')) {
            $hasAttestations = DB::table('attestation_requests')
                ->where('company_id', $company->id)
                ->exists();

            if ($hasAttestations) {
                return ApiResponse::sendResponse(
                    422,
                    'Cannot delete this company because it is linked to existing attestation requests'
                );
            }
        }

        $company->delete(); // Soft delete

        return ApiResponse::sendResponse(200, 'Company deleted successfully');
    }

    /**
     * Handle import license file upload for a company.
     * Copies the existing license from the parent company if no new file is uploaded.
     */
    private function handleDocumentUpload(UpdateCompanyRequest $request, Company $targetCompany, ?Company $sourceCompany = null): void
    {
        if ($request->hasFile('import_license_file')) {
            $file = $request->file('import_license_file');
            $fileName = (string) Str::uuid7().'.'.$file->extension();
            $filePath = $file->storeAs('documents/companies', $fileName, 'local');

            CompanyDocument::create([
                'company_id' => $targetCompany->id,
                'document_type' => 'import_license',
                'file_path' => $filePath,
            ]);
        } elseif ($sourceCompany) {
            // Copy the existing license document reference to the new revision
            $existingDoc = $sourceCompany->importLicense;
            if ($existingDoc) {
                CompanyDocument::create([
                    'company_id' => $targetCompany->id,
                    'document_type' => 'import_license',
                    'file_path' => $existingDoc->file_path,
                    'company_class' => $existingDoc->company_class,
                    'license_holder_name' => $existingDoc->license_holder_name,
                    'issue_date' => $existingDoc->issue_date,
                    'expiry_date' => $existingDoc->expiry_date,
                    'ai_confidence_score' => $existingDoc->ai_confidence_score,
                ]);
            }
        }
    }
}
