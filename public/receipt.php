<?php
require __DIR__.'/../src/Database.php'; require __DIR__.'/../src/Auth.php'; require __DIR__.'/../src/WalletService.php';
$user=Auth::requireLogin(); $pdo=Database::connect(); $svc=new WalletService($pdo);
$wallet=$svc->walletForUser($user['id']);
$ref=$_GET['ref'] ?? '';

$s=$pdo->prepare("SELECT t.*, fu.name AS from_name, fu.email AS from_email,
    tu.name AS to_name, tu.email AS to_email
    FROM transactions t
    JOIN wallets fw ON fw.id=t.from_wallet_id JOIN users fu ON fu.id=fw.user_id
    JOIN wallets tw ON tw.id=t.to_wallet_id JOIN users tu ON tu.id=tw.user_id
    WHERE t.reference=? AND (t.from_wallet_id=? OR t.to_wallet_id=?)");
$s->execute([$ref,$wallet['id'],$wallet['id']]);
$txn=$s->fetch();
if(!$txn){ http_response_code(404); exit('Receipt not found.'); }
?>
<!doctype html><html><head><meta charset="utf-8"><title>Receipt <?=e($txn['reference'])?></title>
<style>
body{font-family:system-ui;background:#f4f6f5;margin:0;padding:40px 20px;color:#12211a}
.receipt{max-width:520px;margin:0 auto;background:#fff;border-radius:24px;padding:38px;box-shadow:0 18px 45px rgba(5,46,27,.12)}
.logo{font-size:24px;font-weight:800}.logo span{color:#0a7a42}
.ok{width:64px;height:64px;border-radius:50%;background:#e7f7ee;color:#0a7a42;display:grid;place-items:center;font-size:32px;margin:28px auto 14px}
h1{text-align:center;font-size:36px;margin:0;letter-spacing:-1px}
.center{text-align:center;color:#68776f}
.row{display:flex;justify-content:space-between;gap:20px;padding:15px 0;border-top:1px solid #eef2f0;font-size:15px}
.row span{color:#68776f}.row b{text-align:right;word-break:break-all}
.badge{background:#e7f7ee;color:#0a7a42;padding:5px 12px;border-radius:999px}
button{width:100%;padding:15px;background:#0a7a42;color:#fff;border:0;border-radius:12px;font-weight:800;font-size:16px;cursor:pointer;margin-top:24px}
a{display:block;text-align:center;margin-top:16px;color:#0a7a42;font-weight:700;text-decoration:none}
@media print{button,a{display:none}body{background:#fff}}
</style></head><body>
<div class="receipt">
<div class="logo">moneti<span>.</span> wallet</div>
<div class="ok">✓</div>
<p class="center">Transfer successful</p>
<h1><?=naira((int)$txn['amount_kobo'])?></h1>
<p class="center"><?=e($txn['created_at'] ?? '')?></p>
<div class="row"><span>From</span><b><?=e($txn['from_name'])?><br><?=e($txn['from_email'])?></b></div>
<div class="row"><span>To</span><b><?=e($txn['to_name'])?><br><?=e($txn['to_email'])?></b></div>
<div class="row"><span>Reference</span><b><?=e($txn['reference'])?></b></div>
<div class="row"><span>Status</span><b class="badge"><?=e($txn['status'])?></b></div>
<button onclick="window.print()">Print / Save as PDF</button>
<a href="index.php">← Back to dashboard</a>
</div></body></html>