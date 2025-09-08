# FDA System API Inventory v2.0

## 📋 Overview

This document provides a comprehensive inventory of all API endpoints in the FDA Pharmacy System, with special focus on the new Citizen Complaints v2 implementation.

**Last Updated:** January 9, 2025  
**Version:** 2.0  
**Status:** Production Ready

---

## 🎯 API Versions

### Version 1 (Legacy)
- **Base URL:** `/api/`
- **Status:** Stable, Maintained
- **Usage:** Internal admin operations

### Version 2 (Current)
- **Base URL:** `/api/v2/`
- **Status:** Active Development
- **Usage:** Citizen-facing operations, Enhanced security

---

## 🔐 Authentication

### JWT Authentication
- **Endpoint:** `/api/auth/login`
- **Method:** POST
- **Headers:** `Content-Type: application/json`
- **Body:**
  ```json
  {
    "login": "username",
    "password": "password"
  }
  ```
- **Response:**
  ```json
  {
    "ok": true,
    "token": "jwt_token_here",
    "user": {
      "id": "user_id",
      "username": "username",
      "role": "citizen|admin|inspector"
    }
  }
  ```

### Token Refresh
- **Endpoint:** `/api/auth/refresh`
- **Method:** POST
- **Headers:** `Authorization: Bearer {token}`

### Logout
- **Endpoint:** `/api/auth/logout`
- **Method:** POST
- **Headers:** `Authorization: Bearer {token}`

---

## 👥 Citizen API v2

### Complaints Management

#### Create Complaint
- **Endpoint:** `/api/v2/citizen/complaints/`
- **Method:** POST
- **Authentication:** Required (Citizen role)
- **Rate Limit:** 20 requests/hour
- **Headers:**
  - `Authorization: Bearer {token}`
  - `Content-Type: application/json`
- **Body:**
  ```json
  {
    "title": "Complaint title",
    "category": "pricing|shortage|quality|staff_behavior|hygiene|other",
    "description": "Detailed description",
    "event_date": "2025-01-08",
    "event_time": "14:30",
    "pharmacy_name": "Pharmacy name",
    "severity": "low|medium|high",
    "priority": "normal|urgent|critical",
    "contact_name": "Contact name",
    "contact_phone": "09123456789",
    "contact_email": "email@example.com",
    "is_anonymous": false,
    "submit_type": "normal|urgent",
    "drug_name": "Drug name",
    "impact_type": "individual|public",
    "notify_via": ["inapp", "email", "sms"]
  }
  ```
- **Response:**
  ```json
  {
    "ok": true,
    "data": {
      "id": "complaint_v2_1234567890_1234",
      "tracking_code": "FD-ABC12345",
      "status": "submitted"
    }
  }
  ```

#### List Complaints
- **Endpoint:** `/api/v2/citizen/complaints/`
- **Method:** GET
- **Authentication:** Required (Citizen role)
- **Query Parameters:**
  - `limit`: Number of results (max 100)
  - `status`: Filter by status
  - `category`: Filter by category
- **Response:**
  ```json
  {
    "ok": true,
    "data": [
      {
        "id": "complaint_id",
        "tracking_code": "FD-ABC12345",
        "title": "Complaint title",
        "status": "submitted|in_review|resolved|closed",
        "created_at": "2025-01-08T10:30:00Z",
        "updated_at": "2025-01-08T10:30:00Z"
      }
    ]
  }
  ```

#### Update Complaint
- **Endpoint:** `/api/v2/citizen/complaints/{id}`
- **Method:** PATCH
- **Authentication:** Required (Citizen role)
- **Note:** Only draft complaints can be updated

### File Upload

#### Upload Files
- **Endpoint:** `/api/v2/citizen/complaints/files.php/{complaint_id}`
- **Method:** POST
- **Authentication:** Required (Citizen role)
- **Rate Limit:** 5 requests/hour
- **Content-Type:** `multipart/form-data`
- **Files:** Max 5 files, 5MB each
- **Supported Types:** JPEG, PNG, GIF, PDF, TXT, DOC, DOCX
- **Response:**
  ```json
  {
    "ok": true,
    "data": {
      "uploaded_files": 2,
      "failed_files": 0,
      "files": [
        {
          "original_name": "document.pdf",
          "stored_name": "complaint_v2_123_456.pdf",
          "file_size": 1024000,
          "forensic_hash": "sha256_hash"
        }
      ]
    }
  }
  ```

### Notifications

