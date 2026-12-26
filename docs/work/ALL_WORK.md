# All work

Everything done and still to do. Tick a box (`[x]`) when a task is finished **and tested**.
Daily notes go in [DAILY_WORK.md](DAILY_WORK.md).

Last updated: 2026-12-26

## Next task

**Student documents** (section 2).

## To do

### 1. Extra staff roles
- [ ] Institute confirms what each role can open (current access is in README.md)
- [x] Super Admin: everything, including staff accounts and roles
- [x] Registrar: admissions and students
- [x] Academic Officer: academic setup, classes and results
- [ ] Finance Officer: role exists with the dashboard only; add fees once they are built
- [x] Test that each role is blocked from the other areas

### 2. Student documents
- [ ] Upload with file type and size limits
- [ ] Private storage, with access checks on every download

### 3. Fees and payments
- [ ] Get the institute's fee and payment rules first
- [ ] Fee structures and invoices
- [ ] Payments, balances and reversals (never delete a payment)
- [ ] Fee reports

### 4. Learning and support
- [ ] Learning materials
- [ ] Assignments and submissions
- [ ] Support tickets
- [ ] In-app notifications

### 5. Before going online
- [ ] Set up Git and a backup of the project
- [ ] Database user with its own password (not `root` with no password)
- [ ] Real email (SMTP) in `backend/.env`, replacing `MAIL_MAILER=log`
- [ ] `APP_ENV=production` and `APP_DEBUG=false`
- [ ] HTTPS and secure cookies
- [ ] Create the first real Super Admin account
- [ ] Remove demo accounts and sample data
- [ ] Automatic database backups, and one test restore
- [ ] Performance, accessibility and user acceptance tests
- [ ] Admin guide and user guide

### 6. Small improvements
- [ ] Sinhala and Tamil names in PDF reports (Excel already works)
- [ ] Fix layout problems in the project report PDF (pages 2, 6, 7, 11 and 14)

## Decisions needed from the institute

- [ ] Grade scale and percentages (the current scale is only a sample)
- [ ] Repeated subjects: every attempt counts towards CGPA now
- [ ] Attendance: minimum percentage and who may correct it
- [ ] Who approves and publishes results, and how published results are corrected
- [ ] Student number format (`HEI-YYYY-NNNNN` now)
- [ ] Fee categories, refunds and payment methods
- [ ] How long personal data is kept, and privacy law review
- [ ] Sinhala, Tamil and English support

## Done

- [x] Project setup: Laravel, React, MySQL
- [x] Login, logout, three portals, inactive accounts, audit log
- [x] Component-based frontend folders
- [x] Faculties, departments, programmes, subjects, curriculums
- [x] Academic years and semesters
- [x] Admissions, students and lecturers
- [x] Class sections and student registration (prerequisites, capacity, dates)
- [x] Attendance
- [x] Assessments, marks, result approval and publishing
- [x] Grade scales, GPA and CGPA
- [x] Announcements
- [x] User accounts: issue password, activate, deactivate, change own password
- [x] Eight reports with PDF and Excel download, and student result sheet
- [x] Password reset by email (works; real sending needs SMTP)
