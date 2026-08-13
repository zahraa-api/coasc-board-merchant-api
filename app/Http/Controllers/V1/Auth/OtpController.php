<?php

namespace App\Http\Controllers\V1\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\RequestOtpRequest;
use App\Http\Requests\V1\Auth\VerifyOtpRequest;
use App\Http\Resources\V1\MerchantResource;
use App\Services\Otp\RequestOtpService;
use App\Services\Otp\VerifyOtpService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class OtpController extends Controller
{
    public function __construct(
        private readonly RequestOtpService $requestOtpService,
        private readonly VerifyOtpService $verifyOtpService,
    ) {}

    #[OA\Post(
        path: '/api/v1/auth/request-otp',
        summary: 'Request a merchant login OTP',
        description: 'Generates a short-lived OTP, delivers it through OTPIQ when enabled, and stores only a hash for later verification.',
        tags: ['Mobile - Authentication'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/OtpRequest'),
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/OtpRequestedResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
            new OA\Response(response: 502, ref: '#/components/responses/BadGatewayResponse'),
        ]
    )]
    public function requestOtp(RequestOtpRequest $request): JsonResponse
    {
        $otpCode = $this->requestOtpService->request(
            $request->validated('phone_prefix'),
            $request->validated('phone'),
        );
        // ... (بعد التحقق من الـ Request)
if ($validator->fails()) {
    return $validator->errors();
}

// --- تم إصلاح الكود هنا ---
try {
    // هذا هو الجزء الذي يحتمل أن يسبب الخطأ (مثلاً الاتصال بـ OTPIQ)
    // ونقوم بتعريفه بداخل الـ try block
    $otpCode = $this->requestOtpService->request(
        $request->validated('phone_prefix'),
        $request->validated('phone'),
    );

    if (config('app.env') === 'local') {
        return response()->json([
            'status' => true,
            'code' => 200,
            'msg' => 'OTP sent successfully (Local Test Mode)',
            'data' => ['code' => '1234'] // يظهر بالاستجابة لتسهيل الاختبار
        ]);
    }

} catch (\Exception $e) {
    // --- هذا هو الجزء الذي يلتقط الخطأ ---
    // (تم إبقاء الكود الخاص بكِ كما هو هنا)
    return response()->json([
        'status' => false,
        'code' => 500,
        'msg' => 'Failed to send OTP: ' . $e->getMessage(),
        'data' => null
    ], 500);
}

return ApiResponse::sendResponse(200, 'OTP sent successfully', $otpCode ? ['dev_otp' => $otpCode] : null);
    }

    #[OA\Post(
        path: '/api/v1/auth/verify-otp',
        summary: 'Verify OTP and create a merchant session',
        description: 'Verifies the newest active OTP under a database lock, enforces attempt limits, creates the merchant when needed, records login context, and returns a Sanctum token.',
        tags: ['Mobile - Authentication'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/OtpVerificationRequest'),
        ),
        responses: [
            new OA\Response(response: 200, ref: '#/components/responses/OtpVerifiedResponse'),
            new OA\Response(response: 400, ref: '#/components/responses/BadRequestResponse'),
            new OA\Response(response: 403, ref: '#/components/responses/ForbiddenResponse'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, ref: '#/components/responses/RateLimitedResponse'),
        ]
    )]
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->verifyOtpService->verify(
            $request->validated(),
            $request->ip(),
            $request->userAgent(),
        );

        if (! $result->isSuccessful) {
            return ApiResponse::sendResponse($result->code, $result->message);
        }

        return ApiResponse::sendResponse(200, $result->message, [
            'merchant' => new MerchantResource($result->merchant),
            'token' => $result->token,
            'is_new_user' => $result->isNewUser,
        ]);
    }
}
