<?php
require __DIR__.'/../src/Database.php'; require __DIR__.'/../src/Auth.php';
$pdo=Database::connect(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(Auth::attempt($pdo,$_POST['email']??'',$_POST['password']??'')){header('Location: index.php');exit;}
    $error='Invalid email or password.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Moneti Wallet — Login</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#12211a;
min-height:100vh;display:grid;grid-template-columns:1.1fr 1fr}
.left{background:linear-gradient(150deg,#052e1b,#0a7a42 70%,#12a35c);color:#fff;padding:48px;display:flex;flex-direction:column;justify-content:space-between}
.logo{font-size:28px;font-weight:800;letter-spacing:-.5px}.logo span{color:#7ee2ae}
.left h1{font-size:46px;line-height:1.08;letter-spacing:-1.5px;margin:0 0 18px}
.left p{opacity:.88;font-size:17px;line-height:1.6;max-width:480px}
.features{display:grid;gap:14px;margin-top:34px;font-size:15px}
.features div{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);padding:16px 18px;border-radius:16px}
.right{display:grid;place-items:center;padding:36px;background:#f4f6f5}
.card{background:#fff;width:100%;max-width:420px;padding:36px;border-radius:24px;box-shadow:0 18px 45px rgba(5,46,27,.12)}
.card h2{margin:0 0 8px;font-size:30px;letter-spacing:-.8px}
.sub{color:#68776f;margin:0 0 26px;line-height:1.5}
label{font-size:13px;font-weight:700;color:#40534a}
input{width:100%;padding:14px;margin:7px 0 16px;border:1.5px solid #dfe7e2;border-radius:12px;font-size:15px;outline:none}
input:focus{border-color:#0a7a42;box-shadow:0 0 0 4px #e7f7ee}
button{width:100%;padding:15px;background:#0a7a42;color:#fff;border:0;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer}
button:hover{background:#086337}
.err{background:#fdecec;color:#9b1c1c;padding:13px 15px;border-radius:12px;font-size:14px;margin-bottom:16px}
.demo{background:#e7f7ee;color:#075c31;padding:14px 16px;border-radius:12px;font-size:14px;margin-top:20px;line-height:1.6}
.demo b{font-family:ui-monospace,Consolas,monospace}
@media(max-width:820px){body{grid-template-columns:1fr}.left{padding:30px}.left h1{font-size:34px}.features{display:none}}
</style></head><body>

<section class="left">
<div class="logo">moneti<span>.</span> wallet</div>
<div><h1>Money movement,<br>done correctly.</h1>
<p>A PHP wallet system built around the problems payment companies actually care about: no double debits, no lost money, every kobo accounted for.</p>
<div class="features">
<div>✓ &nbsp;<b>Idempotent transfers</b> — retries never debit twice</div>
<div>✓ &nbsp;<b>Double-entry ledger</b> — every debit has a matching credit</div>
<div>✓ &nbsp;<b>Integer kobo balances</b> — no floating-point money errors</div>
</div></div>
<small>PHP 8 · PDO · SQLite · Prepared statements · CSRF protection</small>
</section>

<main class="right"><div class="card">
<h2>Welcome back</h2><p class="sub">Login to your wallet dashboard.</p>
<?php if($error):?><div class="err"><?=e($error)?></div><?php endif;?>
<form method="post">
<label>Email address</label>
<input name="email" type="email" value="demo@moneti.test" required>
<label>Password</label>
<input name="password" type="password" value="password123" required>
<button>Login to wallet →</button></form>
<div class="demo"><b>Demo account</b><br>demo@moneti.test / password123<br>Send to: ada@moneti.test</div>
</div></main>
</body></html>