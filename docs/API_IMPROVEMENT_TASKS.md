# API Improvement Plan

Last updated: 2026-08-09

This file is the handoff source of truth for the API improvement work. A task is checked only after implementation and verification. Notes identify the relevant files and any follow-up work.

## Phase 1 - Audit

- [x] Inventory API routes, guards, middleware, controllers, requests, resources, models, and tests.
  - Notes: 25 application routes were found. Public OTP/location routes, merchant Sanctum routes, and admin Sanctum routes are split under `routes/api/v1/`.
  - Files reviewed: `routes/api.php`, `routes/api/v1/*.php`, `app/Http/Controllers/**`, `app/Http/Requests/**`, `app/Http/Resources/**`, `config/auth.php`, `config/sanctum.php`, `tests/Feature/**`.
- [x] Audit response envelopes and framework-generated errors.
  - Notes: controller success/error responses use `ApiResponse`, but the helper lacks `status`; validation, authentication, authorization, not-found, and throttling responses bypass the project envelope.
  - Files reviewed: `app/Helpers/ApiResponse.php`, `bootstrap/app.php`, all API controllers and feature tests.
- [x] Audit OTP generation, storage, verification, and sensitive logging.
  - Notes: `OtpController` owns all business logic, stores hashed OTPs, uses row locking during verification, and returns a development OTP outside production. Plaintext OTP values are currently written to logs and no SMS provider is called.
  - Files reviewed: `app/Http/Controllers/V1/Auth/OtpController.php`, `app/Models/MerchantOtp.php`, OTP migration, requests, and `tests/Feature/Auth/OtpTest.php`.
- [x] Audit rate limiting.
  - Notes: a single hard-coded `otp` limiter applies the same 3-per-10-minute limits to request and verification routes. Authenticated routes have no named configurable API limiter. There is no login route in the current project.
  - Files reviewed: `app/Providers/AppServiceProvider.php`, `routes/api/v1/*.php`, `.env.example`.
- [x] Audit Swagger/OpenAPI configuration and generated output.
  - Notes: L5-Swagger 11.1 scans `app/`; endpoints have flat tags and mostly description-only responses. No reusable response, error, pagination, OTP request, or resource schemas exist.
  - Files reviewed: `config/l5-swagger.php`, controller attributes, `storage/api-docs/api-docs.json`.
- [x] Confirm framework/package versions and provider contract.
  - Notes: Laravel 13.24, Sanctum 4.3, L5-Swagger 11.1, swagger-php 6.5, and Pest 4.7. OTPIQ's official API uses `POST https://api.otpiq.com/api/sms`, Bearer authentication, an international phone number without `+`, `smsType=verification`, and `verificationCode`.

## Phase 2 - Standard API Responses

- [x] Add the required `status`, `code`, `msg`, and `data` fields to the shared response helper with explicit types.
  - Notes: `status` is true only for 2xx codes. Existing endpoint codes, messages, and `data` payloads remain intact.
  - Files: `app/Helpers/ApiResponse.php`, `routes/api.php`, `app/Http/Controllers/Controller.php`.
- [x] Standardize API validation, authentication, authorization, model-not-found, throttling, and unexpected error responses.
  - Notes: API exceptions now use the same envelope; validation errors are stored in `data` keyed by field. The renderer preserves prebuilt standardized responses such as named-limiter 429 responses.
  - Files: `bootstrap/app.php`, `app/Exceptions/Otp/*`.
- [x] Preserve existing endpoint HTTP codes, messages, and data shapes unless correcting an inconsistent framework-generated response.
  - Verification: full feature suite passes after updating validation assertions for the required envelope.
- [x] Add response-envelope tests for success and representative error paths.
  - Files: `tests/Feature/ApiResponseTest.php` and updated existing feature tests.

## Phase 3 - OTPIQ and OTP Architecture

- [x] Add OTPIQ configuration and `.env.example` entries without hard-coded credentials.
  - Files: `config/services.php`, `.env.example`, `phpunit.xml`.
- [x] Introduce an OTP delivery contract and an OTPIQ adapter with explicit connect/request timeouts, bounded retry behavior, and sanitized failure logging.
  - Files: `app/Contracts/Otp/OtpSender.php`, `app/Services/Otp/OtpiqService.php`, `app/Providers/AppServiceProvider.php`.
