# PHP Wallet & Transfer System

A fintech wallet system built in pure PHP 8 + PDO + SQLite. No framework required.

Built to demonstrate backend fundamentals relevant to payment companies:
- Secure authentication (`password_hash` / `password_verify`, sessions, CSRF tokens)
- Money stored as integer kobo (no float errors)
- Atomic transfers using database transactions
- Idempotency keys (retrying a transfer never double-debits)
- Double-entry ledger (every debit has a matching credit)
- Prepared statements everywhere (SQL injection safe)
- Insufficient funds + self-transfer validation

## Run it (30 seconds)
```bash
php -S localhost:8000 -t public
```
Open http://localhost:8000
Database auto-creates and seeds on first run.

## Demo accounts
| Email | Password | Balance |
|---|---|---|
| demo@moneti.test | password123 | NGN 50,000 |
| ada@moneti.test | password123 | NGN 12,500 |

## Run tests
```bash
php tests/run_tests.php
```

## Structure
```
public/index.php      Dashboard + transfer form
public/login.php      Login
public/logout.php
src/Database.php      PDO connection + schema + seed
src/Auth.php          Login / session / CSRF
src/WalletService.php Transfer logic, ledger, idempotency
tests/run_tests.php   Transfer, idempotency, insufficient funds tests
```

## API endpoint
`POST /api/transfer.php` (logged in, JSON)
Headers: `Idempotency-Key: <unique-string>`
```json
{"to_email":"ada@moneti.test","amount_naira":5000,"reference":"txn_001"}
```
