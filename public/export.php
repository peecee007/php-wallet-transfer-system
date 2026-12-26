<?php
require __DIR__.'/../src/Database.php'; require __DIR__.'/../src/Auth.php'; require __DIR__.'/../src/WalletService.php';
$user=Auth::requireLogin(); $pdo=Database::connect(); $svc=new WalletService($pdo);
$wallet=$svc->walletForUser($user['id']);
$history=$svc->history((int)$wallet['id'],1000);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="transactions.csv"');
$out=fopen('php://output','w');
fputcsv($out,['Reference','Date','Counterparty','Direction','Amount (NGN)','Status']);
foreach($history as $h){
    $outgoing=(int)$h['from_wallet_id']===(int)$wallet['id'];
    fputcsv($out,[
        $h['reference'],
        $h['created_at'] ?? '',
        $h['counterparty'],
        $outgoing ? 'Debit' : 'Credit',
        number_format(((int)$h['amount_kobo'])/100,2,'.',''),
        $h['status']
    ]);
}
fclose($out);