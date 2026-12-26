<?php
require __DIR__.'/../src/Database.php'; require __DIR__.'/../src/WalletService.php';
$tmp=sys_get_temp_dir().'/wallet_test_'.uniqid().'.sqlite';
$pdo=Database::connect($tmp); $svc=new WalletService($pdo);
$demo=$svc->walletForUser(1); $ada=$svc->walletForUser(2);
function check($name,$cond){echo ($cond?"PASS":"FAIL").": $name\n"; if(!$cond) exit(1);}

$svc->transfer((int)$demo['id'],'ada@moneti.test',500000,'txn_test_1','key-1'); // NGN 5,000
check('balance debited', (int)$svc->walletForUser(1)['balance_kobo']===4500000);
check('balance credited', (int)$svc->walletForUser(2)['balance_kobo']===1750000);

$svc->transfer((int)$demo['id'],'ada@moneti.test',500000,'txn_test_1','key-1'); // retry
check('idempotent retry does not double-debit', (int)$svc->walletForUser(1)['balance_kobo']===4500000);
check('ledger has debit + credit', (int)$pdo->query("SELECT COUNT(*) FROM ledger_entries")->fetchColumn()===2);

try{ $svc->transfer((int)$demo['id'],'ada@moneti.test',999999999,'txn_test_2','key-2'); check('insufficient funds rejected',false);}
catch(RuntimeException $e){ check('insufficient funds rejected',true); }

try{ $svc->transfer((int)$demo['id'],'demo@moneti.test',1000,'txn_test_3','key-3'); check('self transfer rejected',false);}
catch(InvalidArgumentException $e){ check('self transfer rejected',true); }
echo "All tests passed.\n"; @unlink($tmp);
