# CLAUDE.md - Gymnastics Academy Management System

## 1. How to work (read first)
- **Do NOT build the whole project in one go.** Work on ONE step from the roadmap (section 7) at a time.
- Before each step: state a short plan and the files you will touch.
- After each step: run migrations/tests, report what changed and how to check it, then **STOP and wait for approval**.
- Never start the next step or add unrequested features on your own.
- If a rule is unclear or listed in "Open questions", ask. Do not guess accounting logic.
- After an approved step, tick it in section 7 and suggest a commit message.

## 2. Project
One web app replacing the paper work and separate spreadsheets (`جرد شهر 7`, `مرتبات 2026`) for daily operations and finance, with a separate read-only analytics view for the director.

## 3. Stack
- Laravel, PHP 8.2+
- Filament v3, Livewire, Alpine.js, Tailwind CSS
- MySQL 8.0+
- `maatwebsite/excel` for export; DomPDF or Snappy for PDF

Do not change major versions or add packages without asking.

## 4. Conventions
- Code, tables and columns in English. UI labels in Arabic via lang files, RTL layout.
- Keep domain values as used by the academy (e.g. `فني تحت 6`, `إيروبيك بنات`, `كاراتيه`).
- Money: `decimal(10,2)`, never float. Currency: EGP.
- Business calculations live in service classes, not in Filament resources or Blade.
- Use enums for statuses and types, DB transactions for multi-table financial writes.
- Write feature tests for every financial formula.
- Check PDF output renders Arabic shaping and RTL correctly before choosing the library.

## 5. Roles
- **Admin / accountant (Filament panel):** players, teams, groups, schedules, subscriptions, arrears, private sessions, cafeteria, expenses, staff, payroll, director visibility settings.
- **Director (`/director-report`):** read-only Livewire page with its own password (stored with `Hash::make`), custom middleware and separate session. Rate-limit login. Shows only widgets the admin enabled; enforce this server-side, including exports.

## 6. Domain rules

### Subscriptions
- `arrears = required_amount - (paid_amount + discount_amount)`
- Every payment, including the first, is a row in `subscription_payments`. `paid_amount` and `arrears_amount` are recalculated from it.
- Player status: `active`, `suspended`, `expired`.
- Group default fees vary (200, 300, 400, 650, 750, 850, 1000, 1500).
- Schedules are structured fields: days, start time, end time (not text like `(8 : 6)`).
- Group metrics: player count, expected revenue, collected, arrears.

### Income and expenses
- Income: subscriptions and arrears collection, private sessions (players or visitors), cafeteria, other.
- Expenses: salaries (posted from payroll), academy operations, cafeteria, advances and custody.
- Quick daily entry screen: days 1-31 of the month with net per day.
- `monthly_net = total_income - (operating_expenses + cafeteria_expenses + net_paid_salaries)`

### Payroll
- Reference grades: مدرب مساعد 800, مدرب 1200, مدرب أول 1800, مدرب متقدم 2500, مدرب رئيسي 3500, منسق 2000, إداري (no value given). Editable in settings.
- One button generates the month's sheet for all active staff.
- `net_salary = base_salary + (bonus + other_additions) - (advances + cafeteria_deduction + absence_deduction + other_deductions)`
- Absence calculator: month days, attended days, absent days. Result is editable before approval.
- Statuses: `draft`, `approved`. Approval locks the sheet and posts total net salaries as ONE expense, never twice.

### Director portal
- Toggleable widgets: current month summary; month-over-month comparison with growth %; 12-month income vs expenses chart; income sources; expense structure and salary ratios; arrears and collection rate; payroll summary; full yearly table.
- Filters: year, month, compare two months.
- Export the visible report to PDF or Excel.

## 7. Roadmap (one step at a time)

### Phase 1: Foundation
- [ ] 1.1 Create Laravel project, configure MySQL, install Filament v3, admin user
- [ ] 1.2 Arabic locale and RTL
- [ ] 1.3 Migrations, models, relations: users, teams, job_grades, staff, training_groups, players
- [ ] 1.4 Migrations, models: subscriptions, subscription_payments, revenues, expenses
- [ ] 1.5 Migrations, models: payrolls, payroll_items, director_settings

### Phase 2: Operations
- [ ] 2.1 Teams and training groups resources
- [ ] 2.2 Players resource
- [ ] 2.3 Subscriptions, payments and arrears (with tests)
- [ ] 2.4 Revenues and expenses resources
- [ ] 2.5 Quick daily entry screen

### Phase 3: Payroll
- [ ] 3.1 Job grades and staff directory
- [ ] 3.2 Monthly payroll generator and items
- [ ] 3.3 Absence calculator and net salary (with tests)
- [ ] 3.4 Approve, lock and post to expenses

### Phase 4: Dashboards
- [ ] 4.1 Admin stats widgets
- [ ] 4.2 Director settings page (password and checkboxes)
- [ ] 4.3 Director login, middleware, session
- [ ] 4.4 Director widgets, charts, filters
- [ ] 4.5 PDF and Excel export

### Phase 5: Data migration
- [ ] 5.1 Inspect and clean the source spreadsheets
- [ ] 5.2 Importers with a dry run
- [ ] 5.3 Reconcile totals with the original sheets

## 8. Database

| Table | Main fields |
|---|---|
| users | name, email, password, role |
| teams | name, description, is_active |
| training_groups | team_id, coach_id (staff), name, default_fee, days, start_time, end_time |
| players | code (unique), full_name, phone, guardian_phone, training_group_id, status |
| subscriptions | player_id, training_group_id, year, month, required_amount, paid_amount, discount_amount, arrears_amount, payment_date |
| subscription_payments | subscription_id, amount, paid_at, notes |
| revenues | type (private, cafeteria, other), player_id nullable, amount, revenue_date, notes |
| expenses | category (academy_ops, cafeteria, advances, salaries, other), amount, expense_date, description, payroll_id nullable unique, staff_id nullable |
| job_grades | title, default_base_salary nullable |
| staff | name, job_grade_id, team_id, base_salary, is_active |
| payrolls | year, month (unique together), status, approved_at |
| payroll_items | payroll_id, staff_id, sessions_count, base_salary, bonus, other_additions, advances, cafeteria_deduction, month_days, attended_days, absence_days, absence_deduction, other_deductions, net_salary, notes |
| director_settings | access_password (hashed), visible_widgets (JSON) |

Subscription income comes from `subscription_payments` only; do not duplicate it in `revenues`.

## 9. Resolved decisions (previously open questions)
1. **Advances:** deducted inside the net-salary formula. A coach page shows base salary + additions/deductions → final salary. Cash out appears once via the single salaries expense; no separate advance expense (avoid double count).
2. **Cafeteria deduction:** yes, also recorded as cafeteria income (`revenues.type = cafeteria`), created in the same DB transaction as the payroll item.
3. **Absence deduction:** `base_salary / month_days * absence_days`, editable before approval.
4. **`other` expenses:** included in the operating_expenses total for `monthly_net` (not a separate term).
5. **Income attribution:** by the subscription's assigned `year/month` (e.g. 750 → month 10 even if entered in month 11), not by payment date.
6. **Negative net salary:** carry the deficit forward to the next month as a deduction.
7. **Multiple groups:** a player belongs to exactly one training group (single FK).

Note (confirm at 2.3/3.4): a cafeteria deduction that both creates cafeteria income and lowers salary expense improves monthly net twice for the same goods — verify this is intended before implementing.
