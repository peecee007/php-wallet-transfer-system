<?php
class WalletService {
    public function __construct(private PDO $pdo) {}

    public function walletForUser(int $userId): array {
        $s=$this->pdo->prepare("SELECT * FROM wallets WHERE user_id=?");
        $s->execute([$userId]); return $s->fetch();
    }
    public function history(int $walletId, int $limit=20): array {
        $s=$this->pdo->prepare("SELECT t.*, u.name AS counterparty FROM transactions t
            JOIN wallets w ON w.id = CASE WHEN t.from_wallet_id=? THEN t.to_wallet_id ELSE t.from_wallet_id END
            JOIN users u ON u.id=w.user_id
            WHERE t.from_wallet_id=? OR t.to_wallet_id=? ORDER BY t.id DESC LIMIT ?");
        $s->execute([$walletId,$walletId,$walletId,$limit]); return $s->fetchAll();
    }
    /** Amount in kobo. Throws InvalidArgumentException / RuntimeException on failure. */
    public function transfer(int $fromWalletId, string $toEmail, int $amountKobo, string $reference, string $idempotencyKey): array {
        if ($amountKobo <= 0) throw new InvalidArgumentException('Amount must be greater than zero.');
        // Idempotency: a retry returns the original transaction, never debits twice
        $s=$this->pdo->prepare("SELECT * FROM transactions WHERE idempotency_key=?");
        $s->execute([$idempotencyKey]);
        if ($existing=$s->fetch()) return $existing;

        $s=$this->pdo->prepare("SELECT w.* FROM wallets w JOIN users u ON u.id=w.user_id WHERE u.email=?");
        $s->execute([strtolower(trim($toEmail))]);
        $to=$s->fetch();
        if (!$to) throw new InvalidArgumentException('Recipient not found.');
        if ((int)$to['id']===$fromWalletId) throw new InvalidArgumentException('You cannot transfer to yourself.');

        $this->pdo->beginTransaction();
        try {
            // Re-read balance inside transaction; CHECK constraint is final guard against negatives
            $s=$this->pdo->prepare("SELECT balance_kobo FROM wallets WHERE id=?");
            $s->execute([$fromWalletId]); $balance=(int)$s->fetchColumn();
            if ($balance < $amountKobo) throw new RuntimeException('Insufficient funds.');

            $this->pdo->prepare("UPDATE wallets SET balance_kobo=balance_kobo-? WHERE id=?")->execute([$amountKobo,$fromWalletId]);
            $this->pdo->prepare("UPDATE wallets SET balance_kobo=balance_kobo+? WHERE id=?")->execute([$amountKobo,$to['id']]);
            $this->pdo->prepare("INSERT INTO transactions(reference,idempotency_key,from_wallet_id,to_wallet_id,amount_kobo) VALUES(?,?,?,?,?)")
                ->execute([$reference,$idempotencyKey,$fromWalletId,$to['id'],$amountKobo]);
            $txnId=(int)$this->pdo->lastInsertId();

            $bal=function($id){$q=$this->pdo->prepare("SELECT balance_kobo FROM wallets WHERE id=?");$q->execute([$id]);return (int)$q->fetchColumn();};
            $led=$this->pdo->prepare("INSERT INTO ledger_entries(transaction_id,wallet_id,type,amount_kobo,balance_after_kobo) VALUES(?,?,?,?,?)");
            $led->execute([$txnId,$fromWalletId,'debit',$amountKobo,$bal($fromWalletId)]);
            $led->execute([$txnId,$to['id'],'credit',$amountKobo,$bal($to['id'])]);

            $this->pdo->commit();
            $s=$this->pdo->prepare("SELECT * FROM transactions WHERE id=?"); $s->execute([$txnId]);
            return $s->fetch();
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }
}
