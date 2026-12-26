# Daily work reminder

The full task list is in [ALL_WORK.md](ALL_WORK.md).

## Start of the day

1. Start **MySQL** in Laragon.
2. Terminal 1, from the `SMS` folder:
   ```
   cd backend
   php artisan serve
   ```
3. Terminal 2, from the `SMS` folder:
   ```
   cd frontend
   npm run dev
   ```
4. Open http://localhost:5173 (not `127.0.0.1`).
5. Read yesterday's "Next" line below, then choose **one** main task from ALL_WORK.md.

If the frontend says another Vite process is running, it is already open in another terminal.

## End of the day

1. Run the checks:
   ```
   cd backend
   php artisan test
   ```
   ```
   cd frontend
   npm run lint
   npm run build
   ```
2. Tick finished tasks in ALL_WORK.md.
3. Add today's entry to the log below.
4. Commit the work: `git add -A`, then `git commit -m "What changed"`.

## Once a week

- [ ] Back up the `sms` database
- [ ] Ask the institute about open decisions in ALL_WORK.md

## Daily log

Newest day first. Copy this for each new day:

```
### YYYY-MM-DD
- Plan:
- Done:
- Problems:
- Next:
```

### 2026-12-26
- Plan: build the main system from the project report
- Done: project setup, academic modules, results and GPA, reports, password reset, staff roles, Git, student documents, learning materials, assignments, support tickets, notifications, fees and payments, lecturer qualifications (73 backend tests pass); new pages checked in a browser
- Problems: none open
- Redesigned all pages: fixed sidebar with grouped menu, fixed top bar, slide-in phone menu, tables that fit phones, new login page; every page checked at computer, tablet and phone width
- Admin can now manage staff accounts (not Super Admins)
- Reports completed: 16 in total; new ones are assessments, outstanding balances, lecturers, assignments, tickets and user accounts; new filters are department, subject, class and student number
- Admin dashboard: colourful design with a welcome banner, number tiles, seven charts and recent activity; each role sees its own areas only
- New logo (frontend/public/logo.svg) in the sidebar, login page and browser tab; replace that file to use the institute's own logo
- Sample data seed file (SampleDataSeeder) with 36 students, classes, attendance, results and fees
- Next: ask the institute about the open decisions; prepare for going online
