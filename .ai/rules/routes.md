---
paths:
  - routes/api.php
---

# Routes

## Keep API routes on the standard response contract
Route closures must use ApiResponse::sendResponse() so status, code, msg, and data are always present.
