# Data Inventory - FDA Audit System

**Document Version**: 1.0  
**Date**: 2025-01-07  
**Phase**: 0 - Discovery & Baseline  

## Overview

This document provides a comprehensive inventory of all data structures, models, and storage patterns currently implemented in the FDA Audit System. The system uses JSON file-based storage with well-defined data schemas.

## Storage Architecture

### Current Storage Model
- **Type**: JSON file-based storage
- **Location**: `/database/` directory
- **Access Pattern**: Load entire file → Process in memory → Save entire file
- **Concurrency**: File locking mechanism
- **Backup**: Manual file copying

### File Structure
```
database/
├── users.json              # User accounts and authentication
├── pharmacies.json         # Pharmacy master data
├── inspections.json        # Inspection records and results
├── complaints.json         # Complaint management data
├── violations.json         # Violation records and tracking
├── alerts.json             # System alerts and notifications
└── config.json             # System configuration
```

## Data Models

### User Model
**File**: `database/users.json`  
**Purpose**: User authentication and profile management  
**Estimated Records**: 50-100 users  
**Average Size**: 2KB per record  

```json
{
  "id": "uuid_string",
  "username": "string (unique)",
  "email": "string (unique)",
  "password_hash": "string (bcrypt)",
  "role": "admin|inspector|user",
  "status": "active|inactive|suspended",
  "profile": {
    "firstName": "string",
    "lastName": "string",
    "phone": "string",
    "avatar": "string (url)",
    "department": "string",
    "employee_id": "string"
  },
  "permissions": {
    "can_create_inspections": "boolean",
    "can_manage_users": "boolean",
    "can_view_reports": "boolean",
    "can_manage_pharmacies": "boolean"
  },
  "preferences": {
    "language": "fa|en",
    "theme": "light|dark",
    "notifications": {
      "email": "boolean",
      "push": "boolean",
      "sms": "boolean"
    }
  },
  "security": {
    "last_login": "datetime",
    "login_attempts": "number",
    "locked_until": "datetime|null",
    "password_changed_at": "datetime",
    "two_factor_enabled": "boolean",
    "recovery_codes": ["string"]
  },
  "created_at": "datetime",
  "updated_at": "datetime",
  "created_by": "user_id"
}
```

### Pharmacy Model
**File**: `database/pharmacies.json`  
**Purpose**: Pharmacy master data and licensing information  
**Estimated Records**: 1000-5000 pharmacies  
**Average Size**: 3KB per record  

```json
{
  "id": "uuid_string",
  "name": "string",
  "name_en": "string",
  "license_number": "string (unique)",
  "national_code": "string",
  "address": {
    "street": "string",
    "city": "string",
    "province": "string",
    "postal_code": "string",
    "coordinates": {
      "lat": "number",
      "lng": "number"
    }
  },
  "contact": {
    "phone": "string",
    "mobile": "string",
    "email": "string",
    "fax": "string",
    "website": "string"
  },
  "management": {
    "owner_name": "string",
    "manager_name": "string",
    "pharmacist_name": "string",
    "pharmacist_license": "string"
  },
  "license": {
    "issue_date": "date",
    "expiry_date": "date",
    "status": "active|expired|suspended|revoked",
    "issuing_authority": "string",
    "license_type": "retail|hospital|industrial"
  },
  "business": {
    "opening_hours": {
      "monday": {"open": "time", "close": "time"},
      "tuesday": {"open": "time", "close": "time"},
      "wednesday": {"open": "time", "close": "time"},
      "thursday": {"open": "time", "close": "time"},
      "friday": {"open": "time", "close": "time"},
      "saturday": {"open": "time", "close": "time"},
      "sunday": {"open": "time", "close": "time"}
    },
    "services": ["prescription|otc|consultation|delivery"],
    "specializations": ["string"],
    "insurance_accepted": ["string"]
  },
  "statistics": {
    "total_inspections": "number",
    "last_inspection_date": "date",
    "last_inspection_score": "number",
    "violation_count": "number",
    "complaint_count": "number",
    "compliance_rating": "A|B|C|D|F"
  },
  "status": "active|inactive|closed",
  "notes": "string",
  "created_at": "datetime",
  "updated_at": "datetime",
  "created_by": "user_id"
}
```