#### Get Notifications
- **Endpoint:** `/api/v2/citizen/notifications/`
- **Method:** GET
- **Authentication:** Required (Citizen role)
- **Query Parameters:**
  - `limit`: Number of notifications (max 100)
  - `unread_only`: Boolean
- **Response:**
  ```json
  {
    "ok": true,
    "data": [
      {
        "id": "notif_v2_123",
        "type": "complaint_created",
        "title": "شکایت جدید ثبت شد",
        "message": "شکایت شما با کد رهگیری FD-ABC123 ثبت شد",
        "is_read": false,
        "created_at": "2025-01-08T10:30:00Z"
      }
    ],
    "meta": {
      "unread_count": 5
    }
  }
  ```

#### Mark as Read
- **Endpoint:** `/api/v2/citizen/notifications/{id}/read`
- **Method:** PATCH
- **Authentication:** Required (Citizen role)

#### Server-Sent Events (SSE)
- **Endpoint:** `/api/v2/citizen/notifications/sse.php`
- **Method:** GET
- **Authentication:** Required (Citizen role)
- **Content-Type:** `text/event-stream`
- **Events:**
  - `connected`: Connection established
  - `notification`: New notification
  - `heartbeat`: Keep-alive
  - `close`: Connection closed

---

## 🏥 System Health & Monitoring

### Health Check
- **Endpoint:** `/api/v2/health.php`
- **Method:** GET
- **Authentication:** None
- **Response:**
  ```json
  {
    "ok": true,
    "data": {
      "overall": {
        "status": "healthy",
        "health_percentage": 100.0
      },
      "components": {
        "database": {"status": "healthy"},
        "filesystem": {"status": "healthy"},
        "memory": {"status": "healthy"},
        "feature_flags": {"status": "healthy"},
        "notifications": {"status": "healthy"},
        "api_endpoints": {"status": "healthy"}
      },
      "response_time": "9.71ms"
    }
  }
  ```

### Rollback Management
- **Endpoint:** `/api/v2/rollback.php`
- **Method:** GET, POST
- **Authentication:** Required (Admin role)
- **Permissions:** `system:rollback`

#### List Backups
- **Method:** GET
- **Endpoint:** `/api/v2/rollback.php`

#### Create Backup
- **Method:** POST
- **Endpoint:** `/api/v2/rollback.php/backup`
- **Body:**
  ```json
  {
    "version": "v2"
  }
  ```

#### Emergency Rollback
- **Method:** POST
- **Endpoint:** `/api/v2/rollback.php/rollback`
- **Body:**
  ```json
  {
    "backup_id": "backup_v2_2025-01-08_10-30-00",
    "confirm_token": "sha256_hash_of_EMERGENCY_ROLLBACK_YYYY-MM-DD"
  }
  ```

---

## 🔒 Security API

### Security Overview
- **Endpoint:** `/api/v2/security.php`
- **Method:** GET
- **Authentication:** Required (Admin role)
- **Permissions:** `security:manage`

### Rate Limiting

#### Get Statistics
- **Endpoint:** `/api/v2/security.php/rate-limit-stats`
- **Method:** GET
- **Query Parameters:**
  - `hours`: Hours to look back (max 168)

#### Get Rate Limit Info (Public)
- **Endpoint:** `/api/v2/security.php/rate-limit-info`
- **Method:** GET
- **Authentication:** None

#### Whitelist IP
- **Endpoint:** `/api/v2/security.php/whitelist-ip`
- **Method:** POST
- **Body:**
  ```json
  {
    "ip": "192.168.1.100",
    "reason": "Trusted admin IP"
  }
  ```

#### Blacklist IP
- **Endpoint:** `/api/v2/security.php/blacklist-ip`
- **Method:** POST
- **Body:**
  ```json
  {
    "ip": "192.168.1.200",
    "reason": "Suspicious activity",
    "duration": 3600
  }
  ```

### reCAPTCHA

#### Get Configuration (Public)
- **Endpoint:** `/api/v2/security.php/recaptcha-config`
- **Method:** GET
- **Authentication:** None
- **Response:**
  ```json
  {
    "ok": true,
    "data": {
      "enabled": true,
      "site_key": "6Lc...",
      "version": "v3",
      "theme": "light"
    }
  }
  ```

#### Verify reCAPTCHA
- **Endpoint:** `/api/v2/security.php/verify-recaptcha`
- **Method:** POST
- **Body:**
  ```json
  {
    "response": "recaptcha_response_token",
    "action": "submit_complaint",
    "min_score": 0.7
  }
  ```

### PII Masking

