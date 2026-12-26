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
?>
<!doctype html><html><head><meta charset="utf-8"><title>Dashboard</title>
<style>body{font-family:system-ui;max-width:760px;margin:40px auto;padding:20px}.card{border:1px solid #ddd;border-radius:12px;padding:20px;margin:16px 0}input,button{padding:11px;margin:6px 0;width:100%;box-sizing:border-box}button{background:#0a7a42;color:#fff;border:0;border-radius:8px}table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid #eee;text-align:left}.ok{color:#0a7a42}.err{color:#b00020}</style></head>
<body><h1>Hello, <?=e($user['name'])?></h1><a href="logout.php">Logout</a>
<div class="card"><p>Wallet Balance</p><h2><?=naira((int)$wallet['balance_kobo'])?></h2></div>
<div class="card"><h3>Send Money</h3>
<?php if($msg):?><p class="ok"><?=e($msg)?></p><?php endif;?><?php if($err):?><p class="err"><?=e($err)?></p><?php endif;?>
<form method="post"><input type="hidden" name="csrf" value="<?=Auth::csrf()?>">
<input type="hidden" name="idempotency_key" value="<?=bin2hex(random_bytes(16))?>">
<input name="to_email" type="email" placeholder="Recipient email e.g. ada@moneti.test" required>
<input name="amount" type="number" step="0.01" min="1" placeholder="Amount in Naira" required>
<button>Transfer</button></form></div>
<div class="card"><h3>Transaction History</h3><table><tr><th>Reference</th><th>With</th><th>Amount</th><th>Status</th></tr>
<?php foreach($history as $h):?><tr><td><?=e($h['reference'])?></td><td><?=e($h['counterparty'])?></td>
<td><?=((int)$h['from_wallet_id']===(int)$wallet['id']?'-':'+').naira((int)$h['amount_kobo'])?></td><td><?=e($h['status'])?></td></tr><?php endforeach;?>
</table></div></body></html>
