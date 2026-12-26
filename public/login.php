<?php
require __DIR__.'/../src/Database.php'; require __DIR__.'/../src/Auth.php';
$pdo=Database::connect(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(Auth::attempt($pdo,$_POST['email']??'',$_POST['password']??'')){header('Location: index.php');exit;}
    $error='Invalid email or password.';
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Login</title>
<style>body{font-family:system-ui;max-width:420px;margin:60px auto;padding:20px}input,button{width:100%;padding:12px;margin:8px 0;box-sizing:border-box}button{background:#0a7a42;color:#fff;border:0;border-radius:8px}.err{color:#b00020}</style></head>
<body><h1>Wallet Login</h1><?php if($error):?><p class="err"><?=e($error)?></p><?php endif;?>
<form method="post"><input name="email" type="email" value="demo@moneti.test" required>
<input name="password" type="password" value="password123" required><button>Login</button></form>
<p>Demo: demo@moneti.test / password123</p></body></html>
