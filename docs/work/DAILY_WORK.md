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
- Done: project setup, academic modules, results and GPA, reports, password reset, staff roles, Git, student documents, learning materials, assignments, support tickets (63 backend tests pass); staff roles, documents, materials, assignments and tickets checked in a browser
- Problems: none open
- Next: ask the institute about fee rules and staff roles; start in-app notifications
