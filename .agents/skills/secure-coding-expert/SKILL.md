---
name: secure-coding-expert
description: Implement secure coding practices and protect applications from vulnerabilities. Use when users ask to secure code, prevent SQL injection, implement authentication securely, or fix security issues.
---

# Secure Coding Expert

Implement secure coding practices, protect against vulnerabilities, and build applications with enterprise-grade security.

## Overview
This skill helps you review code for security vulnerabilities, implement secure authentication, handle sensitive data properly, and follow OWASP security guidelines.

## When to Use
- Review code for vulnerabilities
- Implement secure authentication
- Fix OWASP Top 10 issues
- Secure API endpoints
- Handle sensitive data
- Implement encryption
- Set up security headers

## Common Vulnerabilities

### SQL Injection

**Vulnerable Code:**
```javascript
// NEVER DO THIS
const query = `SELECT * FROM users WHERE id = ${userId}`;
db.query(query);
```

**Secure Code:**
```javascript
// Use parameterized queries
const result = await db.query(
    'SELECT * FROM users WHERE id = $1',
    [userId]
);

// With Prisma
const user = await prisma.user.findUnique({
    where: { id: userId }
});
```

### Cross-Site Scripting (XSS)

**Vulnerable Code:**
```javascript
// NEVER DO THIS
element.innerHTML = userInput;
```

**Secure Code:**
```javascript
// Use textContent
element.textContent = userInput;

// Sanitize HTML if needed
import DOMPurify from 'dompurify';
element.innerHTML = DOMPurify.sanitize(userInput);
```

### Command Injection

**Vulnerable Code:**
```javascript
// NEVER DO THIS
exec(`ls ${userInput}`);
```

**Secure Code:**
```javascript
// Use Node APIs
const fs = require('fs');
const files = fs.readdirSync(userPath);

// Or sanitize strictly
const safeInput = userInput.replace(/[^a-zA-Z0-9-_]/g, '');
```

### Path Traversal

**Vulnerable Code:**
```javascript
// NEVER DO THIS
app.get('/files/:filename', (req, res) => {
    res.sendFile(__dirname + '/uploads/' + req.params.filename);
});
```

**Secure Code:**
```javascript
const path = require('path');

app.get('/files/:filename', (req, res) => {
    const filename = path.basename(req.params.filename);
    const safePath = path.join(__dirname, 'uploads', filename);

    // Prevent directory traversal
    if (!safePath.startsWith(__dirname + '/uploads')) {
        return res.status(403).json({ error: 'Access denied' });
    }

    res.sendFile(safePath);
});
```

## Secure Authentication

### Password Hashing
```javascript
import bcrypt from 'bcrypt';
import crypto from 'crypto';

async function hashPassword(password) {
    const salt = crypto.randomBytes(16).toString('hex');
    const hash = await bcrypt.hash(password + salt, 12);
    return `${salt}:${hash}`;
}

async function verifyPassword(password, storedHash) {
    const [salt, hash] = storedHash.split(':');
    const newHash = await bcrypt.hash(password + salt, 12);
    return hash === newHash;
}
```

### JWT Security
```javascript
import jwt from 'jsonwebtoken';

// Sign with expiration
const token = jwt.sign(
    {
        userId: user.id,
        email: user.email,
        role: user.role
    },
    process.env.JWT_SECRET,
    {
        expiresIn: '1h',
        issuer: 'my-app',
        audience: 'my-app-users'
    }
);

// Verify with strict validation
try {
    const decoded = jwt.verify(token, process.env.JWT_SECRET, {
        issuer: 'my-app',
        audience: 'my-app-users'
    });
} catch (err) {
    // Handle invalid/expired token
}
```

### Session Security
```javascript
app.use(session({
    secret: process.env.SESSION_SECRET,
    resave: false,
    saveUninitialized: false,
    cookie: {
        secure: true,        // HTTPS only
        httpOnly: true,      // No JavaScript access
        sameSite: 'strict',  // CSRF protection
        maxAge: 3600000      // 1 hour
    }
}));
```

## Input Validation

### Joi Schema
```javascript
import Joi from 'joi';

const userSchema = Joi.object({
    email: Joi.string().email().required(),
    password: Joi.string()
        .min(8)
        .pattern(/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])/)
        .required()
        .messages({
            'string.pattern.base': 'Password must contain uppercase, lowercase, number, and special character'
        }),
    age: Joi.number().integer().min(13).max(120).optional()
});

const validate = (schema) => (req, res, next) => {
    const { error } = schema.validate(req.body, { abortEarly: false });
    if (error) {
        return res.status(400).json({
            error: 'Validation failed',
            details: error.details.map(d => ({
                field: d.path.join('.'),
                message: d.message
            }))
        });
    }
    next();
};
```

