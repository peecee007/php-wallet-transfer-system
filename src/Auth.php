<?php
class Auth {
    public static function start(): void { if(session_status()===PHP_SESSION_NONE) session_start(); }
    public static function user(): ?array { self::start(); return $_SESSION['user'] ?? null; }
    public static function requireLogin(): array { $u=self::user(); if(!$u){header('Location: login.php');exit;} return $u; }
    public static function attempt(PDO $pdo,string $email,string $password): bool {
        $s=$pdo->prepare("SELECT * FROM users WHERE email=?"); $s->execute([strtolower(trim($email))]);
        $u=$s->fetch();
        if($u && password_verify($password,$u['password_hash'])){
            self::start(); session_regenerate_id(true);
            $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email']];
            return true;
        } return false;
    }
    public static function csrf(): string { self::start(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function checkCsrf(): void {
        self::start();
        if(!hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')){http_response_code(419);exit('Invalid CSRF token');}
    }
}
function naira(int $kobo): string { return 'NGN ' . number_format($kobo/100,2); }
function e(string $v): string { return htmlspecialchars($v,ENT_QUOTES,'UTF-8'); }
