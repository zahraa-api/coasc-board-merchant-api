# API Response Convention

**Glob:** `app/Http/Controllers/**`

All API endpoints MUST return responses using `App\Helpers\ApiResponse::sendResponse()`.

## Usage

```php
use App\Helpers\ApiResponse;

// Success
return ApiResponse::sendResponse(200, 'Data retrieved successfully', $data);

// Error
return ApiResponse::sendResponse(422, 'Validation failed', $errors);

// Not found
return ApiResponse::sendResponse(404, 'Resource not found');
```

## Rules

1. Never use `response()->json()` directly in controllers. Always use `ApiResponse::sendResponse()`.
2. The method signature is `sendResponse(int $code, ?string $msg, mixed $data = null)`.
3. Every response follows this consistent envelope:
   ```json
   {
     "code": 200,
     "msg": "message here",
     "data": {}
   }
   ```
4. Use appropriate HTTP status codes: 200 for success, 201 for created, 401 for unauthenticated, 403 for forbidden, 404 for not found, 422 for validation errors, 429 for rate limited.
