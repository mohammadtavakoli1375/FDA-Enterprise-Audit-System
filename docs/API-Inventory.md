# API Inventory - FDA Audit System

**Document Version**: 1.0  
**Date**: 2025-01-07  
**Phase**: 0 - Discovery & Baseline  

## Overview

This document provides a comprehensive inventory of all API endpoints currently implemented in the FDA Audit System. The system follows RESTful API design principles with JSON-based communication.

## Base Configuration

- **Base URL**: `{domain}/api/`
- **Content-Type**: `application/json`
- **Authentication**: JWT Bearer tokens
- **Rate Limiting**: 100 requests per minute per IP
- **CORS**: Configured for frontend domain

## Authentication Endpoints

### POST /api/auth/login.php
**Purpose**: User authentication  
**Authentication**: None required  
**Request Body**:
```json
{
  "username": "string",
  "password": "string"
}
```
**Response**:
```json
{
  "success": true,
  "token": "jwt_token_here",
  "refresh_token": "refresh_token_here",
  "user": {
    "id": "string",
    "username": "string",
    "role": "admin|inspector|user",
    "profile": {}
  }
}
```
**Status Codes**: 200, 401, 422, 429

### POST /api/auth/register.php
**Purpose**: User registration  
**Authentication**: Admin role required  
**Request Body**:
```json
{
  "username": "string",
  "password": "string",
  "email": "string",
  "role": "inspector|user",
  "profile": {
    "firstName": "string",
    "lastName": "string",
    "phone": "string"
  }
}
```
**Response**:
```json
{
  "success": true,
  "user_id": "string",
  "message": "User created successfully"
}
```
**Status Codes**: 201, 400, 401, 403, 422

### POST /api/auth/refresh.php
**Purpose**: Token refresh  
**Authentication**: Valid refresh token  
**Request Body**:
```json
{
  "refresh_token": "string"
}
```
**Response**:
```json
{
  "success": true,
  "token": "new_jwt_token",
  "refresh_token": "new_refresh_token"
}
```
**Status Codes**: 200, 401, 422

### POST /api/auth/logout.php
**Purpose**: User logout  
**Authentication**: JWT required  
**Request Body**: Empty  
**Response**:
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```
**Status Codes**: 200, 401

## User Management Endpoints

### GET /api/users/index.php
**Purpose**: List all users  
**Authentication**: Admin role required  
**Query Parameters**:
- `page`: integer (default: 1)
- `limit`: integer (default: 20)
- `role`: string (filter by role)
- `search`: string (search in username/email)

**Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": "string",
      "username": "string",
      "email": "string",
      "role": "string",
      "created_at": "datetime",
      "last_login": "datetime",
      "status": "active|inactive"
    }
  ],
  "pagination": {
    "current_page": 1,
    "total_pages": 5,
    "total_items": 100,
    "per_page": 20
  }
}
```
**Status Codes**: 200, 401, 403

### PUT /api/users/index.php
**Purpose**: Update user  
**Authentication**: JWT required (own profile or admin)  
**Request Body**:
```json
{
  "user_id": "string",
  "profile": {
    "firstName": "string",
    "lastName": "string",
    "phone": "string",
    "email": "string"
  },
  "role": "string" // Admin only
}
```
**Status Codes**: 200, 401, 403, 404, 422

## Pharmacy Management Endpoints

### GET /api/pharmacies/index.php
**Purpose**: List pharmacies  
**Authentication**: JWT required  
**Query Parameters**:
- `page`: integer
- `limit`: integer
- `search`: string
- `city`: string
- `status`: string
- `license_status`: string

**Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": "string",
      "name": "string",
      "license_number": "string",
      "address": {
        "street": "string",
        "city": "string",
        "postal_code": "string",
        "coordinates": {
          "lat": "number",
          "lng": "number"
        }
      },
      "contact": {
        "phone": "string",
        "email": "string",
        "manager": "string"
      },
      "license": {
        "issue_date": "date",
        "expiry_date": "date",
        "status": "active|expired|suspended"
      },
      "last_inspection": "date",
      "violation_count": "number",
      "status": "active|inactive"
    }
  ],
  "pagination": {}
}
```
**Status Codes**: 200, 401

### POST /api/pharmacies/index.php
**Purpose**: Create new pharmacy  
**Authentication**: Admin/Inspector role required  
**Request Body**: Pharmacy object (same structure as GET response)
**Status Codes**: 201, 401, 403, 422

### PUT /api/pharmacies/index.php
**Purpose**: Update pharmacy  
**Authentication**: Admin/Inspector role required  
**Status Codes**: 200, 401, 403, 404, 422

### GET /api/pharmacies/nearby.php
**Purpose**: Find nearby pharmacies  
**Authentication**: JWT required  
**Query Parameters**:
- `lat`: number (required)
- `lng`: number (required)
- `radius`: number (default: 5km)
- `limit`: integer (default: 10)

**Response**: Array of pharmacy objects with distance
**Status Codes**: 200, 401, 422

## Inspection Management Endpoints

### GET /api/inspections/list.php
**Purpose**: List inspections  
**Authentication**: JWT required  
**Query Parameters**:
- `page`: integer
- `limit`: integer
- `pharmacy_id`: string
- `inspector_id`: string
- `status`: string
- `date_from`: date
- `date_to`: date

**Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": "string",
      "pharmacy_id": "string",
      "pharmacy_name": "string",
      "inspector_id": "string",
      "inspector_name": "string",
      "inspection_date": "datetime",
      "status": "scheduled|in_progress|completed|cancelled",
      "type": "routine|complaint|follow_up|random",
      "score": "number",
      "violations_count": "number",
      "created_at": "datetime",
      "completed_at": "datetime"
    }
  ],
  "pagination": {}
}
```
**Status Codes**: 200, 401

### GET /api/inspections/get.php
**Purpose**: Get inspection details  
**Authentication**: JWT required  
**Query Parameters**:
- `id`: string (required)

**Response**:
```json
{
  "success": true,
  "data": {
    "id": "string",
    "pharmacy": {},
    "inspector": {},
    "inspection_date": "datetime",
    "status": "string",
    "type": "string",
    "checklist": [
      {
        "category": "string",
        "items": [
          {
            "id": "string",
            "description": "string",
            "status": "pass|fail|na",
            "notes": "string",
            "evidence": ["string"]
          }
        ]
      }
    ],
    "violations": [],
    "score": "number",
    "notes": "string",
    "recommendations": "string",
    "evidence_files": ["string"],
    "created_at": "datetime",
    "completed_at": "datetime"
  }
}
```
**Status Codes**: 200, 401, 404

### POST /api/inspections/create.php
**Purpose**: Create new inspection  
**Authentication**: Inspector/Admin role required  
**Request Body**: Inspection object
**Status Codes**: 201, 401, 403, 422

### PUT /api/inspections/create.php
**Purpose**: Update inspection  
**Authentication**: Inspector/Admin role required  
**Status Codes**: 200, 401, 403, 404, 422

## Complaint Management Endpoints

### GET /api/complaints/index.php
**Purpose**: List complaints  
**Authentication**: JWT required  
**Query Parameters**:
- `page`: integer
- `limit`: integer
- `status`: string
- `priority`: string
- `pharmacy_id`: string
- `date_from`: date
- `date_to`: date

**Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": "string",
      "tracking_number": "string",
      "pharmacy_id": "string",
      "pharmacy_name": "string",
      "complainant": {
        "name": "string",
        "phone": "string",
        "email": "string"
      },
      "subject": "string",
      "description": "string",
      "category": "string",
      "priority": "low|medium|high|urgent",
      "status": "new|investigating|resolved|closed",
      "assigned_to": "string",
      "created_at": "datetime",
      "updated_at": "datetime",
      "resolved_at": "datetime"
    }
  ],
  "pagination": {}
}
```
**Status Codes**: 200, 401

### POST /api/complaints/index.php
**Purpose**: Create new complaint  
**Authentication**: JWT required  
**Request Body**: Complaint object
**Status Codes**: 201, 401, 422

### PUT /api/complaints/index.php
**Purpose**: Update complaint  
**Authentication**: Inspector/Admin role required  
**Status Codes**: 200, 401, 403, 404, 422

### GET /api/complaints/track.php
**Purpose**: Track complaint by tracking number  
**Authentication**: None required  
**Query Parameters**:
- `tracking_number`: string (required)

**Response**: Complaint object with progress timeline
**Status Codes**: 200, 404

## Violation Management Endpoints

### GET /api/violations/index.php
**Purpose**: List violations  
**Authentication**: JWT required  
**Query Parameters**:
- `page`: integer
- `limit`: integer
- `pharmacy_id`: string
- `inspection_id`: string
- `severity`: string
- `status`: string
- `date_from`: date
- `date_to`: date

**Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": "string",
      "pharmacy_id": "string",
      "inspection_id": "string",
      "category": "string",
      "description": "string",
      "severity": "minor|major|critical",
      "status": "open|corrected|pending",
      "fine_amount": "number",
      "deadline": "date",
      "evidence": ["string"],
      "corrective_action": "string",
      "created_at": "datetime",
      "resolved_at": "datetime"
    }
  ],
  "pagination": {}
}
```
**Status Codes**: 200, 401