### Inspection Model
**File**: `database/inspections.json`  
**Purpose**: Inspection records and detailed results  
**Estimated Records**: 5000-20000 inspections  
**Average Size**: 15KB per record  

```json
{
  "id": "uuid_string",
  "inspection_number": "string (auto-generated)",
  "pharmacy_id": "uuid_string",
  "inspector_id": "uuid_string",
  "type": "routine|complaint|follow_up|random|license_renewal",
  "status": "scheduled|in_progress|completed|cancelled",
  "priority": "low|medium|high|urgent",
  "scheduled_date": "datetime",
  "started_at": "datetime",
  "completed_at": "datetime",
  "duration_minutes": "number",
  "checklist": [
    {
      "category": "string",
      "category_weight": "number",
      "items": [
        {
          "id": "string",
          "description": "string",
          "requirement": "string",
          "status": "pass|fail|na|pending",
          "score": "number",
          "max_score": "number",
          "notes": "string",
          "evidence": [
            {
              "type": "photo|document|video|audio",
              "filename": "string",
              "url": "string",
              "description": "string",
              "timestamp": "datetime"
            }
          ],
          "corrective_action_required": "boolean",
          "deadline": "date"
        }
      ]
    }
  ],
  "scoring": {
    "total_score": "number",
    "max_possible_score": "number",
    "percentage": "number",
    "grade": "A|B|C|D|F",
    "category_scores": {
      "category_name": {
        "score": "number",
        "max_score": "number",
        "percentage": "number"
      }
    }
  },
  "violations": ["violation_id"],
  "recommendations": "string",
  "inspector_notes": "string",
  "pharmacy_response": "string",
  "follow_up_required": "boolean",
  "follow_up_date": "date",
  "report_generated": "boolean",
  "report_url": "string",
  "created_at": "datetime",
  "updated_at": "datetime"
}
```

### Complaint Model
**File**: `database/complaints.json`  
**Purpose**: Public complaints and tracking  
**Estimated Records**: 1000-5000 complaints  
**Average Size**: 5KB per record  

```json
{
  "id": "uuid_string",
  "tracking_number": "string (auto-generated)",
  "pharmacy_id": "uuid_string",
  "complainant": {
    "name": "string",
    "phone": "string",
    "email": "string",
    "address": "string",
    "national_id": "string (optional)",
    "anonymous": "boolean"
  },
  "complaint": {
    "subject": "string",
    "description": "string",
    "category": "service|pricing|quality|safety|other",
    "subcategory": "string",
    "incident_date": "date",
    "severity": "low|medium|high|critical"
  },
  "evidence": [
    {
      "type": "photo|document|receipt|prescription",
      "filename": "string",
      "url": "string",
      "description": "string",
      "uploaded_at": "datetime"
    }
  ],
  "status": "new|acknowledged|investigating|resolved|closed|rejected",
  "priority": "low|medium|high|urgent",
  "assigned_to": "user_id",
  "investigation": {
    "started_at": "datetime",
    "notes": "string",
    "actions_taken": ["string"],
    "findings": "string",
    "resolution": "string",
    "inspection_scheduled": "boolean",
    "inspection_id": "uuid_string"
  },
  "timeline": [
    {
      "timestamp": "datetime",
      "action": "string",
      "description": "string",
      "user_id": "string",
      "user_name": "string"
    }
  ],
  "resolution": {
    "resolved_at": "datetime",
    "resolution_type": "corrected|warning|fine|closure|no_action",
    "description": "string",
    "complainant_satisfied": "boolean",
    "follow_up_required": "boolean"
  },
  "created_at": "datetime",
  "updated_at": "datetime"
}
```

