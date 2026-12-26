# Moneti Wallet — PHP Wallet & Transfer System

A fintech wallet system built in **pure PHP 8 + PDO + SQLite** — no framework,
so every backend fundamental is visible in the code.

Built to demonstrate how payment systems prevent the failures that lose money:
double debits, race conditions, floating-point errors, and unaccounted balances.

## Live features

- Secure authentication — `password_hash` / `password_verify`, session regeneration, CSRF tokens
- Wallet dashboard — balance, total sent/received, transaction count
- Instant wallet-to-wallet transfers by recipient email
- Transaction history with references and status
- JSON API endpoint for transfers

## Engineering decisions

| Problem | Solution in this project |
|---|---|
| Retry / double-click debits twice | **Idempotency keys** — a repeated request returns the original transaction |
| Money disappears or appears | **Double-entry ledger** — every debit has a matching credit, with `balance_after` |
| Float rounding loses kobo | Balances stored as **integer kobo**, never floats |
| Partial transfer corrupts balances | **Database transactions** — debit, credit, and ledger commit together or roll back |
| SQL injection | **Prepared statements** everywhere |
| Negative balance | Balance check inside the transaction + `CHECK(balance_kobo >= 0)` constraint |

## Run it in 30 seconds

```bash
php -S localhost:8000 -t public