# Continuous integration

| | |
|--|--|
| **Step** | 176 — Configure continuous integration |
| **Parent** | [Format checks](format-checks.md) |
| **Next** | 177 — Perform manual functional QA |
| **Tracker** | [STEP-BY-STEP.md](../STEP-BY-STEP.md) |
| **Date** | 2026-12-02 |
| **Status** | **In progress** — workflow configured; first GitHub run pending |

## Workflow

GitHub Actions configuration: [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml).

The workflow runs for pushes to `main` and for pull requests. It uses a Linux
runner with PHP 8.4, MySQL 8.4 and Node.js 22, then performs:

1. locked PHP dependency installation with Composer;
2. locked frontend dependency installation with `npm ci`;
3. Laravel Pint format verification;
4. Larastan static analysis;
5. frontend ESLint verification;
6. the Vite production build;
7. the Pest test suite, including Chromium browser journeys.

No production, LWS or SMTP secret is used by CI. Tests use the isolated MySQL
service and Laravel's array mailer defined by `phpunit.xml`.

## Completion criterion

This step becomes **COMPLETED** only after the workflow is committed, pushed to
GitHub and its first run finishes successfully. Until then, step 177 remains
locked.
