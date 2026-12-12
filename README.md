# UGA Management System

UGA Management System is a web-based academy management platform developed for **Umbrella Academy (UGA Sports Academy)**. It provides a centralized system for managing players, teams, training groups, subscriptions, staff, payroll, expenses, revenues, and director-level reporting.

The application is built with Laravel, Filament, Livewire, and Tailwind CSS, with an Arabic-first, right-to-left administrative interface. It is designed to replace fragmented spreadsheets with a consistent operational and financial workflow.

Official academy page: [UGA Sports Academy on Facebook](https://www.facebook.com/UGASportsAcademy)

## Key Features

- Arabic-first, right-to-left administrative interface with light and dark modes.
- Role-based access for administrators and accountants.
- Player registration with team-filtered training group selection.
- Team and training group management.
- Coach and assistant assignments across multiple teams and groups.
- Job grade management with configurable default salaries.
- Subscription tracking with monthly required, paid, discount, and arrears amounts.
- Payroll generation and staff salary management.
- Revenue and expense management, including daily financial entry.
- Dashboard analytics, charts, and summary widgets.
- Director report portal with password-protected access, configurable widgets, and PDF and Excel exports.
- Deletion safeguards to prevent removing records that are still required by related data.
- Legacy data import and reconciliation commands for migrating cleaned spreadsheet data.
- Automated feature and unit test coverage.

## Technology Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3, Laravel 13 |
| Administration | Filament 3, Livewire 3 |
| Frontend | Blade, Tailwind CSS 4, Vite 8 |
| Database | MySQL 8.0 |
| Testing | PHPUnit 12, SQLite in-memory |
| Reporting | mPDF, PhpSpreadsheet |
| Code style | Laravel Pint |

## Requirements

- PHP 8.3 or newer
- Composer 2
- Node.js 20.19 or newer, or Node.js 22.12 or newer
- MySQL 8.0, or Docker for the provided MySQL service
- Required PHP extensions for Laravel, mPDF, and PhpSpreadsheet

## Local Installation

1. Clone the repository and enter the project directory.

2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Create the environment file:

   ```bash
   cp .env.example .env
   ```

   On Windows:

   ```powershell
   copy .env.example .env
   ```

4. Generate the application key:

   ```bash
   php artisan key:generate
   ```

5. Start the MySQL service using Docker:

   ```bash
   docker compose up -d mysql
   ```

   The application is configured to use MySQL on `127.0.0.1:3307`. If you use an existing MySQL server, update the `DB_*` values in `.env` accordingly.

   Optional: start phpMyAdmin at `http://localhost:8082`.

   ```bash
   docker compose up -d phpmyadmin
   ```

6. Run the database migrations:

   ```bash
   php artisan migrate
   ```

7. Install and build the frontend assets:

   ```bash
   npm install
   npm run build
   ```

8. Start the application:

   ```bash
   php artisan serve
   ```

9. For local development only, create a starter administrator account:

   ```bash
   php artisan db:seed
   ```

   The development seeder creates `test@example.com` with the password `password`. Replace or remove this account before deploying to a production environment.

## Application Access

- Administration panel: `http://localhost:8000/admin`
- Director report portal: `http://localhost:8000/director-report/login`

The director portal password is configured from the **Director Settings** page in the administration panel.

## Legacy Data Import

Cleaned CSV files are stored in `database/imports/cleaned`. The import command defaults to a dry run and only writes changes when `--commit` is supplied.

```bash
# Validate and preview without writing
php artisan import:legacy --dry-run

# Import and persist the cleaned data
php artisan import:legacy --commit

# Reconcile imported totals against the source data
php artisan reconcile:legacy
```

## Testing

The test suite uses an in-memory SQLite database and does not require the MySQL service.

```bash
php artisan test
```

Run the compact test output:

```bash
php artisan test --compact
```

Run the code formatter:

```bash
vendor/bin/pint
```

## Project Structure

```text
app/
  Console/Commands/          Legacy import and reconciliation commands
  Enums/                     Domain enums
  Filament/Resources/        Administrative CRUD resources
  Filament/Widgets/          Dashboard widgets and charts
  Http/Controllers/          Director portal and export controllers
  Models/                    Eloquent models
  Services/                  Reporting and legacy import services
  Support/                   Shared domain and validation helpers
database/
  imports/cleaned/           Cleaned legacy CSV inputs
  migrations/                Database schema
resources/
  css/filament/admin/        Administration panel theme
  views/                     Blade views and director portal templates
routes/
  web.php                    Administration, portal, and export routes
tests/
  Feature/                   Feature and Filament tests
  Unit/                      Unit tests
```

## Production Notes

Before deploying to production:

- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Configure a production database and application URL.
- Run `php artisan migrate --force`.
- Build frontend assets with `npm ci && npm run build`.
- Run `php artisan optimize`.
- Replace the development seeded account and configure the director portal password.
- Ensure the web server has appropriate permissions for `storage` and `bootstrap/cache`.

## Contact

For academy-related inquiries, use the official Facebook page:

[https://www.facebook.com/UGASportsAcademy](https://www.facebook.com/UGASportsAcademy)

## License

This project is intended for internal use by Umbrella Academy. Refer to the repository owner for licensing and usage terms.
