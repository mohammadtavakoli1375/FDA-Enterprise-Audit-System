# Current Architecture - FDA Audit System

**Document Version**: 1.0  
**Date**: 2025-01-07  
**Phase**: 0 - Discovery & Baseline  

## Executive Summary

The FDA Audit System is currently implemented as a **Progressive Web Application (PWA)** with a clear separation between frontend and backend components. The system uses a **JSON file-based storage** approach with a **RESTful API** architecture.

## High-Level Architecture

```
┌─────────────────┐    HTTP/HTTPS     ┌─────────────────┐
│                 │ ◄──────────────► │                 │
│   Frontend      │                   │   Backend       │
│   React 18 TS   │                   │   PHP 8.2+     │
│   PWA           │                   │   RESTful API   │
│                 │                   │                 │
└─────────────────┘                   └─────────────────┘
                                              │
                                              ▼
                                    ┌─────────────────┐
                                    │                 │
                                    │   JSON Files    │
                                    │   File System   │
                                    │   Storage       │
                                    │                 │
                                    └─────────────────┘
```

## Frontend Architecture

### Technology Stack
- **Framework**: React 18 with TypeScript
- **Build Tool**: Vite
- **Styling**: Tailwind CSS
- **State Management**: Zustand
- **HTTP Client**: Axios with React Query
- **UI Components**: Radix UI
- **Icons**: Lucide React
- **PWA**: Service Worker with Workbox
- **Routing**: React Router v6

### Directory Structure
```
frontend/
├── src/
│   ├── components/          # Reusable UI components
│   │   ├── ui/             # Base UI components (Radix)
│   │   ├── forms/          # Form components
│   │   ├── layouts/        # Layout components
│   │   └── charts/         # Chart components (Recharts)
│   ├── pages/              # Page components
│   │   ├── auth/           # Authentication pages
│   │   ├── dashboard/      # Dashboard pages
│   │   ├── pharmacies/     # Pharmacy management
│   │   ├── inspections/    # Inspection pages
│   │   ├── complaints/     # Complaint management
│   │   └── reports/        # Reporting pages
│   ├── services/           # API services
│   ├── store/              # Zustand stores
│   ├── types/              # TypeScript type definitions
│   ├── utils/              # Utility functions
│   └── hooks/              # Custom React hooks
├── public/                 # Static assets
│   ├── icons/              # PWA icons
│   └── manifest.json       # PWA manifest
└── dist/                   # Build output
```

### Key Features
- **Progressive Web App**: Installable, offline-capable
- **Responsive Design**: Mobile-first with RTL support
- **Offline-First**: Service Worker caching strategy
- **Type Safety**: Full TypeScript implementation
- **Performance**: Code splitting and lazy loading

## Backend Architecture

### Technology Stack
- **Language**: PHP 8.2+
- **Architecture**: RESTful API
- **Authentication**: JWT with refresh tokens
- **Storage**: JSON file-based database
- **Security**: Rate limiting, input validation, CORS
- **Logging**: File-based logging system

### Directory Structure
```
api/
├── auth/                   # Authentication endpoints
│   ├── login.php
│   ├── register.php
│   ├── refresh.php
│   └── logout.php
├── pharmacies/             # Pharmacy management
│   ├── index.php
│   └── nearby.php
├── inspections/            # Inspection management
│   ├── create.php
│   ├── get.php
│   └── list.php
├── complaints/             # Complaint management
│   ├── index.php
│   └── track.php
├── violations/             # Violation management
│   ├── index.php
│   └── reports.php
├── reports/                # Reporting endpoints
│   ├── dashboard.php
│   └── index.php
└── users/                  # User management
    └── index.php

backend/
├── config.php              # Configuration
├── models/                 # Data models
│   ├── Database.php
│   ├── User.php
│   ├── Pharmacy.php
│   ├── Inspection.php
│   ├── Complaint.php
│   └── Violation.php
├── middleware/             # Middleware
│   └── Auth.php
├── utils/                  # Utilities
│   ├── JWT.php
│   ├── Security.php
│   └── ErrorHandler.php
└── logs/                   # Log files
```

