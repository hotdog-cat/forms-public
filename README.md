# HR Loop Employee Forms

A small native PHP portal that publishes the HRIS Form Library without
duplicating Laravel's form validation and approval workflow.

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

Employee form fields, validation, submissions, approvals, and history remain
owned by the Laravel HRIS.
