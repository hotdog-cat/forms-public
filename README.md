# HR Loop Employee Forms

A native PHP portal that renders all employee forms locally while Laravel
provides employee verification, validation, submission storage, numbering,
and approval workflow data through a private JSON API.

## Structure

- `app/Controllers` — request handlers
- `app/Core` — routing, views, environment, and session helpers
- `app/Http` — HRIS API client
- `bootstrap` — application bootstrap
- `config` — application configuration
- `public` — the only web-facing entry point and assets
- `resources/views` — PHP templates
- `routes` — web route definitions
- `storage/logs` — runtime logs

## Setup

1. Copy `.env.example` to `.env`.
2. Set `HRIS_API_KEY` to the same value as Laravel's
   `FORMS_PUBLIC_API_KEY`.
3. Ensure the Laravel HRIS is reachable at `HRIS_URL`.
4. Open `http://localhost/forms-public/`.

For PHP's built-in development server, run `php -S localhost:8001` from the
project root and open `http://localhost:8001/`. The application automatically
adjusts its route and asset paths for this mode.

Employee form fields, validation, submissions, and approvals remain coordinated
with the Laravel HRIS. Form titles, card descriptions, and native field layouts
are configured locally in `config/forms.php`; Laravel only provides the private
verification, validation, and submission APIs. Employees can view submission
history after signing in to HR Loop.