#### Mask Data
- **Endpoint:** `/api/v2/security.php/mask-data`
- **Method:** POST
- **Body:**
  ```json
  {
    "data": {
      "name": "John Doe",
      "phone": "09123456789",
      "email": "john@example.com"
    },
    "options": {
      "mask_char": "*",
      "preserve_length": true
    }
  }
  ```

---

## 📊 Rate Limits

| Endpoint Type | Requests | Window | Description |
|---------------|----------|--------|--------------|
| General API | 100 | 1 hour | General API requests |
| Authentication | 10 | 15 minutes | Login attempts |
| Complaints | 20 | 1 hour | Complaint submissions |
| File Upload | 5 | 1 hour | File uploads |
| Citizen API v2 | 50 | 1 hour | Citizen v2 endpoints |

---

## 🚨 Error Codes

### HTTP Status Codes
- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `405` - Method Not Allowed
- `429` - Too Many Requests
- `500` - Internal Server Error
- `503` - Service Unavailable

### Custom Error Codes
- `FEATURE_DISABLED` - Feature flag is disabled
- `VALIDATION_ERROR` - Input validation failed
- `ACCESS_DENIED` - Insufficient permissions
- `RATE_LIMIT_EXCEEDED` - Rate limit exceeded
- `COMPLAINT_NOT_FOUND` - Complaint not found
- `FILE_TOO_LARGE` - File size exceeds limit
- `INVALID_FILE_TYPE` - File type not allowed
- `RECAPTCHA_FAILED` - reCAPTCHA verification failed

---

## 🔧 Feature Flags

### Environment Variables
```bash
# Citizen Form v2
FEATURE_CITIZEN_FORM_V2=true
FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT=10
API_VERSION_CITIZEN=v2

# Security
RECAPTCHA_ENABLED=true
RECAPTCHA_SITE_KEY=6Lc...
RECAPTCHA_SECRET_KEY=6Lc...
RECAPTCHA_VERSION=v3

# Redis (Optional)
REDIS_ENABLED=false
```

---

## 📝 Request/Response Examples

### Successful Complaint Submission

**Request:**
```bash
curl -X POST http://localhost:8000/api/v2/citizen/complaints/ \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1Q..." \
  -H "Content-Type: application/json" \
  -d '{
    "title": "داروی تاریخ گذشته",
    "category": "quality",
    "description": "داروی خریداری شده تاریخ مصرف گذشته دارد",
    "event_date": "2025-01-08",
    "pharmacy_name": "داروخانه مرکزی",
    "severity": "high",
    "contact_name": "علی احمدی",
    "contact_phone": "09123456789",
    "is_anonymous": false,
    "notify_via": ["inapp", "sms"]
  }'
```

**Response:**
```json
{
  "ok": true,
  "data": {
    "id": "complaint_v2_1757367890_1234",
    "tracking_code": "FD-A1B2C3D4",
    "status": "submitted"
  }
}
```

### Rate Limit Exceeded

**Response:**
```json
{
  "ok": false,
  "error": "RATE_LIMIT_EXCEEDED",
  "message": "Rate limit exceeded. Please try again later.",
  "retry_after": 1800,
  "limit": 20,
  "window": 3600
}
```

**Headers:**
```
X-RateLimit-Limit: 20
X-RateLimit-Remaining: 0
X-RateLimit-Reset: 1757371490
Retry-After: 1800
```

---

## 🔄 Versioning Strategy

### API Versioning
- **URL Versioning:** `/api/v1/`, `/api/v2/`
- **Backward Compatibility:** v1 maintained for existing integrations
- **Deprecation Policy:** 6 months notice before removal
- **Feature Flags:** Gradual rollout with canary deployment

### Database Versioning
- **Separate Collections:** `complaints` (v1), `complaints_v2` (v2)
- **Migration Scripts:** Available in `/database/migrations/`
- **Rollback Support:** Automated rollback capabilities

---

## 📚 Additional Resources

- **Health Check:** `/api/v2/health.php`
- **API Status:** All endpoints operational
- **Documentation:** This file (API-Inventory.md)
- **Release Notes:** See RELEASE_NOTES.md
- **Security Policy:** See SECURITY.md

---

## 📞 Support

For API support and questions:
- **System Health:** Monitor `/api/v2/health.php`
- **Error Logs:** Check `/logs/` directory
- **Rate Limits:** Monitor via `/api/v2/security.php/rate-limit-stats`

---

*Last updated: January 9, 2025*  
*Version: 2.0*  
*Status: ✅ Production Ready*