# Nkroful Agriculture Senior High School - School Management System

A modern, multi-role school management system built with PHP, PDO, and Tailwind CSS. Supports admin, super admin, school admin, teacher, parent, and student portals.

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP / WAMP / LAMP stack
- Composer (optional, for future enhancements)

## Installation

1. Place the project folder in your web server root (e.g., `C:\xampp\htdocs\school3`).
2. Update database credentials in `config.php`:
   - `db_host`
   - `db_name`
   - `db_user`
   - `db_pass`
3. Open `install.php` in your browser to create the database and seed default data.
4. After installation, delete or restrict access to `install.php` for security.

## Legacy Database Migration

If you have an existing database from the old CodeIgniter system (database name `open`), you can migrate the data to the new schema:

1. Import the legacy database dump:
   ```bash
   mysql -u root -p open < _archive_legacy/legacy_open_database.sql
   ```
2. Run the migration script:
   ```bash
   php migrate_from_legacy.php
   ```
3. The script will migrate schools, teachers, classes, subjects, students, parents, attendance, marks, and student-parent links to the new `school_management` database.

## Default Credentials

- **Admin**: username `admin`, password `admin123`
- **School Portal**: use a school code (create one via `register_school.php` or admin panel)
- **Teacher Portal**: use a class code assigned to a class teacher
- **Student Portal**: use admission number and password
- **Parent Portal**: self-register via `register.php` or create via admin panel

## Architecture

### Configuration Layer
- `config.php` - Central configuration (database, app URL, SMS, payment)
- `config/database.php` - PDO connection factory
- `config/session.php` - Auth helpers, flash messages, subscription checks
- `config/sms.php` - SMS provider abstraction (Africa's Talking, Twilio, Console)
- `config/payment.php` - Paystack payment integration

### Shared Layout
- `includes/header.php` - Role-based navigation and top bar
- `includes/footer.php` - Bottom navigation and footer

### Authentication
- `admin_login.php` - Admin login (users table, role=admin)
- `superadmin_login.php` - Super admin login (users table, role=super_admin)
- `school_login.php` - School portal login (schools table, school_code)
- `teacher_login.php` - Teacher login (classes table, class_code)
- `student_login.php` - Student login (students table, admission_no)
- `parent_login.php` - Parent login (users table, role=parent)
- `register.php` - Parent self-registration with child linking
- `forgot_password.php` / `reset_password.php` - Token-based password reset

### Core Modules
- `dashboard.php` - Role-based dashboard with stats and quick navigation
- `users.php` - User management (admin, super_admin)
- `schools.php` - School registration and management
- `classes.php` - Class/section management
- `subjects.php` - Subject assignment to classes
- `students.php` - Student CRUD with CSV import
- `teachers.php` - Teacher CRUD with CSV import
- `assessment.php` - Grade entry (CA 0-30, Exam 0-70)
- `terms.php` - Academic term management
- `grading.php` - Grading rules (GES scheme)
- `behavior.php` - Behavior records (commendation, merit, demerit, guidance)
- `competency.php` - Competency assessments (BE, AP, PR, EX)
- `report_card.php` - Report card generation
- `approval.php` - Term approval and SMS notification dispatch
- `timetable.php` - Timetable management
- `attendance.php` - Daily attendance tracking
- `fees.php` - Fee invoice management
- `sms.php` - SMS center and term notifications
- `audit.php` - Activity audit trail
- `analytics.php` - Charts and statistics
- `reports.php` / `exports.php` - Data export
- `search.php` - Global search
- `backup.php` - Database backup and restore

### Portals
- `student_portal.php` - Student self-service (attendance, fees, results)
- `parent_portal.php` - Parent self-service (link children, view results, fees)
- `teacher_portal.php` - Teacher self-service (classes, assessments)
- `teacher_dashboard.php` - Teacher assessment entry dashboard

### Payment & Subscription
- `subscription.php` - School subscription management
- `payment_webhook.php` - Paystack webhook handler
- `payment_callback.php` - Paystack callback handler

## Database Schema

The system uses a modern InnoDB schema with 18 tables:

- `users` - Central authentication (admin, teacher, parent, super_admin, accountant)
- `teachers` - Teacher profiles
- `schools` - Multi-tenant schools with subscription/trial support
- `classes` - Class sections per school
- `subjects` - Subjects per class
- `students` - Student records with guardian linkage
- `student_guardians` - Pivot for multiple guardians per student
- `attendance` - Daily attendance records
- `fees` - Fee invoices
- `payment_transactions` - Online payment tracking
- `assessment_terms` - Academic terms
- `student_subjects` - Subject registration per term
- `assessments` - CA + Exam scores with 3-tier approval
- `grading_rules` - GES grading scheme
- `behavior_records` - Positive/negative behavior tracking
- `competency_assessments` - Competency ratings (BE/AP/PR/EX)
- `password_resets` - Token-based password reset
- `audit_log` - Activity tracking
- `timetable_entries` - Weekly schedule
- `sms_notifications` - SMS queue for term results

## Key Features

- Multi-tenant school support with subscription tiers
- Role-based access control (admin, super_admin, school_admin, teacher, parent, student)
- SMS notifications via Africa's Talking or Twilio
- Online payments via Paystack
- CSV import/export for students and teachers
- GES grading scheme with automatic grade calculation
- 3-tier assessment approval (teacher, department, headteacher)
- Behavior and competency tracking
- Timetable auto-generation
- Audit trail for all activities
- PWA-ready with service worker and manifest

## Security Notes

- All database queries use prepared statements (PDO)
- Passwords are hashed with `password_hash()` / `password_verify()`
- Session-based authentication with role checks
- File uploads restricted to images with size limits
- Backup files stored outside web root in `backups/`

## Folder Structure

```
school3/
├── config.php                 # Central configuration
├── database.sql               # Database schema
├── install.php                # Installation script
├── assets/
│   ├── style.css              # Shared styles
│   ├── logo.jpg               # School logo
│   └── icon.svg               # App icon
├── config/
│   ├── database.php           # PDO connection
│   ├── session.php            # Auth helpers
│   ├── sms.php                # SMS abstraction
│   └── payment.php            # Paystack integration
├── includes/
│   ├── header.php             # Top navigation
│   └── footer.php             # Bottom navigation
├── uploads/                   # User uploads
├── backups/                   # Database backups
├── logs/                      # SMS logs
├── _archive_legacy/           # Archived CodeIgniter 3 application
│   └── legacy_open_database.sql # Legacy database dump for migration
└── [root PHP files]           # Application entry points
```

## Development

The legacy CodeIgniter 3 application has been archived in `_archive_legacy/` to avoid conflicts. The system now uses a custom procedural PHP architecture with shared layout components.

To restore the old CI application, move files from `_archive_legacy/` back to their original locations.

## Support

Developed by DE-GRAFT QUAYSON
