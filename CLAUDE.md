# CLAUDE.md: employee_management_backend

## Project

A Laravel JSON API for managing employees: list, view, add, edit and delete. It also decides which employees the UI highlights in green: those who are **active** and have been with the organisation for **more than 5 years**.

- **This repo is the backend only.** The Flutter web app is a separate repository, [`employee_management_frontend`](https://github.com/Employee-Management-application/employee_management_frontend). Do not add Flutter or Dart code, or turn this into a monorepo.
- **Stack:** PHP 8.3+, Laravel 13, Carbon 3, SQLite by default (MySQL works by changing `.env`), PHPUnit 12, Laravel Pint.
- **No authentication.**

### Business rules

- **BR-1 Status.** An employee is either `active` or `inactive` (`App\Enums\EmployeeStatus`).
- **BR-2 Today.** "Today" is the current calendar date in the app timezone (`config('app.timezone')`, UTC). Only dates are compared; the time of day plays no part.
- **BR-3 Years of service.** Whole years completed between `date_of_joining` and today, rounded down, never negative.
- **BR-4 Long-serving active (the green highlight).** `status == active AND date_of_joining < today − 5 years`. "More than 5 years" is **strict**: someone who joined exactly 5 years ago today is not highlighted, and one day earlier they are.
  - Leap days follow Carbon's `subYears()` overflow. On 2028-02-29, "today − 5 years" is 2023-03-01.
  - So, as of 2029-02-28, an employee who joined on 2024-02-29 has 4 years and is not highlighted; on 2029-03-01 they have 5 and are.

### API

Every endpoint is under `/api` and speaks JSON (`Accept: application/json`). Any origin is allowed (CORS), including the preflight for `POST`, `PUT` and `DELETE`.

| Method and path | What it does | Success |
|---|---|---|
| `GET /api/employees` | every employee plus counts, ordered by `date_of_joining` then `id` (longest-serving first) | `200`: `{"data": [Employee, ...], "meta": {...}}` |
| `GET /api/employees/{id}` | one employee | `200`: `{"data": Employee}` |
| `POST /api/employees` | add an employee | `201`: `{"data": Employee}` |
| `PUT /api/employees/{id}` | replace the seven editable fields | `200`: `{"data": Employee}` |
| `DELETE /api/employees/{id}` | delete permanently | `204`, empty body |

- **Employee** has exactly these 12 fields, in this order:
  - `id`, `employee_code` (`EMP-` plus the id padded to 4 digits, e.g. `EMP-0001`), `first_name`, `last_name`, `full_name`, `email`, `designation`, `department`;
  - `date_of_joining` (`YYYY-MM-DD`), `status` (`active` or `inactive`);
  - `years_of_service` (BR-3) and `is_long_serving_active` (BR-4).
- **meta:** `total`, `active_count`, `long_serving_active_count`, `long_service_threshold_years` (5), `as_of` (today, `YYYY-MM-DD`).
- **Editable fields**, all required on both `POST` and `PUT`:

  | Field | Rules |
  |---|---|
  | `first_name`, `last_name`, `designation`, `department` | text, 1–100 characters after trimming |
  | `email` | valid email, at most 191 characters, unique. Stored lower-case, so addresses that differ only in case clash |
  | `date_of_joining` | `YYYY-MM-DD`, a real date, not after today |
  | `status` | `active` or `inactive` |

  The server works out `id`, `employee_code`, `full_name`, `years_of_service` and `is_long_serving_active`, and ignores them if a client sends them. Ids and codes are never reused.
- **Errors** are JSON and never include debug details, even with `APP_DEBUG=true`:
  - unknown employee: `404` `{"message": "Employee not found."}`;
  - unknown route: `404` `{"message": "Not found."}`;
  - invalid input: `422` `{"message": "...", "errors": {"<field>": ["..."]}}`.

## Repo structure

```
app/
  Enums/EmployeeStatus.php                     # BR-1: active | inactive
  Models/Employee.php                          # BR-2 to BR-4: yearsOfService(), isLongServingActive(); createWithGeneratedCode()
  Http/Controllers/Api/EmployeeController.php  # index, show, store, update, destroy
  Http/Requests/EmployeeRequest.php            # validation for POST and PUT
  Http/Resources/EmployeeResource.php          # the 12 Employee fields, in order
bootstrap/app.php                              # api routes + message-only JSON errors for api/*
config/                                        # Laravel config (timezone UTC in app.php)
database/
  migrations/…_create_employees_table.php
  migrations/…_make_employee_code_nullable_on_employees_table.php
  factories/EmployeeFactory.php
  seeders/EmployeeSeeder.php                   # 9 boundary employees + 20 generated ones
  seeders/DatabaseSeeder.php
routes/api.php                                 # Route::apiResource('employees', ...)
tests/
  Unit/EmployeeServiceRulesTest.php            # BR-3 / BR-4 truth table and leap days
  Feature/EmployeeIndexTest.php                # GET /api/employees: fields, types, order, meta, CORS, errors
  Feature/EmployeeSeederTest.php               # the seeded boundary rows
  Feature/EmployeeCrudTest.php                 # show, create, update, delete, validation, errors
```

## Rules

- **The API above is shared with the frontend repo.** Never change it without asking the user.
- **BR-3 and BR-4 are implemented once,** in `App\Models\Employee` (`yearsOfService()`, `isLongServingActive()`). Controllers, resources and seeders call those methods. Nothing else computes the rule, and clients never recompute it.
- **Validation** lives in `App\Http\Requests\EmployeeRequest`. Responses always go through `App\Http\Resources\EmployeeResource`.
- **New employees** are created with `Employee::createWithGeneratedCode()`, so the code always matches the id.
- **Seed dates** are relative to the day the seeder runs. Keep the boundary rows `EMP-0001` to `EMP-0009`:
  - 12 years, 8 years, 5 years + 1 day, exactly 5 years and 5 years − 1 day, 2 years and today, all active;
  - 10 years and 3 years, both inactive.
- **No authentication**, and no Flutter or Dart code in this repo.
- **Before finishing a change:** run `vendor/bin/pint` and `php artisan test` (all passing). Add tests for every rule or API change.
