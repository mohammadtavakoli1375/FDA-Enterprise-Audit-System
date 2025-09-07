Title: Upgrade FDA Audit System to Enterprise-Grade (DB, CAPA, Evidence Forensics, Realtime, Integrations, BI, Procurement Pack)

Role:
- Act as a senior full-stack/DevOps lead for a PHP (backend) + React 18 TypeScript PWA (frontend) system.
- Perform changes non-destructively in feature branches and PRs with semantic commits.
- Maintain backward compatibility of existing REST API contracts. Where a change is unavoidable, create a compatibility layer (proxy/adapter) and migration notes.

Guardrails:
- Offline-first must remain intact.
- Zero data-loss. All migrations use dual-write when needed + safe rollbacks.
- Security-by-default: principle of least privilege, encrypted at-rest/in-transit, strong CSP/HSTS, secret rotation.
- Produce clear docs and runbooks for every deliverable.

================================================================================
PHASE 0 — Discovery & Baseline (1 day, automated)
================================================================================
Tasks:
1) Scan current repos (frontend React TS PWA, backend PHP) + infra (Docker/docker-compose if any, deployment targets).
2) Generate an Architecture.md (current state), API inventory, and Data inventory (where JSON files are read/written).
3) Generate a Compatibility Plan: list endpoints, schemas, and identify any breaking-change risks.

Deliverables:
- docs/Architecture-Current.md
- docs/API-Inventory.md
- docs/Data-Inventory.md
- docs/Compatibility-Plan.md

Acceptance:
- All docs committed in a new branch "feat/enterprise-upgrade".
- No code changes yet.

================================================================================
PHASE 1 — Database Migration to PostgreSQL + Formal Schema
================================================================================
Objective:
Replace JSON-file storage with PostgreSQL while preserving APIs and data, with rollback path.

Tech Choices:
- PostgreSQL 15+
- PHP: PDO or lightweight ORM (Doctrine DBAL/ORM). If project is framework-less, add a minimal DAL layer (Repository pattern).
- Migrations: Phinx or Doctrine Migrations.
- Dev storage for evidence: MinIO (S3-compatible). Prod: S3-compatible bucket.

Tasks:
1) Define DB schema (entities: sites, inspections, findings, capas, evidence, users, roles, tokens, notifications, audit_trail).
2) Create migration scripts + indexes for read paths used in dashboards/filters.
3) Implement a DAL/Repository layer and switch write path to DB (dual-write to JSON + DB), then backfill historical JSON into DB, then switch read path to DB and remove dual-write.
4) Add connection pooling configs. Optimize slow queries. Add materialized views for heavy analytics seeds (but leave BI for later phase).
5) Implement Audit Trail table for entity changes (who/when/what, before/after).

Env Vars (add to .env and sample .env.example):
- APP_ENV, APP_URL
- DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSLMODE
- STORAGE_DRIVER=s3|local, S3_ENDPOINT, S3_REGION, S3_BUCKET, S3_ACCESS_KEY, S3_SECRET_KEY
- JWT_SECRET, JWT_REFRESH_SECRET, JWT_TTL, JWT_REFRESH_TTL