### Sanitization
```javascript
import validator from 'validator';
import DOMPurify from 'dompurify';

const cleanInput = {
    email: validator.normalizeEmail(userInput.email),
    text: validator.escape(userInput.text),
    url: validator.isURL(userInput.url, { require_protocol: true }),
    html: DOMPurify.sanitize(userInput.html, { ALLOWED_TAGS: ['p', 'br', 'b', 'i'] })
};
```

## API Security

### Rate Limiting
```javascript
import rateLimit from 'express-rate-limit';

const apiLimiter = rateLimit({
    windowMs: 15 * 60 * 1000,
    max: 100,
    message: { error: 'Too many requests' }
});

const authLimiter = rateLimit({
    windowMs: 60 * 60 * 1000,
    max: 5,
    message: { error: 'Too many login attempts' }
});

app.use('/api', apiLimiter);
app.use('/api/auth/login', authLimiter);
app.use('/api/auth/register', authLimiter);
```

### CORS Configuration
```javascript
app.use(cors({
    origin: process.env.ALLOWED_ORIGINS?.split(','),
    credentials: true,
    methods: ['GET', 'POST', 'PUT', 'DELETE'],
    allowedHeaders: ['Content-Type', 'Authorization']
}));
```

### Security Headers
```javascript
import helmet from 'helmet';

app.use(helmet());  // Adds security headers

app.use(helmet.contentSecurityPolicy({
    directives: {
        defaultSrc: ["'self'"],
        scriptSrc: ["'self'", "'strict-dynamic'"],
        styleSrc: ["'self'", "'unsafe-inline'"],
        imgSrc: ["'self'", 'data:', 'https:'],
        connectSrc: ["'self'"],
        fontSrc: ["'self'"],
        objectSrc: ["'none'"],
        mediaSrc: ["'self'"],
        frameSrc: ["'none'"]
    }
}));

app.use(helmet.hsts({
    maxAge: 31536000,
    includeSubDomains: true,
    preload: true
}));
```

## Secrets Management

### Environment Variables
```env
# Database
DATABASE_URL=postgresql://user:password@localhost:5432/db

# Secrets (NEVER commit these)
JWT_SECRET=your-super-secret-jwt-key-min-32-chars
SESSION_SECRET=another-secure-secret-key
API_KEY=your-api-key
ENCRYPTION_KEY=32-byte-encryption-key-here

# External services
STRIPE_SECRET=sk_live_xxxxx
SENDGRID_API_KEY=SG.xxxxx
```

### Never Do This
```javascript
// BAD - Never hardcode secrets
const apiKey = 'sk_live_123456789';
const password = 'admin123';

// GOOD - Use environment variables
const apiKey = process.env.API_KEY;

// GOOD - Use secrets manager
import { getSecret } from './secrets-manager';
const apiKey = await getSecret('api_key');
```

## Data Protection

### Encryption
```javascript
import crypto from 'crypto';

const algorithm = 'aes-256-gcm';
const key = Buffer.from(process.env.ENCRYPTION_KEY, 'hex');

function encrypt(text) {
    const iv = crypto.randomBytes(16);
    const cipher = crypto.createCipheriv(algorithm, key, iv);
    let encrypted = cipher.update(text, 'utf8', 'hex');
    encrypted += cipher.final('hex');
    const authTag = cipher.getAuthTag().toString('hex');
    return { iv: iv.toString('hex'), encrypted, authTag };
}

function decrypt(encryptedData) {
    const decipher = crypto.createDecipheriv(
        algorithm,
        key,
        Buffer.from(encryptedData.iv, 'hex')
    );
    decipher.setAuthTag(Buffer.from(encryptedData.authTag, 'hex'));
    let decrypted = decipher.update(encryptedData.encrypted, 'hex', 'utf8');
    decrypted += decipher.final('utf8');
    return decrypted;
}
```

## Security Checklist
1. Input validation on all endpoints
2. Parameterized queries for database
3. Password hashing with bcrypt
4. JWT with expiration and validation
5. Rate limiting
6. HTTPS everywhere
7. Secure cookies
8. Security headers
9. Secrets in environment variables
10. Encrypt sensitive data
11. Log security events
12. Regular dependency updates
13. Security testing (OWASP ZAP)
14. Penetration testing
