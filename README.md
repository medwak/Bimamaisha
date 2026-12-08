# BimaMaisha

All-round insurance platform (PHP 8.1+ and PostgreSQL, no framework): 30 products from maternity to
old age, quotes, policies, premium payments, claims, beneficiaries, family members, a cover advisor,
a retirement planner and an admin panel.

## Run it

Needs PHP with `pdo_pgsql`, `mbstring` and `fileinfo`, plus PostgreSQL (or `docker compose up -d`).

    createdb bimamaisha                 # skip if using docker compose
    php db/seed.php                     # creates tables (wipes old ones) and prints the admin password
    php -S localhost:8000 -t public public/index.php

Set `DB_DSN`, `DB_USER`, `DB_PASS` if your database differs from `config.php`.

Daily renewals (cron): `0 6 * * * php /path/to/bimamaisha/bin/renewals.php`

## Test

    createdb bimamaisha_test
    DB_DSN="pgsql:host=localhost;dbname=bimamaisha_test" php tests/run.php

## Layout

    config.php        database, levies, statutory rates
    db/               schema and product seed
    src/services.php  pricing, payments, claims, renewals, advisor
    src/pages/        one file per screen
    public/           entry point and stylesheet
    storage/claims/   uploaded documents (outside the web root)

## Before real customers

- Selling or underwriting insurance in Kenya needs Insurance Regulatory Authority licensing, or a licensed partner.
- Premium rates are made-up samples. An actuary or underwriter must set real ones.
- Payments are simulated: the customer types a code and it is trusted. Replace with M-Pesa Daraja STK push
  and activate cover only from the verified callback.
- Confirm levies, stamp duty, SHIF and NSSF figures in `config.php`.
- Add identity checks, email/SMS, password reset, per-IP rate limiting, HTTPS, audit logs and
  Data Protection Act compliance (health data is sensitive).
- Savings plans record contributions only: no interest, withdrawals or annuity payouts yet.
