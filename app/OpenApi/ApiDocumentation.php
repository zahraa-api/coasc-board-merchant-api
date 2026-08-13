<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.1.0',
    title: 'COASC Board API',
    description: 'Versioned APIs for the COASC dashboard and merchant mobile application. Every JSON response uses the status/code/msg/data envelope.',
)]
#[OA\Server(url: L5_SWAGGER_CONST_HOST, description: 'Configured API server')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    description: 'Sanctum personal access token returned by OTP verification.',
    scheme: 'bearer',
    bearerFormat: 'Token',
)]
#[OA\Tag(name: 'System', description: 'Service health endpoints.')]
#[OA\Tag(name: 'Dashboard - Merchants', description: 'Dashboard administration of merchant accounts and login activity.')]
#[OA\Tag(name: 'Dashboard - Companies', description: 'Dashboard review, approval, history, and deletion of merchant companies.')]
#[OA\Tag(name: 'Mobile - Authentication', description: 'Merchant mobile OTP request and verification endpoints.')]
#[OA\Tag(name: 'Mobile - Profile', description: 'Authenticated merchant profile and address management.')]
#[OA\Tag(name: 'Mobile - Locations', description: 'Public province and district lookup data.')]
#[OA\Tag(name: 'Mobile - Companies', description: 'Authenticated merchant company registration and lifecycle management.')]
#[OA\Schema(
    schema: 'ApiSuccessResponse',
    required: ['status', 'code', 'msg', 'data'],
    properties: [
        new OA\Property(property: 'status', type: 'boolean', example: true),
        new OA\Property(property: 'code', type: 'integer', example: 200),
        new OA\Property(property: 'msg', type: 'string', example: 'Operation completed successfully.'),
        new OA\Property(property: 'data', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'ApiErrorResponse',
    required: ['status', 'code', 'msg', 'data'],
    properties: [
        new OA\Property(property: 'status', type: 'boolean', example: false),
        new OA\Property(property: 'code', type: 'integer', example: 400),
        new OA\Property(property: 'msg', type: 'string', example: 'Request failed.'),
        new OA\Property(property: 'data', nullable: true, example: null),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'ValidationErrorResponse',
    required: ['status', 'code', 'msg', 'data'],
    properties: [
        new OA\Property(property: 'status', type: 'boolean', example: false),
        new OA\Property(property: 'code', type: 'integer', example: 422),
        new OA\Property(property: 'msg', type: 'string', example: 'Validation failed.'),
        new OA\Property(
            property: 'data',
            type: 'object',
            example: ['phone' => ['The phone field is required.']],
            additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')),
        ),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'PaginationMeta',
    required: ['total', 'per_page', 'current_page', 'last_page'],
    properties: [
        new OA\Property(property: 'total', type: 'integer', example: 42),
        new OA\Property(property: 'per_page', type: 'integer', example: 15),
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'last_page', type: 'integer', example: 3),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'OtpRequest',
    required: ['phone_prefix', 'phone'],
    properties: [
        new OA\Property(property: 'phone_prefix', description: 'International dialing prefix including +.', type: 'string', example: '+964'),
        new OA\Property(property: 'phone', description: 'Subscriber number without the dialing prefix.', type: 'string', example: '7701234567'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'OtpVerificationRequest',
    required: ['phone_prefix', 'phone', 'otp_code'],
    properties: [
        new OA\Property(property: 'phone_prefix', type: 'string', example: '+964'),
        new OA\Property(property: 'phone', type: 'string', example: '7701234567'),
        new OA\Property(property: 'otp_code', type: 'string', example: '123456'),
        new OA\Property(property: 'latitude', type: 'number', format: 'float', nullable: true, example: 33.3152),
        new OA\Property(property: 'longitude', type: 'number', format: 'float', nullable: true, example: 44.3661),
        new OA\Property(property: 'location_accuracy', type: 'number', format: 'float', nullable: true, example: 12.5),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Province',
    required: ['id', 'name_ar', 'name_en', 'is_active'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name_ar', type: 'string', example: 'بغداد'),
        new OA\Property(property: 'name_en', type: 'string', example: 'Baghdad'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'District',
    required: ['id', 'province_id', 'name_ar', 'name_en', 'is_active'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 10),
        new OA\Property(property: 'province_id', type: 'integer', example: 1),
        new OA\Property(property: 'name_ar', type: 'string', example: 'الكرخ'),
        new OA\Property(property: 'name_en', type: 'string', example: 'Al-Karkh'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Merchant',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'New Merchant'),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
        new OA\Property(property: 'phone_prefix', type: 'string', example: '+964'),
        new OA\Property(property: 'phone', type: 'string', example: '7701234567'),
        new OA\Property(property: 'province', ref: '#/components/schemas/Province', nullable: true),
        new OA\Property(property: 'district', ref: '#/components/schemas/District', nullable: true),
        new OA\Property(property: 'address_details', type: 'string', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'is_blocked', type: 'boolean', example: false),
        new OA\Property(property: 'last_login_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Company',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'company_name', type: 'string', example: 'Example Trading Company'),
        new OA\Property(property: 'importer_code', type: 'string', example: 'IQ-IMP-123456'),
        new OA\Property(property: 'district', ref: '#/components/schemas/District'),
        new OA\Property(property: 'is_verified', type: 'boolean', example: false),
        new OA\Property(property: 'version', type: 'integer', example: 1),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
#[OA\Schema(schema: 'ProvinceCollection', type: 'array', items: new OA\Items(ref: '#/components/schemas/Province'))]
#[OA\Schema(schema: 'DistrictCollection', type: 'array', items: new OA\Items(ref: '#/components/schemas/District'))]
#[OA\Schema(schema: 'CompanyCollection', type: 'array', items: new OA\Items(ref: '#/components/schemas/Company'))]
#[OA\Schema(
    schema: 'OtpLoginData',
    required: ['merchant', 'token', 'is_new_user'],
    properties: [
        new OA\Property(property: 'merchant', ref: '#/components/schemas/Merchant'),
        new OA\Property(property: 'token', type: 'string', example: '1|sanctum-plain-text-token'),
        new OA\Property(property: 'is_new_user', type: 'boolean', example: true),
    ],
    type: 'object',
)]
#[OA\Response(
    response: 'SuccessResponse',
    description: 'Operation completed successfully.',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccessResponse'),
)]
#[OA\Response(
    response: 'CreatedResponse',
    description: 'Resource created successfully.',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccessResponse'),
)]
#[OA\Response(response: 'BadRequestResponse', description: 'Invalid request or OTP.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(response: 'UnauthenticatedResponse', description: 'Authentication is required.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(response: 'ForbiddenResponse', description: 'The action is forbidden.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(response: 'NotFoundResponse', description: 'The resource was not found.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(response: 'ValidationErrorResponse', description: 'The submitted data is invalid.', content: new OA\JsonContent(ref: '#/components/schemas/ValidationErrorResponse'))]
#[OA\Response(response: 'RateLimitedResponse', description: 'The configured request limit was exceeded.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(response: 'ServerErrorResponse', description: 'An unexpected server error occurred.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(response: 'BadGatewayResponse', description: 'The OTP delivery provider is unavailable.', content: new OA\JsonContent(ref: '#/components/schemas/ApiErrorResponse'))]
#[OA\Response(
    response: 'OtpRequestedResponse',
    description: 'OTP sent successfully. In non-production environments, data may contain dev_otp.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [
            new OA\Property(property: 'msg', type: 'string', example: 'OTP sent successfully'),
            new OA\Property(property: 'data', type: 'object', nullable: true, properties: [
                new OA\Property(property: 'dev_otp', type: 'string', example: '123456'),
            ]),
        ]),
    ]),
)]
#[OA\Response(
    response: 'OtpVerifiedResponse',
    description: 'OTP verified and merchant session created.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [
            new OA\Property(property: 'msg', type: 'string', example: 'Login successful'),
            new OA\Property(property: 'data', ref: '#/components/schemas/OtpLoginData'),
        ]),
    ]),
)]
#[OA\Response(
    response: 'MerchantResponse',
    description: 'Merchant operation completed successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Merchant')]),
    ]),
)]
#[OA\Response(
    response: 'MerchantCreatedResponse',
    description: 'Merchant created successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [
            new OA\Property(property: 'code', type: 'integer', example: 201),
            new OA\Property(property: 'msg', type: 'string', example: 'Merchant created successfully'),
            new OA\Property(property: 'data', ref: '#/components/schemas/Merchant'),
        ]),
    ]),
)]
#[OA\Response(
    response: 'CompanyResponse',
    description: 'Company operation completed successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Company')]),
    ]),
)]
#[OA\Response(
    response: 'CompanyCreatedResponse',
    description: 'Company created successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [
            new OA\Property(property: 'code', type: 'integer', example: 201),
            new OA\Property(property: 'msg', type: 'string', example: 'Company created successfully'),
            new OA\Property(property: 'data', ref: '#/components/schemas/Company'),
        ]),
    ]),
)]
#[OA\Response(
    response: 'CompanyCollectionResponse',
    description: 'Companies retrieved successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/CompanyCollection')]),
    ]),
)]
#[OA\Response(
    response: 'ProvinceCollectionResponse',
    description: 'Provinces retrieved successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/ProvinceCollection')]),
    ]),
)]
#[OA\Response(
    response: 'DistrictCollectionResponse',
    description: 'Districts retrieved successfully.',
    content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiSuccessResponse'),
        new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/DistrictCollection')]),
    ]),
)]
final class ApiDocumentation {}