### Violation Model
**File**: `database/violations.json`  
**Purpose**: Regulatory violations and corrective actions  
**Estimated Records**: 2000-10000 violations  
**Average Size**: 4KB per record  

```json
{
  "id": "uuid_string",
  "violation_number": "string (auto-generated)",
  "pharmacy_id": "uuid_string",
  "inspection_id": "uuid_string",
  "complaint_id": "uuid_string (optional)",
  "violation": {
    "category": "licensing|storage|dispensing|record_keeping|safety|other",
    "subcategory": "string",
    "description": "string",
    "regulation_reference": "string",
    "severity": "minor|major|critical",
    "risk_level": "low|medium|high|critical"
  },
  "status": "open|acknowledged|corrected|pending_verification|closed",
  "financial": {
    "fine_amount": "number",
    "fine_currency": "IRR",
    "payment_status": "pending|paid|waived|appealed",
    "payment_date": "date",
    "payment_reference": "string"
  },
  "corrective_action": {
    "required": "boolean",
    "description": "string",
    "deadline": "date",
    "status": "pending|in_progress|completed|overdue",
    "completion_date": "date",
    "verification_required": "boolean",
    "verified_by": "user_id",
    "verified_at": "datetime"
  },
  "evidence": [
    {
      "type": "photo|document|video|report",
      "filename": "string",
      "url": "string",
      "description": "string",
      "timestamp": "datetime"
    }
  ],
  "timeline": [
    {
      "timestamp": "datetime",
      "action": "string",
      "description": "string",
      "user_id": "string",
      "user_name": "string"
    }
  ],
  "appeal": {
    "appealed": "boolean",
    "appeal_date": "date",
    "appeal_reason": "string",
    "appeal_status": "pending|approved|rejected",
    "appeal_decision": "string",
    "decided_by": "user_id",
    "decided_at": "datetime"
  },
  "created_at": "datetime",
  "updated_at": "datetime",
  "created_by": "user_id"
}
```

### Alert Model
**File**: `database/alerts.json`  
**Purpose**: System alerts and notifications  
**Estimated Records**: 1000-5000 alerts  
**Average Size**: 1KB per record  

```json
{
  "id": "uuid_string",
  "type": "license_expiry|inspection_due|violation_deadline|complaint_escalation|system",
  "severity": "info|warning|error|critical",
  "title": "string",
  "message": "string",
  "target": {
    "type": "user|role|all",
    "target_id": "string (user_id or role name)"
  },
  "related_entity": {
    "type": "pharmacy|inspection|complaint|violation|user",
    "entity_id": "string"
  },
  "status": "active|acknowledged|resolved|dismissed",
  "auto_resolve": "boolean",
  "resolve_condition": "string",
  "actions": [
    {
      "label": "string",
      "action": "string",
      "url": "string"
    }
  ],
  "delivery": {
    "email": "boolean",
    "push": "boolean",
    "sms": "boolean",
    "in_app": "boolean"
  },
  "schedule": {
    "trigger_date": "datetime",
    "expiry_date": "datetime",
    "recurring": "boolean",
    "recurrence_pattern": "string"
  },
  "created_at": "datetime",
  "updated_at": "datetime",
  "acknowledged_at": "datetime",
  "acknowledged_by": "user_id"
}
```

## Data Relationships

### Primary Relationships
```
User (1) ──── (N) Inspection
User (1) ──── (N) Complaint (assigned)
Pharmacy (1) ──── (N) Inspection
Pharmacy (1) ──── (N) Complaint
Pharmacy (1) ──── (N) Violation
Inspection (1) ──── (N) Violation
Complaint (1) ──── (0..1) Inspection
Complaint (1) ──── (N) Violation
```