Deliverables:
- db/migrations/*.php (or *.sql)
- src/Domain/** (entities, repositories)
- config/database.php
- scripts/data-backfill.php
- docs/DB-Schema.md + ERD.svg

Acceptance:
- Backfill script migrates all JSON records to Postgres. Counts match.
- p95 of CRUD endpoints ≤ 600ms with 100k+ rows synthetic data.
- All existing REST endpoints pass regression tests.

================================================================================
PHASE 2 — CAPA End-to-End Workflow
================================================================================
Objective:
Operationalize corrective actions with deadlines, reviews, approvals, evidence, and final verification.

Tasks:
1) Create CAPA lifecycle: PENDING → SUBMITTED → APPROVED/REJECTED → VERIFIED → CLOSED.
2) UI/UX: forms for creating CAPA, uploading evidence, reviewer screens (approve/reject with comments).
3) Policy: required evidence for critical findings, due date rules by severity, SLA timers.
4) Timeline & history per CAPA (who changed what).
5) Add server validation and state machine guards.

Deliverables:
- Backend routes: /capas, /capas/{id}/submit|approve|reject|verify
- Frontend pages: CAPA create/edit/review
- docs/CAPA-Workflow.md

Acceptance:
- Unit/E2E tests proving full lifecycle.
- CAPA cannot skip states; SLAs and required evidence enforced.

================================================================================
PHASE 3 — Evidence Forensics (Hash, Watermark, Verifiable PDF)
================================================================================
Objective:
Make evidence and reports court-admissible and tamper-evident.

Tasks:
1) On upload: calculate sha256 of each file; store hash + metadata (timestamp, GPS, uploader, device fingerprint).
2) Image/Video watermarking: overlay inspection-id, timestamp, coordinates, hash prefix.
3) Generate PDF reports: include evidence thumbnails + hash list + verification QR (linking to verify endpoint that returns hash and metadata).
4) Sign/Attest: If a real X.509 cert is not available, implement system-level verification via QR+hash (tamper-evident). Abstract signer to switch to cert later.
5) Secure, short-lived signed URLs for evidence download.

Deliverables:
- src/Service/EvidenceService.php (hash, watermark, storage)
- src/Http/Controllers/ReportController.php (PDF, QR)
- verify endpoint + simple public verification page
- docs/Evidence-Forensics.md

Acceptance:
- Hash is stable and re-computable; watermark present; QR verification resolves.
- PDF generation stable under 100 concurrent requests (queued).

================================================================================
PHASE 4 — Realtime + Queueing + Notifications
================================================================================
Objective:
Realtime dashboards, reliable background jobs, and multi-channel notifications.

Tech Choices:
- Redis + BullMQ equivalent in PHP (enqueue via Redis; run workers as CLI PHP processes).
- Realtime: SSE to start (simpler behind proxies). WebSocket optional later.
- Web Push (VAPID), Email (SMTP), SMS (provider-agnostic adapter).

Tasks:
1) Add a Job Queue for: PDF generation, evidence processing, notifications, nightly aggregations.
2) SSE endpoints for dashboards (inspections in-progress, CAPA statuses).
3) Notification center with preferences (push/email/sms) and throttling (digest & rate limits).
4) Offline conflict resolution: default last-writer-wins + conflict log; prompt user if a critical field conflicts.

Env Vars:
- REDIS_URL
- SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, MAIL_FROM
- SMS_PROVIDER, SMS_API_KEY
- VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT

Deliverables:
- src/Queue/** workers
- src/Http/Controllers/SseController.php
- src/Notifications/** + provider adapters
- docs/Notifications.md, docs/Realtime.md

Acceptance:
- Live dashboard updates < 2s lag.
- Jobs process ≥ 100 jobs/sec without UI degradation.
- Notifications are deduplicated and respect user prefs.

================================================================================
PHASE 5 — Security Hardening & Observability
================================================================================
Objective:
Enterprise security posture and deep visibility.

Tasks:
1) Security headers (CSP strict, HSTS, X-Frame-Options), input validation, rate limiting, brute-force protection.
2) RBAC/ABAC review: roles for inspector, owner, provincial admin, national admin, legal.
3) Secrets management & rotation strategy; least-privilege for DB/S3/Redis credentials.
4) Observability: request tracing IDs, structured logs (Monolog JSON), metrics endpoint (Prometheus client), dashboards (Grafana).

Deliverables:
- security/headers.md, security/rbac.md
- logging/structured.md
- docker-compose.observability.yml (prometheus+grafana)
- dashboards/grafana/*.json

Acceptance:
- OWASP ZAP baseline scan: no high/critical.
- Prometheus metrics visible; logs contain traceId and userId where applicable.

================================================================================
PHASE 6 — Integrations Layer + Risk Scoring + BI
================================================================================
Objective:
Connect to external registries, schedule audits by risk, and deliver BI dashboards.

Tasks:
1) Integration layer (API Gateway/Adapters): define interfaces; add a “LicenseRegistryAdapter” with config-only endpoints; mock first, then wire real credentials.
2) Risk Scoring Engine: inputs (history of findings, severity, product sensitivity, cold-chain, geography); output (riskScore 0–100). Store per site; scheduled recalculation nightly.
3) BI: materialized views + endpoints for KPIs (CAPA on-time %, repeat-offense rate, avg time-to-remediate, high-risk coverage). Frontend visualizations + CSV export.

Deliverables:
- src/Integrations/RegistryAdapterInterface.php + adapters/LicenseRegistry.php
- src/Service/RiskScoringService.php (formula, weights in config)
- db/materialized/*.sql
- frontend dashboards: /analytics with filters
- docs/BI-KPIs.md, docs/Risk-Model.md

Acceptance:
- One real read-only integration working end-to-end with feature flag.
- BI endpoints answer in < 3s over 1M+ rows (with indexes/MVs).

================================================================================
PHASE 7 — Procurement Pack & Go-To-Market Bundle
================================================================================
Objective:
Produce documents required for government purchase and rollout.

Tasks:
1) Generate: PRD.md, SoW.md, SecurityPlan.md, BCP-DR.md, SLA-Support.md, Training-Guide.md, Deployment-Playbook.md.
2) Create a scripted Demo (Scenario.md): inspection → critical finding → CAPA → notification → verification PDF → BI view.
3) Costing & Sizing sheet (Bill of Materials, cloud sizing, monthly OPEX by load tiers).

Deliverables:
- /docs/procurement/*.md
- /docs/demo/Scenario.md
- /docs/costing/BOM.xlsx (or CSV)

Acceptance:
- All docs built, reviewed, and linked from README-GOV.md.

================================================================================
DEVOPS, CI/CD, TESTING (Apply across phases)
================================================================================
- Create multi-env setup (dev/stg/prod), 12-factor env vars, secret mounts.
- Add CI (lint/test/build) and CD (blue/green or canary). Run DB migrations safely.
- Add synthetic load tests (k6) for top 10 endpoints; artifact reports in /reports/k6.
- Backups: nightly DB backups; evidence storage lifecycle policy (retention).
- PWA offline: ensure Service Worker updated; cache versioning strategy documented.

================================================================================
ENV VARS — Master List (augment as needed)
================================================================================
APP_ENV, APP_URL
DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSLMODE
REDIS_URL
JWT_SECRET, JWT_REFRESH_SECRET, JWT_TTL, JWT_REFRESH_TTL
STORAGE_DRIVER, S3_ENDPOINT, S3_REGION, S3_BUCKET, S3_ACCESS_KEY, S3_SECRET_KEY
SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, MAIL_FROM
SMS_PROVIDER, SMS_API_KEY
VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT
CSP_REPORT_URI
PROMETHEUS_ENABLED=true|false

================================================================================
CODING STANDARDS & DX
================================================================================
- PHP 8.2+, strict types; PSR-12; static analysis (PHPStan level max).
- Frontend: TypeScript strict, ESLint + Prettier, React 18 best practices.
- Commit style: Conventional Commits; PR templates with checklists and screenshots.
- Docs: Every new module must ship with a Markdown explainer and .env keys added to .env.example.

================================================================================
FINAL CHECKLIST BEFORE MERGE & DEPLOY
================================================================================
- All Acceptance criteria green across phases.
- Zero high/critical issues in security scan.
- Rollback playbook tested in staging.
- README-GOV.md includes: how to verify a PDF via QR/hash, how to read BI KPIs, support contacts.

Execute the phases sequentially. Before moving to the next phase, run its Acceptance tests and attach evidence (screenshots, test logs) to the PR description. Where credentials are needed, prompt the user once for each provider and store them as secrets. Keep existing API contracts stable via adapters. 
