# MMS Team Work Plan

This plan turns `docs/PRD.md` and `docs/TDD.md` into work that six people can build in parallel. It starts from what is already on `main` and ends at the PRD Section 6 end-to-end acceptance test.

---

## 1. Where we are today (already on `main`)

| Area | Status |
| --- | --- |
| Docker (app, nginx `:8080`, MySQL `:3307`) | Done |
| 13-table schema, models, relationships, soft deletes, `receipt_number` | Done |
| Seeders: 6 roles, departments, one user per role + 2 citizens | Done |
| Login / register / logout, citizen-only public registration (BR-01) | Done |
| `role:` middleware (`RoleMiddleware`), role-aware `/dashboard` | Done |
| EN/AR switcher, RTL layout, `lang/ar.json` | Done |
| Tests: `AuthAndRbacTest` (covers T-09 and basic role blocking) | Done |

**Not built yet:** every module screen and controller, policies, the shared services (documents, notifications, payment gateway, PDF/Excel), and three things the PRD needs but the schema does not have yet:

1. **Status history / audit log.** BR-04 requires the *actor* on every request and permit status change. Today only timestamps exist.
2. **Leave requests.** R5 asks for leave approval. There is no table.
3. **Payroll runs.** R5 asks for payroll with deductions and bonuses. There is no table.

These are covered in Sprint 0 and the HR module below.

---

## 2. Team slots

The PRD lists six team members. Each slot owns one module end to end: migrations it adds, controllers, FormRequests, policy, Blade views, AR translations and tests. The team leader fills the slots.

| Slot | Module | PRD | TDD tests | Suggested owner |
| --- | --- | --- | --- | --- |
| **A** | Platform and shared services (lead / integrator) | R7, cross-cutting | T-08, acceptance test | Team leader (Jad) |
| **B** | Citizen services and requests | R1 | T-01, T-02 | _fill in_ |
| **C** | Permits and licensing | R2 | T-03 | _fill in_ |
| **D** | Finance, billing and payments | R3 | T-04 | _fill in_ |
| **E** | Projects, tasks and documents | R4 | T-05 | _fill in_ |
| **F** | HR: employees, attendance, leave, payroll | R5 | T-06 | _fill in_ |

Events and reports (R6) are split: **Slot A** owns events and the dashboard shell, and **each module owner** builds the dashboard widgets and exports for their own data (see Phase 3). This keeps everyone busy at the end instead of piling it on one person.

---

## 3. Build order and dependencies

```
Sprint 0 (Slot A, ~1 week)  ──►  Phase 1: modules in parallel (B, C, D, E, F)
   shared foundations                 │
                                      ▼
                           Phase 2: cross-module links
                                      │
                                      ▼
                    Phase 3: dashboards, events, exports
                                      │
                                      ▼
                    Phase 4: acceptance test, QA, deploy
```

### Sprint 0: shared foundations (Slot A, everyone else reviews)

These unblock every module, so they go first and land in small PRs. Module owners can start on migrations and views while these are in review.

| # | Work item | Unblocks |
| --- | --- | --- |
| A1 | **Staff layout and navigation**: sidebar with links shown per role, flash messages, form/table Blade components (`x-input`, `x-select`, `x-table`, `x-status-badge`), RTL-safe | All UI |
| A2 | **Policy pattern**: one example policy and a `Gate::before` rule for admin, plus a written convention for citizen ownership checks (`$user->citizen?->id === $model->citizen_id`) | B, C, D |
| A3 | **Status history**: `status_histories` table (polymorphic `subject`, `from`, `to`, `changed_by`, `note`, timestamps), a `HasStatusHistory` trait, and a `StatusTransition` helper that rejects transitions not listed in TDD 7.2 (returns 409) | B, C, D, E |
| A4 | **Notifications (mocked)**: `SmsServiceInterface` + `LogSmsService`, `MAIL_MAILER=log`, one queued `StatusChangedNotification` that logs failures without rolling back the change | B, C, D, G |
| A5 | **Document service**: `DocumentService::store($file, $relatedEntity, $user)` on a private disk, MIME/size validation (pdf, jpg, png), and an authorized download route | C, E |
| A6 | **Payment gateway (mocked)**: `PaymentGatewayInterface` + `MockPaymentGateway` (approve / decline by test amount) and the receipt number format `MMS-REC-YYYY-NNNN` | D |
| A7 | **PDF/Excel libraries**: add an Arabic-capable PDF package (e.g. mPDF) and an Excel package (e.g. `maatwebsite/excel`), with one sample export that renders Arabic correctly | D, Phase 3 |
| A8 | **Admin user management**: Admin creates staff accounts with a role and department, and can deactivate users (BR-01) | F, testing |
| A9 | **CI**: GitHub Actions running `pint --test` and `php artisan test` on every PR | Everyone |

