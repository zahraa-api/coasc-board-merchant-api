<?php

namespace App\Http\Controllers\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AttestationRequest;
use App\Models\Company;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\V1\Merchant\StoreAttestationRequest;
use App\Http\Requests\V1\Merchant\UpdateAttestationRequest;
class AttestationRequestController extends Controller
{
    public function summary()
    {
        $merchantId = Auth::id();

        $allCount = AttestationRequest::where('merchant_id', $merchantId)->count();
        $summary = [
            [
                'status_id' => 0,
                'status_name' => 'الجميع',
                'status_key' => 'all',
                'requests_count' => $allCount
            ]
        ];

        $statuses = Status::where('is_internal', 0)
            ->withCount(['attestationRequests' => function ($query) use ($merchantId) {
                $query->where('merchant_id', $merchantId);
            }])
            ->get();

        foreach ($statuses as $status) {
            $summary[] = [
                'status_id' => $status->id,
                'status_name' => $status->customer_label_ar,
                'status_key' => $status->key,
                'requests_count' => $status->attestation_requests_count
            ];
        }

        return response()->json(['data' => $summary]);
    }

    public function index(Request $request)
    {
        $merchantId = Auth::id();
        $perPage = $request->input('per_page', 15);

        $requests = AttestationRequest::with(['company', 'currency', 'status'])
            ->where('merchant_id', $merchantId)
            ->when($request->filled('status_id') && $request->status_id != 0, function ($query) use ($request) {
                $query->where('status_id', $request->status_id);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json($requests);
    }

    public function show($id)
    {
        $merchantId = Auth::id();

        $attestationRequest = AttestationRequest::with([
            'company',
            'currency',
            'status',
            'revisions.fieldCatalog',
            'historyLogs' => function ($query) {
                $query->where('comment_visibility', 'public')
                      ->orderBy('created_at', 'asc')
                      ->with('attachments');
            }
        ])
        ->where('merchant_id', $merchantId)
        ->findOrFail($id);

        return response()->json(['data' => $attestationRequest]);
    }

    public function store(StoreAttestationRequest $request)
    {
        $merchantId = Auth::id();

        return DB::transaction(function () use ($request, $merchantId) {
            $company = Company::where('id', $request->company_id)
                ->where('merchant_id', $merchantId)
                ->where('is_verified', 1)
                ->where('is_archived', 0)
                ->firstOrFail();

            $attestationRequest = AttestationRequest::create([
                'merchant_id' => $merchantId,
                'company_id' => $company->id,
                'status_id' => $request->status_id,
                'country_id' => $request->country_id,
                'currency_id' => $request->currency_id,
                'certificate_no' => $request->certificate_no,
                'certificate_of_origin_file' => $request->file('certificate_of_origin_file')?->store('uploads/attestations'),
                'invoice_file' => $request->file('invoice_file')?->store('uploads/attestations'),
            ]);

            $attestationRequest->historyLogs()->create([
                'new_status_id' => $attestationRequest->status_id,
                'actor_type' => 'merchant',
                'actor_id' => $merchantId,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'comment' => 'قام التاجر بتقديم طلب التصديق الجديد',
                'comment_visibility' => 'public',
            ]);

            return response()->json(['message' => 'Created successfully', 'data' => $attestationRequest], 201);
        });
    }

    public function update(UpdateAttestationRequest $request, AttestationRequest $attestationRequest)
    {
        $this->authorize('update', $attestationRequest);

        return DB::transaction(function () use ($request, $attestationRequest) {

            $updateData = $request->only([
                'certificate_no', 'invoice_amount'
            ]);

            if ($request->hasFile('certificate_of_origin_file')) {
                $updateData['certificate_of_origin_file'] = $request->file('certificate_of_origin_file')->store('uploads/attestations');
            }
            if ($request->hasFile('invoice_file')) {
                $updateData['invoice_file'] = $request->file('invoice_file')->store('uploads/attestations');
            }

            $attestationRequest->update($updateData);

            $attestationRequest->revisions()->where('is_resolved', 0)->update(['is_resolved' => 1]);

            $attestationRequest->historyLogs()->create([
                'new_status_id' => $attestationRequest->status_id,
                'actor_type' => 'merchant',
                'actor_id' => Auth::id(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'comment' => 'قام التاجر بتحديث البيانات وتصحيح الحقول المطلوبة',
                'comment_visibility' => 'public',
            ]);

            return response()->json(['message' => 'Updated successfully', 'data' => $attestationRequest]);
        });
    }

    public function destroy(AttestationRequest $attestationRequest)
    {
        $this->authorize('delete', $attestationRequest);
        $attestationRequest->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }
}
