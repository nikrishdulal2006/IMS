# IMS Nepal

IMS Nepal is a PHP and MySQL inventory and sales application for small and medium-sized businesses. It has separate administrator and staff workspaces and is intended to run locally through XAMPP or WAMP.

## Requirements

- PHP 7.4 or newer with PDO MySQL
- MySQL or MariaDB using InnoDB
- Apache with `.htaccess` overrides enabled
- A configured mail relay for email password recovery

The project uses server-rendered PHP, HTML, CSS, and vanilla JavaScript. No Composer or npm dependencies are required.

## Run locally

1. Place the project in the Apache document root, such as `C:\xampp\htdocs\IMS` or `D:\wamp64\www\IMS`.
2. Start Apache and MySQL/MariaDB.
3. Configure the connection in `config/connector.php`.
4. Ensure the `ims` database and an administrator account have already been created. Normal page requests do not create or reset the database.
5. Open the project root (for example, `http://localhost/IMS/`) to go directly to sign-in. A compact, read-only overview is also available at `http://localhost/IMS/landing/`. Successful sign-ins go to the dashboard for the account's role.

## Accounts

- Administrators create, update, and remove staff accounts from Staff management.
- Public account registration is disabled.
- Password recovery remains available from the sign-in page and requires the account email and a working PHP sendmail-compatible relay.
- Keep database credentials and mail relay settings private; use a dedicated database account outside a local development machine.

## Existing business rules

- VAT is 13% of the line subtotal, rounded to the nearest paisa.
- A sale contains one product and receives a unique bill number.
- Stock is rechecked and deducted in a database transaction when a sale is recorded.
- Low stock is 10 units or fewer.
- Sales retain product and price snapshots; stock movements record inventory changes.

## Project structure

```text
assets/             Local JavaScript
config/             PDO database connection
css/                Shared design tokens, application, login, and error styles
dashboard/          Administrator routing, queries, and actions
errors/             Application error pages
includes/           Authentication, shared helpers, icons, and invoices
landing/            Compact read-only product overview
login/              Sign-in and password-recovery handlers and views
sql/                Database schema, relationships, and manual migrations
staff/              Staff workspace views and navigation
views/              Administrator and shared inventory, sales, and reporting views
dashboard.php       Administrator entry point
Staff_dashboard.php Staff entry point
signin.php          Sign-in, logout, and password recovery
index.php           Root redirect to sign-in
```

## Database safety

The SQL files under `sql/` are for database administration only:

- `01_schema.sql` defines the tables.
- `02_foreign_keys.sql` defines table relationships.
- `03_migrations.sql` contains upgrade statements.

The application does not run schema scripts or migrations automatically. Review and back up the target database before applying a migration. Do not run installer utilities against a database containing business data without first reviewing their effects.

For an existing database, apply the `[users.must_change_password]` statement from `03_migrations.sql` before deploying staff temporary-password enforcement.

## Validation and limitations

There is no automated test suite. PHP syntax can be checked with `php -l` on changed PHP files; JavaScript syntax can be checked with `node --check` on changed scripts. Test administrator and staff workflows with non-production accounts before using the system for live records.

Email recovery depends on the local mail relay. Admins can recover their passwords with an email OTP; staff password resets are handled by an admin, and staff must replace the temporary password at their next login. Each sale contains one product. The administrator manages staff accounts and product catalog changes; staff can review inventory and record sales.
