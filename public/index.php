<?php
require __DIR__.'/../src/Database.php'; require __DIR__.'/../src/Auth.php'; require __DIR__.'/../src/WalletService.php';
$user=Auth::requireLogin(); $pdo=Database::connect(); $svc=new WalletService($pdo);
$wallet=$svc->walletForUser($user['id']); $msg=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    Auth::checkCsrf();
    try{
        $amountKobo=(int)round(((float)($_POST['amount']??0))*100);
        $txn=$svc->transfer((int)$wallet['id'],$_POST['to_email']??'',$amountKobo,'txn_'.bin2hex(random_bytes(6)),$_POST['idempotency_key']??bin2hex(random_bytes(16)));
        $msg='Transfer successful. Reference: '.$txn['reference'];
    }catch(Throwable $ex){ $err=$ex->getMessage(); }
    $wallet=$svc->walletForUser($user['id']);
}
$history=$svc->history((int)$wallet['id']);
$sent=0; $received=0;
foreach($history as $h){
    if((int)$h['from_wallet_id']===(int)$wallet['id']) $sent+=(int)$h['amount_kobo'];
    else $received+=(int)$h['amount_kobo'];
}
$initials=strtoupper(substr($user['name'],0,1));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Moneti Wallet — Dashboard</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f4f6f5;color:#12211a}
.top{background:linear-gradient(135deg,#052e1b,#0a7a42);color:#fff;padding:22px 0 90px}
.wrap{max-width:980px;margin:0 auto;padding:0 20px}
.nav{display:flex;justify-content:space-between;align-items:center}
.logo{font-size:24px;font-weight:800;letter-spacing:-.5px}.logo span{color:#7ee2ae}
.user{display:flex;gap:12px;align-items:center;font-size:14px}
.avatar{width:40px;height:40px;border-radius:50%;background:#fff;color:#0a7a42;display:grid;place-items:center;font-weight:800}
.logout{color:#d8f5e5;text-decoration:none;border:1px solid rgba(255,255,255,.4);padding:8px 14px;border-radius:999px}
.hero{margin-top:38px}.hero p{opacity:.85;margin:0}.hero h1{margin:6px 0 0;font-size:34px}
.balance{background:#fff;border-radius:20px;padding:28px;margin-top:-62px;box-shadow:0 18px 45px rgba(5,46,27,.14);display:flex;justify-content:space-between;flex-wrap:wrap;gap:20px}
.balance small{color:#68776f;text-transform:uppercase;letter-spacing:.12em;font-weight:700}
.balance h2{font-size:42px;margin:8px 0 4px;letter-spacing:-1px}
.pill{display:inline-block;background:#e7f7ee;color:#0a7a42;padding:6px 12px;border-radius:999px;font-size:13px;font-weight:700}
.stats{display:flex;gap:34px}.stats b{display:block;font-size:20px;margin-top:6px}
.grid{display:grid;grid-template-columns:1fr 1.4fr;gap:20px;margin:20px 0 50px}
@media(max-width:760px){.grid{grid-template-columns:1fr}}
.card{background:#fff;border-radius:20px;padding:26px;box-shadow:0 8px 28px rgba(5,46,27,.07)}
.card h3{margin:0 0 6px;font-size:20px}.sub{color:#68776f;font-size:14px;margin:0 0 18px}
label{font-size:13px;font-weight:700;color:#40534a}
input{width:100%;padding:14px;margin:7px 0 16px;border:1.5px solid #dfe7e2;border-radius:12px;font-size:15px;outline:none}
input:focus{border-color:#0a7a42;box-shadow:0 0 0 4px #e7f7ee}
button{width:100%;padding:15px;background:#0a7a42;color:#fff;border:0;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer}
button:hover{background:#086337}
.alert{padding:13px 15px;border-radius:12px;font-size:14px;margin-bottom:16px}
.ok{background:#e7f7ee;color:#075c31}.err{background:#fdecec;color:#9b1c1c}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;color:#68776f;font-size:12px;text-transform:uppercase;letter-spacing:.08em;padding:10px 6px}
td{padding:14px 6px;border-top:1px solid #eef2f0}
.ref{font-family:ui-monospace,Consolas,monospace;font-size:12px;color:#68776f}
.badge{background:#e7f7ee;color:#0a7a42;padding:5px 10px;border-radius:999px;font-weight:700;font-size:12px}
.neg{color:#c0392b;font-weight:800}.pos{color:#0a7a42;font-weight:800}
.empty{text-align:center;color:#68776f;padding:34px 0}
footer{text-align:center;color:#8a978f;font-size:13px;padding:0 0 34px}
</style></head><body>
<header class="top"><div class="wrap">
<div class="nav"><div class="logo">moneti<span>.</span> wallet</div>
<div class="user"><div class="avatar"><?=e($initials)?></div><div><?=e($user['name'])?><br><small><?=e($user['email'])?></small></div>
<a class="logout" href="logout.php">Logout</a></div></div>
<div class="hero"><p>Good day,</p><h1><?=e($user['name'])?></h1></div>
</div></header>

<main class="wrap">
<section class="balance"><div><small>Available balance</small>
<h2><?=naira((int)$wallet['balance_kobo'])?></h2><span class="pill">● Wallet active · NGN</span></div>
<div class="stats"><div><small>Total sent</small><b><?=naira($sent)?></b></div>
<div><small>Total received</small><b><?=naira($received)?></b></div>
<div><small>Transactions</small><b><?=count($history)?></b></div></div></section>

<div class="grid">
<section class="card"><h3>Send money</h3><p class="sub">Instant transfer to another wallet. Retries are protected by idempotency.</p>
<?php if($msg):?><div class="alert ok">✓ <?=e($msg)?></div><?php endif;?>
<?php if($err):?><div class="alert err"><?=e($err)?></div><?php endif;?>
<form method="post"><input type="hidden" name="csrf" value="<?=Auth::csrf()?>">
<input type="hidden" name="idempotency_key" value="<?=bin2hex(random_bytes(16))?>">
<label>Recipient email</label><input name="to_email" type="email" placeholder="ada@moneti.test" required>
<label>Amount (₦)</label><input name="amount" type="number" step="0.01" min="1" placeholder="5,000" required>
<button>Send money →</button></form></section>

<section class="card"><h3>Recent transactions</h3><p class="sub">Every transfer is recorded in a double-entry ledger. <a href="export.php" style="color:#0a7a42;font-weight:800">Export CSV ↓</a></p>
<?php if(!$history):?><div class="empty">No transactions yet.<br>Make your first transfer.</div>
<?php else:?><table><tr><th>Counterparty</th><th>Amount</th><th>Status</th></tr>
<?php foreach($history as $h): $out=(int)$h['from_wallet_id']===(int)$wallet['id'];?>
<tr><td><b><?=e($h['counterparty'])?></b><br><a class="ref" href="receipt.php?ref=<?=e($h['reference'])?>"><?=e($h['reference'])?> · View receipt</a></td>
<td class="<?=$out?'neg':'pos'?>"><?=$out?'−':'+'?><?=naira((int)$h['amount_kobo'])?></td>
<td><span class="badge"><?=e($h['status'])?></span></td></tr><?php endforeach;?></table><?php endif;?>
</section></div></main>
<footer>Built with PHP 8 · PDO · SQLite · Idempotent transfers · Double-entry ledger</footer>
</body></html>