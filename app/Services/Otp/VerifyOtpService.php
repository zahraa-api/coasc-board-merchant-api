<?php

namespace App\Services\Otp;

use App\Data\Otp\OtpVerificationResult;
use App\Models\Merchant;
use App\Models\MerchantLoginLog;
use App\Models\MerchantOtp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class VerifyOtpService
{
    /**
     * @param  array{
     *     phone_prefix: string,
     *     phone: string,
     *     otp_code: string,
     *     latitude?: float|int|null,
     *     longitude?: float|int|null,
     *     location_accuracy?: float|int|null
     * }  $data
     */
    public function verify(array $data, ?string $ipAddress, ?string $userAgent): OtpVerificationResult
    {
        return DB::transaction(function () use ($data, $ipAddress, $userAgent): OtpVerificationResult {
            $identifier = $data['phone_prefix'].$data['phone'];
            $otpRecord = MerchantOtp::query()
                ->where('identifier', $identifier)
                ->where('is_used', false)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if (! $otpRecord) {
                return OtpVerificationResult::failure(400, 'Invalid or expired OTP');
            }

            $merchant = Merchant::query()
                ->where('phone_prefix', $data['phone_prefix'])
                ->where('phone', $data['phone'])
                ->first();

            if (! Hash::check($data['otp_code'], $otpRecord->otp_code)) {
                $otpRecord->increment('attempts_count');

                if ($otpRecord->attempts_count >= $otpRecord->max_attempts) {
                    $otpRecord->update(['is_used' => true]);

                    if ($merchant) {
                        $merchant->update(['is_blocked' => true]);

                        return OtpVerificationResult::failure(403, 'Maximum attempts reached. Account blocked.');
                    }
                }

                return OtpVerificationResult::failure(400, 'Invalid OTP code');
            }

            $otpRecord->update(['is_used' => true]);

            $isNewUser = false;
            if (! $merchant) {
                $merchant = Merchant::create([
                    'name' => 'New Merchant',
                    'phone_prefix' => $data['phone_prefix'],
                    'phone' => $data['phone'],
                    'is_active' => true,
                ]);
                $isNewUser = true;
            }

            if ($merchant->is_blocked) {
                return OtpVerificationResult::failure(403, 'Account is blocked.');
            }

            $merchant->update(['last_login_at' => now()]);

            MerchantLoginLog::create([
                'identifier' => $identifier,
                'merchant_id' => $merchant->id,
                'is_success' => true,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'location_accuracy' => $data['location_accuracy'] ?? null,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            return OtpVerificationResult::success(
                $merchant,
                $merchant->createToken('merchant-mobile')->plainTextToken,
                $isNewUser
            );
        });
    }
}
