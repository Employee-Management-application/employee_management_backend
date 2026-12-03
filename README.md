# Employee Management: Backend (Laravel)

A Laravel JSON API to list, view, add, edit and delete employees. It also decides which employees the app highlights in green: those who are **active** and have been with the organisation for **more than 5 years**.

This repo is the backend only. The Flutter app is a separate repository: [`employee_management_frontend`](https://github.com/Employee-Management-application/employee_management_frontend).

## Prerequisites

- **PHP 8.3+** with the `pdo_sqlite` and `sqlite3` extensions enabled. On Windows, open your `php.ini` and uncomment:
  ```ini
  extension=pdo_sqlite
  extension=sqlite3
  ```
  Check with `php -m` (both should be listed). [Laravel Herd](https://herd.laravel.com) ships with them enabled.
- **Composer 2.**

No database server is needed: the default database is a SQLite file.

## Setup and run

These commands work in bash and in PowerShell:

```
git clone https://github.com/Employee-Management-application/employee_management_backend.git
cd employee_management_backend
composer install
cp .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate:fresh --seed
php artisan serve
```

- The API is now at <http://localhost:8000/api/employees>. A health check is at <http://localhost:8000/up>.
- `composer run setup` runs the install, `.env`, key, database file and seeding steps in one go. It **resets** the database.
- To reach the API from **another machine**, run `php artisan serve --host=0.0.0.0 --port=8000` and use `http://<this machine's IP>:8000/api`.

## Check that it works

```
curl -H "Accept: application/json" http://localhost:8000/api/employees
```

On Windows PowerShell, use `curl.exe`, or `Invoke-RestMethod http://localhost:8000/api/employees`.

You should get a JSON list of 29 employees, followed by `meta` with the counts.

### Seed data

The seeder creates 9 fixed boundary employees (`EMP-0001` to `EMP-0009`) and 20 generated ones (`EMP-0010` to `EMP-0029`). All joining dates are relative to the day you seed, so the highlights are right whenever you run it. For example:
- `EMP-0003` joined 5 years and 1 day ago, so it is green.
- `EMP-0004` joined exactly 5 years ago, so it is not green.

A database seeded on an earlier day drifts: `EMP-0004` will have more than 5 years by then, so it turns green. Re-run `php artisan migrate:fresh --seed` before a demo.

## Tests and formatting

```
php artisan test
vendor/bin/pint          # Windows: vendor\bin\pint
vendor/bin/pint --test   # check only
```

## Switching to MySQL

Create the database, then change these keys in `.env` and run `php artisan migrate:fresh --seed`:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=employee_management
DB_USERNAME=root
DB_PASSWORD=
```

No code changes are needed.
