<?php
class Database {
    public static function connect(string $path = __DIR__ . '/../database.sqlite'): PDO {
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        self::migrate($pdo);
        return $pdo;
    }
    private static function migrate(PDO $pdo): void {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL, email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS wallets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER UNIQUE NOT NULL REFERENCES users(id),
            balance_kobo INTEGER NOT NULL DEFAULT 0 CHECK(balance_kobo >= 0),
            currency TEXT NOT NULL DEFAULT 'NGN')");
        $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference TEXT UNIQUE NOT NULL, idempotency_key TEXT UNIQUE NOT NULL,
            from_wallet_id INTEGER NOT NULL REFERENCES wallets(id),
            to_wallet_id INTEGER NOT NULL REFERENCES wallets(id),
            amount_kobo INTEGER NOT NULL CHECK(amount_kobo > 0),
            status TEXT NOT NULL DEFAULT 'successful',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS ledger_entries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transaction_id INTEGER NOT NULL REFERENCES transactions(id),
            wallet_id INTEGER NOT NULL REFERENCES wallets(id),
            type TEXT NOT NULL CHECK(type IN ('debit','credit')),
            amount_kobo INTEGER NOT NULL, balance_after_kobo INTEGER NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
            $hash = password_hash('password123', PASSWORD_DEFAULT);
            $u = $pdo->prepare("INSERT INTO users(name,email,password_hash) VALUES(?,?,?)");
            $w = $pdo->prepare("INSERT INTO wallets(user_id,balance_kobo) VALUES(?,?)");
            $u->execute(['Demo User','demo@moneti.test',$hash]); $w->execute([$pdo->lastInsertId(), 5000000]);
            $u->execute(['Ada Lovelace','ada@moneti.test',$hash]); $w->execute([$pdo->lastInsertId(), 1250000]);
        }
    }
}
