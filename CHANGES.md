# BRIGHTPATH ERP — Patch v2.0 Changes

## Critical Security Fixes

### 1. Plaintext Password Vulnerability — FIXED
- **login.php**: Replaced `$user_password === $user['password']` with `password_verify()` (bcrypt)
- **login.php**: Added on-the-fly legacy password rehash — old plaintext passwords are silently upgraded to bcrypt on next successful login
- **signup.php**: Replaced plaintext `INSERT ... password` with `password_hash(PASSWORD_BCRYPT, cost=12)`
- **admin/manage_users.php**: Fixed `add_user` and `edit_user` to hash passwords before storing
- **scripts/hash_passwords.php**: One-time migration script to bcrypt-hash all remaining plaintext passwords

### 2. Duplicate DB Connection — FIXED (100 files)
- Every file in `api/`, `staff/`, `admin/` was creating its own raw `new PDO()` connection
- All 37 affected files now use the canonical `db()` singleton from `includes/db.php`
- `staff/includes/db.php` converted to a thin wrapper delegating to canonical `db()`
- `staff/includes/auth.php` converted to delegate to canonical `includes/auth.php`

## Schema Fixes

### 3. purchase_requests — FIXED (was crashing on every PR creation)
Run `patch_migration.sql` to add:
- `pr_number`, `title`, `description`, `priority`, `required_date`, `estimated_budget`, `requested_by`, `notes`, `approved_by`, `approved_at`, `rejection_reason`

### 4. purchase_request_items — FIXED
- Added `item_name`, `unit` columns to match what `procurement.php` inserts

### 5. audit_logs — FIXED
- Added `details TEXT` column
- Changed `action` from `ENUM` to `VARCHAR(100)` — was silently dropping any action string not in the enum
- `activity_log.php` now writes all columns including `old_values`, `new_values`, `user_agent`

### 6. View Tables — FIXED
- `asset_summary_view` and `checkinout_summary_view` were created as InnoDB tables, not VIEWs
- Both converted to proper `CREATE VIEW` statements that stay in sync automatically
- `maintenance_dashboard_view` also created as a proper VIEW with computed status

## New Features

### 7. Forgot Password — NEW
- `forgot-password.php`: Full token-based reset flow
- `password_resets` table: Tracks tokens with expiry (1 hour), used flag
- Token shown on-screen (for Railway environments without SMTP configured)

### 8. In-App Notifications — NEW
- `includes/notifications.php`: `notify_user()`, `notify_role()`, `notify_all()`, `render_notification_bell()`
- `api/notifications.php`: AJAX mark-read endpoint
- `system_notifications` table: Per-user and role-broadcast notifications with read tracking
- Bell icon injected into both admin and staff headers with unread badge count
- Notifications triggered automatically on: PR creation, PR approval/rejection, PO status changes, goods receipt

### 9. Cron Automation Engine — NEW
- `api/cron.php`: 6-job automation engine (protected by `CRON_SECRET` env var)
  1. `update_overdue_maintenance` — calls DB stored procedure, creates notifications
  2. `calculate_asset_depreciation` — runs monthly on 1st, supports all 3 methods
  3. `generate_low_stock_alerts` — hourly check, deduped by 12-hour window
  4. `send_document_notifications` — processes `document_notifications` table
  5. `document_expiry_reminders` — auto-generates 30/14/7/3/1 day warnings
  6. `cleanup_expired_tokens` — purges old password reset tokens
- `cron_jobs` table: Tracks last run, status, error counts
- `railway.toml`: Updated with `*/5 * * * *` cron schedule

### 10. PR Approval Workflow — NEW
- `admin/procurement_management.php`: Full POST handler for `approve_pr` / `reject_pr`
- Pending PRs panel rendered prominently at top of admin procurement page with Approve/Reject buttons
- Reject modal with required reason field
- Notifications sent to requesting staff on approval or rejection

## Role / Auth Fixes

### 11. manager / employee Role Routing — FIXED
- Old `auth.php` only handled `admin` and `staff` — `manager` and `employee` triggered redirect to non-existent `dashboard.php`
- Fixed: all non-admin roles (`staff`, `manager`, `employee`) route to `staff/dashboard.php`

## Performance

### 12. Missing Indexes Added
9 new indexes on high-query columns:
- `assets(status)`, `assets(next_maintenance, status)`
- `inventory_items(quantity, reorder_level, status)`
- `purchase_requests(status)`, `purchase_requests(requested_by)`
- `purchase_orders(status, supplier_id)`
- `audit_logs(performed_by, created_at)`, `audit_logs(table_name, record_id)`
- `maintenance_schedule(scheduled_date, status)`
- `documents(expiry_date, status)`
- `users(role, status)`, `users(email)`

## Deployment Instructions

```bash
# 1. Apply schema patch
mysql -u root -p loogistics < patch_migration.sql

# 2. Hash existing plaintext passwords
php scripts/hash_passwords.php

# 3. Set environment variables in Railway dashboard:
#    CRON_SECRET=<random-string>
#    APP_SECRET=<random-string>

# 4. Deploy — cron will start automatically per railway.toml
```
