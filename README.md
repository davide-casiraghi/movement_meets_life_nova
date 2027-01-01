## Movement Meets Life

[![Tests](https://github.com/davide-casiraghi/movement_meets_life_nova/actions/workflows/laravel.yml/badge.svg)](https://github.com/davide-casiraghi/movement_meets_life_nova/actions/workflows/laravel.yml)

The website of the physiotherapy practice and, inside it, the practice management app ("gestionale").

- **Public website** (Italian and English): posts, events, glossary, testimonials, quotes and the
  online booking page "Prenota un trattamento" (the previous booking page is still at
  `/it/prenota-un-trattamento-old`, hidden from the menu and the sitemap).
- **Site admin** (`/dashboard`): the content of the website, for the Super Admin and Admin roles.
- **Gestionale** (`/gestionale`): calendar, patients and evaluations, accounting and invoices,
  Sistema TS, forms and consents, evaluation sheets, price list, online bookings, settings
  (studio data, collaborators and their working hours) and the access log.

## Stack

- PHP 8.4, Laravel 13
- Filament 4 (the gestionale panel), Livewire 3, Alpine.js, Tailwind CSS 4, Vite
- Jetstream / Fortify (site login), spatie/laravel-permission (roles)
- spatie/laravel-translatable and mcamara/laravel-localization (it / en, default `it`)
- FullCalendar (gestionale calendar), dompdf (PDF of invoices and forms)
- spatie/laravel-backup (encrypted backups)
- PHPUnit 13, Larastan

## Health data and privacy (GDPR)

The gestionale handles health data, so:

- the clinical fields (notes, evaluations, medical history, fiscal code, ...) are **encrypted** in the database;
- access to `/gestionale` requires **two-factor authentication** (authenticator app, with recovery codes);
- every view, creation, change and deletion of patient data is written to the **access log**
  (Registro accessi), kept for 24 months;
- the database backup is **encrypted** (AES-256) and refuses to run without `BACKUP_ARCHIVE_PASSWORD`;
- the online booking emails (notification to the studio, confirmation to the patient) contain no health data.

## Development environment

The project runs locally on [Laravel Herd](https://herd.laravel.com) (macOS), at
`http://movement-meets-life-nova.test`, with MySQL.

```
git clone git@github.com:davide-casiraghi/movement_meets_life_nova.git
cd movement_meets_life_nova

cp .env.example .env          # then set DB_*, APP_URL, MAIL_* ...
composer install
php artisan key:generate
php artisan migrate --seed    # roles, countries, categories
php artisan storage:link

npm install
npm run build                 # or: npm run dev
```

The compiled assets (`public/build`) are committed: after changing CSS or JS run `npm run build`
and commit the result too.

### Access to the gestionale

Give the "Fisioterapista" role to a user, then log in at `/gestionale` and set up the two-factor
authentication:

```
php artisan gestionale:grant-access someone@example.com            # --revoke to remove it
php artisan gestionale:reset-2fa someone@example.com               # lost phone: set it up again
```

### Configuration

Besides the usual Laravel settings, `.env` holds:

- `GESTIONALE_*`: studio data used as defaults (name, address, VAT number, bank details, time zone,
  calendar name) and the online booking (`GESTIONALE_BOOKING_PROFESSIONAL_EMAIL`,
  `GESTIONALE_BOOKING_NOTIFY_EMAIL`). Most studio data can also be edited in
  Gestionale > Impostazioni. See `config/gestionale.php`.
- `BACKUP_*`: password of the encrypted backups and the off-site S3 bucket (EU region).
- `WHATSAPP_NUMBER`: the WhatsApp button in the footer.
- `WEBMASTER_MAIL`: receives the output of the expiring events task.
- `MAIL_*`: in development use a test inbox such as Mailtrap.

## Workflow

- `main` is the only branch: work on it and push to it.
- Every push runs the tests on GitHub Actions (`.github/workflows/laravel.yml`).
- Deploy on the server:

```
git pull
php artisan migrate
```

## Tests

```
php artisan test
```

The tests use SQLite in memory (see `phpunit.xml`), so they never touch the local database.

Static analysis:

```
./vendor/bin/phpstan analyse --memory-limit=2G
```

## Scheduled tasks

The server must run the Laravel scheduler (`* * * * * php artisan schedule:run`). It runs:

| Task | When |
|---|---|
| `sitemap:generate` | daily |
| `gestionale:backup` (encrypted database backup) | daily at 02:30 |
| `gestionale:backup --if-missing` (only if the backup of the night is missing) | daily at 03:30, 05:30 and 07:30 |
| `backup:clean` / `backup:monitor` | daily at 03:15 / 09:00 |
| emails for expiring repetitive events | daily |
| prune the access log older than 24 months | monthly |

## Maintenance mode

```
php artisan down --render="maintenance"
php artisan up
```