### Foreign Key Constraints (Logical)
- `inspection.pharmacy_id` → `pharmacy.id`
- `inspection.inspector_id` → `user.id`
- `complaint.pharmacy_id` → `pharmacy.id`
- `complaint.assigned_to` → `user.id`
- `violation.pharmacy_id` → `pharmacy.id`
- `violation.inspection_id` → `inspection.id`
- `violation.complaint_id` → `complaint.id`
- `alert.target_id` → `user.id` (when target.type = 'user')

## Data Validation Rules

### User Data
- Username: 3-50 characters, alphanumeric + underscore
- Email: Valid email format, unique
- Password: Minimum 8 characters, complexity requirements
- Role: Must be one of predefined roles

### Pharmacy Data
- License Number: Unique, format validation
- Coordinates: Valid latitude/longitude ranges
- Phone: Iranian phone number format
- Postal Code: Iranian postal code format

### Inspection Data
- Scheduled Date: Cannot be in the past
- Score: 0-100 range
- Status transitions: Defined state machine

### Complaint Data
- Tracking Number: Auto-generated, unique
- Priority: Auto-calculated based on category and severity
- Status transitions: Defined workflow

### Violation Data
- Fine Amount: Positive number
- Deadline: Must be future date
- Severity: Impacts fine calculation

## Data Storage Statistics

### Current Data Volume
- **Users**: ~50 records, ~100KB total
- **Pharmacies**: ~1000 records, ~3MB total
- **Inspections**: ~2000 records, ~30MB total
- **Complaints**: ~500 records, ~2.5MB total
- **Violations**: ~800 records, ~3.2MB total
- **Alerts**: ~200 records, ~200KB total

**Total Storage**: ~39MB

### Growth Projections
- **Annual Growth**: 50% increase in all entities
- **5-Year Projection**: ~300MB total storage
- **Peak Load**: 100 concurrent users

## Data Access Patterns

### Read Operations (Frequency)
1. Dashboard queries (high)
2. Pharmacy lookups (high)
3. Inspection details (medium)
4. User authentication (high)
5. Report generation (medium)

### Write Operations (Frequency)
1. Inspection updates (medium)
2. Complaint creation (low)
3. User activity logging (high)
4. Alert generation (medium)

## Data Quality Issues

### Current Challenges
1. **Inconsistent Data**: Manual data entry errors
2. **Duplicate Records**: No automatic deduplication
3. **Missing Relationships**: Orphaned records possible
4. **Data Validation**: Limited server-side validation
5. **Audit Trail**: No change tracking

### Data Integrity Risks
1. **Concurrent Access**: File locking limitations
2. **Backup/Recovery**: Manual process, prone to errors
3. **Data Corruption**: No transaction support
4. **Referential Integrity**: No foreign key enforcement

## Migration Considerations

### Database Migration Requirements
1. **Schema Design**: Normalize current JSON structure
2. **Data Transformation**: Convert JSON to relational format
3. **Relationship Enforcement**: Implement foreign keys
4. **Data Validation**: Add constraints and triggers
5. **Indexing Strategy**: Optimize for common queries

### Recommended Target Schema (PostgreSQL)
```sql
-- Core tables
CREATE TABLE users (...)
CREATE TABLE pharmacies (...)
CREATE TABLE inspections (...)
CREATE TABLE complaints (...)
CREATE TABLE violations (...)
CREATE TABLE alerts (...)

-- Junction tables
CREATE TABLE inspection_checklist_items (...)
CREATE TABLE evidence_files (...)
CREATE TABLE complaint_timeline (...)
CREATE TABLE violation_timeline (...)
```

---

**Total Data Models**: 6  
**Total Estimated Records**: 10,000-40,000  
**Current Storage Size**: ~39MB  
**Projected 5-Year Size**: ~300MB  

**Next Document**: Compatibility Plan

**Prepared by**: Enterprise Upgrade Team  
**Review Status**: Draft  
**Approval**: Pending