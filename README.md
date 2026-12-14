# Invoice App

Invoice and payment tracking for small suppliers and retailers in India.
Create invoices, share a payment link or UPI QR with the customer, and record
payments against each invoice.

> Working name. The final app name is not decided yet. It comes from
> `APP_NAME` in `.env`.

## What it does

- **Business profile:** name, address, GSTIN, UPI ID, bank details, and a
  declaration the supplier accepts before creating invoices.
- **Customers:** add, edit, delete. A customer who has invoices cannot be deleted.
  A supplier's own GSTIN cannot be saved as a customer.
- **Invoices:**
  - Automatic number per financial year (`INV/2026-27/0001`) or a manual number
    (up to 16 characters: letters, numbers, `-`, `/`).
  - GST slabs 0, 0.25, 3, 5, 18 and 40 percent. GST needs a GSTIN in the profile.
  - Seller and customer details are saved on each invoice when it is created, so
    later changes do not alter old invoices.
  - Edit: everything while there are no payments. With payments, only the due
    date and notes.
  - Invoices are cancelled with a reason, never deleted. A cancelled number is
    not reused. An invoice with payments must have them voided first.
- **Payments:** UPI, bank transfer, cash, cheque, other. Partial payments, UTR
  and cheque duplicate checks, void with a reason.
- **Customer payment page** (`/pay/{token}`, no login): amount due, UPI button
  and UPI ID, or bank details when the amount is above the UPI limit.
- **Invoice QR:** UPI QR with the balance filled in. Above Rs 1,00,000 (the
  usual UPI limit) the QR is replaced by a bank transfer note.
- **Dashboard:** billed, received, outstanding and overdue totals.
- **Dates:** date inputs show `dd/mm/yyyy` (flatpickr).

## Tech

Laravel 12, PHP 8.2+, Blade, Alpine.js, Tailwind CSS, Vite, Laravel Breeze
(login). MySQL is recommended. The invoice number lock needs a database that
supports row locks, which SQLite does not.

## Run locally

```
composer install
npm install
copy .env.example .env      (Linux/Mac: cp .env.example .env)
php artisan key:generate
```

Set the database in `.env` (`DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`,
`DB_PASSWORD`), then:

```
php artisan migrate
npm run dev
php artisan serve
```

Open http://127.0.0.1:8000 and register.

Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe` on a
database that has real data. They delete it.

## Tests

```
php artisan test
```

Tests run on an in-memory SQLite database (see `phpunit.xml`), not on your real
database. They cover the invoice calculator, numbering, payments, and invoice
create, edit and cancel.

## Before going live

- `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL` set to the real domain (used in payment links and QR codes)
- A real mail setup (`MAIL_MAILER` is `log` by default, so no email is sent)
- MySQL, HTTPS, and regular database backups
- `npm run build` for production assets