### Phase 1: modules in parallel

Each module follows the same checklist: migration changes (if any) → model scopes → FormRequests → policy → controller and routes behind `role:` middleware → Blade views in Arabic and English → feature tests from the TDD test matrix.

**Slot B: Citizen services and requests (R1)**
- B1 Citizen profile: view and edit own profile (national ID, address, contact, date of birth). Create the `citizens` row during registration if it is missing.
- B2 Citizen submits a request (types: residency, birth, death, marriage, garbage, street_repair, complaint). `citizen_id` always comes from the logged-in user. Citizen sees their own tracking list.
- B3 Clerk/Admin request queue: list, search by citizen name or national ID, filter by status and type.
- B4 Status update `PATCH /requests/{id}/status` using A3 (`pending → in_review → approved|rejected → completed`), sets `completion_date`, sends A4 notification.
- B5 Request detail page with status history timeline (visible to owner and staff).
- B6 Tests: T-01, T-02, T-08 (Citizen B cannot see Citizen A's request).

**Slot C: Permits and licensing (R2)**
- C1 Citizen applies for a permit (business, construction, vehicle, event) with document uploads via A5.
- C2 Clerk/Admin review queue and detail page with attached documents.
- C3 Review `PATCH /permits/{id}/review`: approve with `issue_date` and `expiry_date` (`expiry > issue`, else 422), reject with a reason, 409 on invalid transitions.
- C4 Renewal: citizen requests renewal of an approved or expired permit.
- C5 Scheduled command `permits:expire` that moves approved permits past `expiry_date` to `expired`.
- C6 Tests: T-03, unauthorized approval blocked, citizen cannot approve own permit.

**Slot D: Finance, billing and payments (R3)**
- D1 Bills: Finance Officer creates property tax and utility bills (water, electricity, waste) for a citizen as `pending` payments. Seed realistic Lebanese defaults (PRD open question).
- D2 Citizen "My bills" page: pay a pending bill through A6; a decline keeps it unpaid, records the failed attempt and lets them retry.
- D3 Finance Officer records an over-the-counter payment.
- D4 Receipt: generate `receipt_number`, download `GET /payments/{id}/receipt` as an Arabic PDF (owner or Finance only).
- D5 Refund `paid → refunded` (Finance/Admin only), logged through A3.
- D6 Financial summary page filtered by period and payment type.
- D7 Budgets: show department budgets from `projects.budget` vs spending (agree the exact scope with Slot E).
- D8 Tests: T-04, failed payment path, Citizen B cannot download Citizen A's receipt.

**Slot E: Projects, tasks and documents (R4)**
- E1 Project CRUD (name, department, budget, dates, status) for Urban Planner and Admin.
- E2 Project status transitions (`planned → in_progress → on_hold|completed|cancelled`) via A3.
- E3 Tasks: create and assign to staff users, task board or list per project, assignee can update their own task status.
- E4 Project documents: upload and archive through A5 with uploader metadata.
- E5 Progress view: share of tasks done and budget vs expenditure (needs an `expenditure` field or a `project_expenses` table, decide in your first PR).
- E6 Tests: T-05, Finance/Clerk blocked from projects.

**Slot F: HR (R5)**
- F1 Employee CRUD (position, department, hire date, salary) linked to a user, HR and Admin only.
- F2 Attendance: employee check-in / check-out from the web, HR can add or correct records, `hours_worked` calculated (unit test the calculation). One row per employee per day.
- F3 Leave: new `leave_requests` table (employee, type, from, to, status, approved_by), employee submits, HR approves or rejects.
- F4 Payroll: new `payroll_runs` and `payroll_items` tables (base salary, deductions, bonuses, net), run inside `DB::transaction()`, HR and Admin only.
- F5 Payslip view or PDF per employee (uses A7).
- F6 Tests: T-06, citizen and Clerk blocked from payroll (PRD abuse test).

### Phase 2: cross-module links

Small PRs once the modules above are on `main`:
- Permit fee: an approved permit can create a `permit_fee` payment (C + D).
- Request fee: a certificate request can carry a fee payment (B + D).
- Staff users created by Admin can get an employee record (A + F).
- Task assignees are limited to active staff users (E + A).

### Phase 3: events, dashboards and exports (R6)

| # | Work item | Owner |
| --- | --- | --- |
| G1 | Events and public notices: Admin CRUD, target audience (`all`, `citizens`, `staff`, department), public calendar page, A4 notification to the target group | A |
| G2 | Dashboard shell: one page per role with a grid of widgets | A |
| G3 | Requests and permits widgets + export | B and C |
| G4 | Finance widgets + export (finance report) | D |
| G5 | Projects widgets + export (project report) | E |
| G6 | HR widgets + export (attendance and payroll report) | F |
| G7 | `GET /reports/export?type=…&format=pdf|xlsx` route with the per-role rules from TDD 6.2, queued for large exports | A |
| G8 | Scheduled report email (mocked mail) | A |

### Phase 4: acceptance, QA and deployment

- H1 Automated PHPUnit test of the full PRD Section 6 lifecycle (8 steps plus the abuse test). Slot A writes the skeleton, each owner fills their step.
- H2 RBAC sweep: one test per row of the TDD 6.2 permission matrix.
- H3 Arabic review of every screen (RTL alignment, missing translations, Arabic PDF output).
- H4 `migrate:fresh --seed` in CI, demo seed data for presentations.
- H5 Production Docker notes: HTTPS, queue worker, scheduler, backups.

---

## 4. Timeline (maps to TDD milestones)

| Week | Focus | TDD milestone | Exit condition |
| --- | --- | --- | --- |
| 1 | Sprint 0 (A1–A9). Others: module migrations, models, static views | M1 | Shared services merged, CI green |
| 2–5 | Phase 1: B, C, F core first; D and E start in parallel | M2 | T-01, T-02, T-03, T-08, T-09 pass |
| 4–7 | Finish D (payments, receipts) and F (attendance, payroll) | M3 | T-04, T-06 pass |
| 5–8 | Finish E (projects, tasks, documents) | M4 | T-05 passes |
| 8–9 | Phase 2 links + Phase 3 dashboards, events, exports | M5 | T-07 passes |
| 10–12 | Phase 4 acceptance test, QA, deployment | M6 | Full acceptance test passes |

The TDD milestones add up to about 17 weeks. Because modules run in parallel here, the plan fits in about 12. Stretch it back toward the TDD dates if the team has less time per week.

---

## 5. Branches, PRs and conventions

**Branches**
- `main` is protected: no direct pushes.
- Branch from the latest `main`: `feature/<module>-<item>`, for example `feature/requests-submit`, `feature/permits-review`, `feature/payments-receipt`. Use `fix/<short-name>` for bug fixes.
- Keep a branch to one work item from this plan. Small PRs get reviewed faster and conflict less.

**Before opening a PR**
1. `git pull origin main` and merge or rebase.
2. `docker-compose exec app ./vendor/bin/pint`
3. `docker-compose exec app php artisan test`
4. `docker-compose exec app php artisan migrate:fresh --seed` still works.

**PR rules**
- Title: `[Module] what it does`, for example `[Permits] Clerk can approve and reject permits`.
- The description names the work item ID from this plan (e.g. `C3`) and the PRD/TDD tests it covers.
- At least one review from another slot. Slot A reviews anything touching shared code (`app/Services`, layouts, migrations of shared tables, `bootstrap/app.php`).
- Squash-merge into `main`.

**Code conventions**
- Every UI string goes through `__('...')`, with the Arabic text added to `lang/ar.json` in the same PR.
- Tailwind logical classes only (`ms-`, `me-`, `ps-`, `pe-`, `text-start`, `text-end`). No `ml-`/`mr-`/`text-left`.
- Validation in FormRequest classes, authorization in Policies, status changes through the A3 helper, files through the A5 service.
- Routes grouped per module under `auth` + `role:` middleware. Citizen-facing records are always loaded through the logged-in citizen, never from an ID in the request body.
- New migrations get a new timestamped file. Never edit a migration that is already on `main`.
- Each module keeps its code in its own folders (`app/Http/Controllers/<Module>/`, `resources/views/<module>/`) to avoid merge conflicts.

**Shared files that cause conflicts**

`routes/web.php`, `lang/ar.json` and the sidebar are touched by everyone. To reduce conflicts:
- Each module adds its routes in its own file (`routes/modules/<module>.php`), loaded from `web.php` by Slot A in Sprint 0.
- Add new `ar.json` keys in alphabetical order, and pull `main` right before opening a PR.

---

## 6. Definition of done (per work item)

- [ ] Works in Arabic (RTL) and English
- [ ] Only the roles in TDD 6.2 can reach it; other roles get 403
- [ ] Citizens only see their own records
- [ ] Status changes are recorded with who and when
- [ ] Feature tests for the happy path and at least one failure path
- [ ] Pint and the full test suite pass
- [ ] Reviewed and merged into `main`

---

## 7. Open decisions for the team

1. Who fills slots B to F.
2. Municipal fee and tax amounts for seeders (PRD Section 7 open question).
3. Whether project expenditure is a single field or a `project_expenses` table (E5 / D7).
4. Which PDF and Excel packages to use (A7). Test Arabic output before choosing.