### POST /api/violations/index.php
**Purpose**: Create violation  
**Authentication**: Inspector/Admin role required  
**Status Codes**: 201, 401, 403, 422

### PUT /api/violations/index.php
**Purpose**: Update violation  
**Authentication**: Inspector/Admin role required  
**Status Codes**: 200, 401, 403, 404, 422

### GET /api/violations/reports.php
**Purpose**: Violation reports and statistics  
**Authentication**: JWT required  
**Query Parameters**:
- `period`: string (daily|weekly|monthly|yearly)
- `pharmacy_id`: string
- `category`: string

**Response**: Statistical data and charts
**Status Codes**: 200, 401

## Reporting Endpoints

### GET /api/reports/dashboard.php
**Purpose**: Dashboard statistics  
**Authentication**: JWT required  
**Response**:
```json
{
  "success": true,
  "data": {
    "overview": {
      "total_pharmacies": "number",
      "active_inspections": "number",
      "pending_complaints": "number",
      "open_violations": "number"
    },
    "recent_activity": [],
    "charts": {
      "inspections_trend": [],
      "violations_by_category": [],
      "compliance_score": []
    },
    "alerts": []
  }
}
```
**Status Codes**: 200, 401

### GET /api/reports/index.php
**Purpose**: Generate custom reports  
**Authentication**: JWT required  
**Query Parameters**:
- `type`: string (required)
- `format`: string (json|csv|pdf)
- `date_from`: date
- `date_to`: date
- Various filters based on report type

**Response**: Report data in requested format
**Status Codes**: 200, 401, 422

## Error Response Format

All endpoints follow consistent error response format:

```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human readable error message",
    "details": {}
  }
}
```

## Common Error Codes

- `INVALID_CREDENTIALS`: Authentication failed
- `TOKEN_EXPIRED`: JWT token expired
- `INSUFFICIENT_PERMISSIONS`: Access denied
- `VALIDATION_ERROR`: Input validation failed
- `RESOURCE_NOT_FOUND`: Requested resource not found
- `RATE_LIMIT_EXCEEDED`: Too many requests
- `INTERNAL_ERROR`: Server error

## API Security Features

1. **JWT Authentication**: All protected endpoints require valid JWT
2. **Role-Based Access**: Different access levels for different roles
3. **Rate Limiting**: 100 requests per minute per IP
4. **Input Validation**: Server-side validation for all inputs
5. **CORS Protection**: Configured for specific domains
6. **HTTPS Only**: All API calls must use HTTPS
7. **Request Logging**: All API requests are logged

## Performance Characteristics

- **Average Response Time**: <500ms
- **Concurrent Users**: Limited by file I/O operations
- **Data Transfer**: JSON compression enabled
- **Caching**: No caching implemented (file-based storage)

## Limitations

1. **Scalability**: File-based storage limits concurrent access
2. **Real-time**: No WebSocket or Server-Sent Events support
3. **Transactions**: No ACID transaction support
4. **Complex Queries**: Limited querying capabilities
5. **Caching**: No built-in caching mechanism

---

**Total Endpoints**: 23  
**Authentication Required**: 20  
**Public Endpoints**: 3  
**Admin Only**: 5  
**Inspector/Admin**: 8  

**Next Document**: Data Inventory

**Prepared by**: Enterprise Upgrade Team  
**Review Status**: Draft  
**Approval**: Pending