### API Design Patterns
- **RESTful Endpoints**: Standard HTTP methods (GET, POST, PUT, DELETE)
- **JSON Communication**: All requests/responses in JSON format
- **JWT Authentication**: Stateless authentication with refresh tokens
- **Error Handling**: Consistent error response format
- **Rate Limiting**: Protection against abuse

## Data Storage Architecture

### Current Storage Model
- **Type**: JSON file-based storage
- **Location**: `/database/` directory
- **Structure**: Separate JSON files per entity type

### Data Files
```
database/
├── users.json              # User accounts and profiles
├── pharmacies.json         # Pharmacy information
├── inspections.json        # Inspection records
├── complaints.json         # Complaint records
├── violations.json         # Violation records
└── alerts.json             # System alerts
```

### Data Access Pattern
1. **Read**: Load entire JSON file into memory
2. **Process**: Manipulate data in PHP arrays
3. **Write**: Save entire array back to JSON file
4. **Concurrency**: File locking mechanism

## Security Architecture

### Authentication & Authorization
- **JWT Tokens**: HMAC-SHA256 signed tokens
- **Refresh Tokens**: Separate long-lived tokens
- **Role-Based Access**: Admin, Inspector, User roles
- **Session Management**: Stateless with token validation

### Security Measures
- **Input Validation**: Server-side validation for all inputs
- **SQL Injection Prevention**: Not applicable (JSON storage)
- **XSS Protection**: Output encoding and CSP headers
- **CSRF Protection**: Token-based protection
- **Rate Limiting**: Request throttling per IP
- **HTTPS Enforcement**: SSL/TLS encryption

## Performance Characteristics

### Current Performance Metrics
- **Frontend Bundle Size**: ~2MB (optimized)
- **API Response Time**: <500ms (typical)
- **PWA Load Time**: <3 seconds
- **Lighthouse Score**: 90+
- **Offline Capability**: Full offline functionality

### Scalability Limitations
- **File I/O Bottleneck**: JSON file operations don't scale
- **Memory Usage**: Entire datasets loaded into memory
- **Concurrent Access**: Limited by file locking
- **Search Performance**: Linear search through JSON arrays
- **Data Size Limits**: Performance degrades with large datasets

## Deployment Architecture

### Current Deployment Options
- **Development**: Local PHP server + Vite dev server
- **Production**: Static hosting (Netlify/Vercel) + PHP hosting
- **PWA Distribution**: Web-based installation

### Infrastructure Requirements
- **Frontend**: Static file hosting with HTTPS
- **Backend**: PHP 8.2+ hosting with file write permissions
- **Storage**: File system access for JSON files
- **SSL**: HTTPS certificate for PWA requirements

## Integration Points

### External Dependencies
- **None**: Currently self-contained system
- **Future**: License registry integration planned

### API Contracts
- **Authentication**: `/api/auth/*`
- **Pharmacies**: `/api/pharmacies/*`
- **Inspections**: `/api/inspections/*`
- **Complaints**: `/api/complaints/*`
- **Reports**: `/api/reports/*`

## Strengths of Current Architecture

1. **Simplicity**: Easy to understand and maintain
2. **Self-Contained**: No external database dependencies
3. **Rapid Development**: Quick to implement and deploy
4. **PWA Benefits**: Offline capability and mobile experience
5. **Type Safety**: Full TypeScript implementation
6. **Modern Stack**: Current best practices and technologies

## Limitations and Technical Debt

1. **Scalability**: JSON file storage doesn't scale
2. **Concurrency**: Limited concurrent user support
3. **Data Integrity**: No ACID transactions
4. **Backup/Recovery**: Manual file-based backups
5. **Analytics**: Limited querying capabilities
6. **Real-time**: No real-time updates or notifications
7. **Integration**: Difficult to integrate with external systems

## Recommended Evolution Path

1. **Phase 1**: Migrate to PostgreSQL database
2. **Phase 2**: Implement proper CAPA workflow
3. **Phase 3**: Add evidence forensics capabilities
4. **Phase 4**: Real-time features and notifications
5. **Phase 5**: Security hardening and observability
6. **Phase 6**: External integrations and BI
7. **Phase 7**: Enterprise procurement package

---

**Next Steps**: Proceed to API Inventory and Data Inventory documentation.

**Prepared by**: Enterprise Upgrade Team  
**Review Status**: Draft  
**Approval**: Pending