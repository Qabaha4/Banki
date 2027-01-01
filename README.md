# Banki · بنكي

**Know where every account stands.** Banki is a personal money ledger: record income, spending and transfers across all your accounts and currencies, and every balance stays up to date. It works in English and Arabic, on a phone or a computer, in light and dark.

Banki keeps the books only. It is not a bank, it does not connect to one, and it never moves real money.

![The dashboard: total balance, accounts, recent transactions and the month in and out](.github/screenshots/dashboard.png)

*All screenshots show the built-in demo data.*

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [The website](#the-website)
- [Privacy and security](#privacy-and-security)
- [Built with](#built-with)
- [Getting started](#getting-started)
- [Configuration](#configuration)
- [AI apps](#ai-apps)
- [Development](#development)
- [Deployment](#deployment)

## Features

**Everyday use**

- **Accounts** of six types (checking, savings, credit, investment, cash and other), each with its own currency and opening balance. Accounts you no longer use can be set inactive.
- **Income, expenses and transfers**, including transfers between currencies at the rate you actually got.
- **Separate totals for each currency**, so dinars never get mixed into dollars. USD, EUR, GBP, JPY, SAR, AED, EGP, JOD, KWD, QAR, BHD and OMR come ready, and an administrator can add more.
- **Dashboard** with balances, recent transactions and money in and out for the month.
- **Account reports** for any date range, with opening and closing balances, ready to print.
- **Search** across accounts and transactions, with filters.
- **Activity history** of what was added, changed or removed, with a way to bring deleted entries back.

**Comfort**

- English and Arabic, with a true right-to-left layout.
- Light and dark themes.
- A layout made for phones, which can be added to the home screen.

**Administration** (`/admin`)

- Users, currencies and audit log.
- Full system backups and restore.
- Control over what AI apps may do.

## Screenshots

| Accounts | One account |
|---|---|
| ![List of accounts with balances, one hidden and one locked](.github/screenshots/accounts.png) | ![An account's balance and its transactions by day](.github/screenshots/account.png) |

| Transactions | Account report |
|---|---|
| ![Transactions with income, expenses and net for each currency](.github/screenshots/transactions.png) | ![Printable report with opening balance, totals and running balance](.github/screenshots/report.png) |

| Activity history | Landing page |
|---|---|
| ![Log of created transactions](.github/screenshots/activity.png) | ![Landing page with an interactive sample ledger](.github/screenshots/landing.png) |

**On a phone**

| Dashboard | Transactions | Arabic |
|---|---|---|
| <img src=".github/screenshots/mobile-dashboard.png" width="260" alt="Dashboard on a phone"> | <img src=".github/screenshots/mobile-transactions.png" width="260" alt="Transactions on a phone"> | <img src=".github/screenshots/mobile-arabic.png" width="260" alt="Arabic dashboard, laid out right to left"> |

## The website

| Area | What is there |
|---|---|
| Landing page (`/`) | What the app does, with a sample ledger visitors can try. Nothing they do there is saved. |
| Sign in and sign up | Registration, email verification, password reset and two-factor sign-in. |
| App (`/dashboard`) | Dashboard, accounts, transactions, reports and activity history. |
| Settings (`/settings`) | Profile, password, two-factor sign-in, passcode, AI apps and appearance. |
| Admin panel (`/admin`) | For administrators only. |

Developed by [Qabaha](https://qabaha.net/). Source code: [github.com/Qabaha4/Banki](https://github.com/Qabaha4/Banki).

## Privacy and security

- **Passcode** of 4 or 6 digits to hide balances and lock accounts. Digits are masked as soon as they are typed, and the passcode is asked for again after five idle minutes.
- **Locked accounts** show neither their balance nor their history until the passcode is entered.
- **Two-factor sign-in** with an authenticator app and recovery codes.
- Each person sees only their own accounts and transactions.
- Guessing is slowed down: sign-in, two-factor codes and the passcode are rate limited, and the passcode also has an hourly and a daily limit.
- Changing or resetting the password signs out other sessions. Changing the email address needs the password.
- An audit log records sign-ins, failed attempts, two-factor changes, AI app connections and backups.
- Security headers, including a content security policy. Backups and the audit log are for administrators only.

In production set `APP_ENV=production`, `APP_DEBUG=false`, serve over HTTPS, and set `APP_URL` to the address people visit: requests for any other host are refused.

## Built with

- [Laravel 13](https://laravel.com) (PHP 8.4 or newer)
- [Vue 3](https://vuejs.org) with [Inertia 3](https://inertiajs.com) and TypeScript
- [Tailwind CSS 4](https://tailwindcss.com) and [Reka UI](https://reka-ui.com)
- [Filament 5](https://filamentphp.com) for the admin panel
- Laravel Fortify, Passport and MCP
- [Pest](https://pestphp.com) for tests

## Getting started

You need PHP 8.4+, Composer, Node.js 22.13+ and a database. SQLite is the default; MySQL works too.

```bash
git clone https://github.com/Qabaha4/Banki.git
cd Banki

composer install
npm install

cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed

composer dev
```

Then open <http://localhost:8000>.

Outside production, seeding also creates sample users. `demo@example.com` has six months of entries to explore. Sample sign-in details are in [`database/seeders`](database/seeders). In production only the currencies are seeded.

## Configuration

| Variable | What it does |
|---|---|
| `APP_NAME` | The name shown everywhere: pages, tab titles, installed app, emails, admin panel and AI apps. Use quotes if it has spaces. |
| `APP_URL` | The address of your site. |
| `APP_TIMEZONE` | The server's timezone. |
| `DB_*` | Database connection. |
| `MAIL_*` | Needed for email verification and password reset. |

If the configuration is cached, run `php artisan config:cache` after changing `.env`.

## AI apps

Banki includes an [MCP](https://modelcontextprotocol.io) server at `/mcp`, so an AI assistant can read your books or add entries for you.

Nothing is allowed until an administrator turns it on. Each person then chooses, for each app they connect, whether it may see accounts, see transactions, add entries, add transfers, edit or delete. Apps sign in with OAuth, and you can disconnect them in **Settings → AI apps**.

The sign-in keys have to exist once on each server:

```bash
php artisan passport:keys
```

## Development

```bash
composer dev                                  # server, queue, logs and Vite
php -d memory_limit=1G vendor/bin/pest        # tests
vendor/bin/pint                               # PHP style
npm run lint                                  # JavaScript style
npm run build                                 # production assets
```

Backups can also be made from the command line:

```bash
php artisan backup:create
php artisan backup:restore {backup-id}
```

## Deployment

Build the assets, upload the app, and keep the server's own `.env` and `storage`. Back up first.

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

Then, on the server:

```bash
php artisan migrate --force
php artisan optimize
```

## Contributing

Issues and pull requests are welcome. Please add tests for changes in behavior and make sure the existing ones pass.

## License

MIT