- [x] Add provider-specific exceptions and map provider outages to a safe standardized API error.
  - Notes: missing credentials, connection failures, and non-2xx OTPIQ responses map to a sanitized 502 response. Expected OTP exceptions are not double-reported.
  - Files: `app/Exceptions/Otp/*`, `bootstrap/app.php`.
- [x] Extract OTP request orchestration from the controller while preserving blocked-account and development-code behavior.
  - Files: `app/Services/Otp/RequestOtpService.php`, `app/Http/Controllers/V1/Auth/OtpController.php`.
- [x] Extract OTP verification/login orchestration from the controller while preserving transaction locking, attempt limits, merchant creation, login logging, and Sanctum token issuance.
  - Files: `app/Services/Otp/VerifyOtpService.php`, `app/Data/Otp/OtpVerificationResult.php`, `app/Http/Controllers/V1/Auth/OtpController.php`.
- [x] Remove all plaintext OTP logging and verify new log calls do not contain OTP codes or provider tokens.
  - Notes: source scanning and mocked-log assertions confirm the new implementation is sanitized. Historical `storage/logs` entries created by the old implementation still require secure rotation; they were not destructively removed by this change.
- [x] Add HTTP-faked tests for OTPIQ success, rejection, and connection failure.
  - Files: `tests/Unit/Otp/OtpiqServiceTest.php`, `tests/Feature/Auth/OtpTest.php`.

## Phase 4 - Configurable Rate Limiting

- [x] Add centralized API, OTP-request, OTP-verification, and login limiter configuration sourced from environment variables.
  - Files: `config/api.php`, `.env.example`.
  - Notes: a login limiter is registered for future use; the audited project currently has no password-login route.
- [x] Register named limiters with stable user/IP/phone keys and standardized 429 responses.
  - Files: `app/Providers/AppServiceProvider.php`.
- [x] Apply separate OTP limiters and an authenticated API limiter to the correct route groups.
  - Files: `routes/api/v1/public.php`, `routes/api/v1/merchant.php`, `routes/api/v1/admin.php`.
- [x] Verify enabled and disabled limiter behavior with automated tests.
  - Files: `tests/Feature/OtpRateLimitTest.php`.
- [x] Document all rate-limit settings in `.env.example`.

## Phase 5 - Swagger/OpenAPI

- [x] Define clear `Dashboard - ...` and `Mobile - ...` tag groups and descriptions.
  - Tags: Dashboard Merchants/Companies and Mobile Authentication/Profile/Locations/Companies, plus System.
- [x] Add reusable success, error, validation, pagination, OTP, merchant, company, and location schemas where they remove duplication.
  - File: `app/OpenApi/ApiDocumentation.php`.
- [x] Update every documented operation with improved summaries, descriptions, parameters/request bodies, authentication, response envelopes, and common error responses.
  - Files: all controllers under `app/Http/Controllers`.
- [x] Ensure response schemas and examples use the runtime `status`, `code`, `msg`, and `data` fields and real resource field names.
- [x] Regenerate `storage/api-docs/api-docs.json` and validate generation completes without warnings or errors.
  - Command: `php artisan l5-swagger:generate`.

## Phase 6 - Final Verification and Handoff

- [x] Inspect the final route table and middleware assignments.
  - Result: 25 routes; separate `otp-request` and `otp-verification` middleware and authenticated `api` throttling are attached as intended.
- [x] Run focused OTP, response, and rate-limiter tests.
  - Result: 19 focused tests passed with 59 assertions.
- [x] Run the full Pest suite.
  - Result: 56 tests passed with 152 assertions on 2026-08-09.
- [x] Run Laravel Pint on changed PHP files.
  - Result: `vendor/bin/pint --dirty --format agent` passes.
- [x] Run available dependency/security checks and review recent application logs for sensitive values.
  - Result: `composer audit --locked --no-interaction` reports no known advisories and `composer validate --strict --no-interaction` passes. New OTPIQ failure logs are sanitized; historical plaintext OTP log entries predate this change.
- [x] Review the final diff for accidental contract changes and update this file with completed tasks, changed files, verification results, and remaining work.

## Current Remaining Work

Code implementation and automated verification are complete.

Operational follow-up:

- [ ] Configure `OTPIQ_TOKEN` and `OTPIQ_ENABLED=true` in a staging secret store, then perform a real delivery smoke test with an OTPIQ development key.
- [ ] Securely rotate or remove historical application logs containing plaintext OTP entries produced before this refactor, according to the deployment retention policy.
