# Student Management System

Laravel REST API (`backend/`), React + Vite frontend (`frontend/`) and MySQL 8.
The specification is `Student_Management_System_Professional_Report.pdf`.

## First-time setup

Requires PHP 8.3+, Composer, Node.js and a running MySQL server.

1. Create an empty `sms` database (utf8mb4).
2. In `backend/`:

   ```sh
   composer install
   cp .env.example .env      # then check the DB_ settings
   php artisan key:generate
   php artisan migrate --seed
   ```

3. In `frontend/`: `npm install`

## Run

Start MySQL, then use two terminals:

```sh
cd backend && php artisan serve
cd frontend && npm run dev
```

Open http://localhost:5173 (use `localhost`, not `127.0.0.1`, or login will fail).

Demo accounts, created only in local and testing environments, all use the password `password`:
`super-admin@example.com`, `admin@example.com`, `registrar@example.com`, `academic-officer@example.com`,
`finance-officer@example.com`, `lecturer@example.com`, `student@example.com`.

## Sample data

To fill a local installation with invented students, classes, attendance, results and fees, run in `backend/`:

```sh
php artisan db:seed --class=SampleDataSeeder
```

It only adds records, runs once, and does nothing in production. Sample accounts start with `sample.`, for example
`sample.nimal.perera@example.com`, and use the password `password`.

## Staff roles

| Role | Can open |
|---|---|
| Super Admin | Everything, and is the only role that can manage Super Admin accounts |
| Admin | Everything, including staff accounts, except Super Admin accounts |
| Registrar | Admissions, students, student documents and their reports |
| Academic Officer | Academic setup, classes, results, grade scales and their reports; lecturers are view only |
| Finance Officer | Fee structures, invoices, payments and their reports |

Access is defined in `STAFF_ROLES` in `backend/app/Models/User.php`. After changing it, or when updating an
existing installation, run `php artisan db:seed --class=RolePermissionSeeder` in `backend/`.

## Uploaded files

Student documents, learning materials and assignment submissions are kept in `backend/storage/app/private`, never in a public folder, and are sent only after an access check.
Uploads and deletions are recorded in the audit log, and so are downloads of student documents. Back this folder up together with the database.

## Email

Password-reset emails need an SMTP account. Until one is set, `MAIL_MAILER=log` writes each email,
including its reset link, to `backend/storage/logs/laravel.log`. To send real email, set in `backend/.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...
```

In production, never leave `MAIL_MAILER=log`: anyone who can read the log could use the links.

## Check

```sh
cd backend && php artisan test
cd frontend && npm run lint && npm run build
```

## Structure

```
backend/
  app/Http/Controllers/Api/V1/{Admin,Lecturer,Student}   one folder per portal
  app/Services        admission, registration, result and GPA rules
  tests/Feature       API and workflow tests
frontend/src/
  app/                routes
  portals/            pages and menu of each portal
  components/ui       shadcn/ui building blocks
  components/common   shared table, dialog, header, badge
  components/resource shared list + form page used by most admin modules
  components/layout   portal header and sidebar
  features/<module>/  components, pages, hooks and types of one module
  hooks/, lib/        API access
```

To add an admin module: add a `CrudController` subclass and route in the backend, a `ResourcePage`
in `features/<module>/pages`, and an entry in `portals/AdminPortal.tsx`.
Put the route in the right permission group and give the page entry the same permission.

## Work tracking

- [All work](docs/work/ALL_WORK.md): finished and remaining tasks
- [Daily work](docs/work/DAILY_WORK.md): daily checklist and log
