<?php
require __DIR__.'/../../src/Database.php'; require __DIR__.'/../../src/Auth.php'; require __DIR__.'/../../src/WalletService.php';
header('Content-Type: application/json');
$user=Auth::user(); if(!$user){http_response_code(401);echo json_encode(['error'=>'Unauthenticated']);exit;}
$data=json_decode(file_get_contents('php://input'),true)??[];
$key=$_SERVER['HTTP_IDEMPOTENCY_KEY']??'';
if(!$key){http_response_code(422);echo json_encode(['error'=>'Idempotency-Key header required']);exit;}
try{
    $pdo=Database::connect(); $svc=new WalletService($pdo); $wallet=$svc->walletForUser($user['id']);
    $txn=$svc->transfer((int)$wallet['id'],$data['to_email']??'',(int)round(($data['amount_naira']??0)*100),$data['reference']??'txn_'.bin2hex(random_bytes(6)),$key);
    http_response_code(201); echo json_encode(['data'=>$txn]);
}catch(Throwable $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);}
