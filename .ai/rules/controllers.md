---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## Use the four-field API response envelope
All API responses must use ApiResponse::sendResponse() and include status (2xx=true), code, msg, and data. Framework-generated API errors are normalized in bootstrap/app.php; validation errors belong in data keyed by field.
