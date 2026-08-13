# General Best Practices

**Glob:** `**/*`

This rule applies universally across the entire codebase.

## Core Principles

1. **Clean Code**: Write code that is easy to read, understand, and modify. Use descriptive variable and method names. Keep functions small and focused on a single responsibility.
2. **Security**: Never trust user input. Always validate and sanitize data. Protect against common vulnerabilities (SQL injection, XSS, CSRF, IDOR). Ensure proper authorization is checked before every action.
3. **Maintainability**: Follow SOLID principles. Avoid hardcoding magic numbers or strings; use constants or configuration files. Write tests to verify functionality and prevent regressions.
4. **Best Practices**: Adhere strictly to Laravel conventions and best practices. Use the framework's built-in tools (Form Requests, Eloquent relationships, API Resources, Policies) instead of reinventing the wheel.
