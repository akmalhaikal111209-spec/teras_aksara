<?php
require 'bootstrap.php';
$token=trim($_GET['token']??$_POST['token']??'');$error='';$success=false;$reset=null;
if(preg_match('/^[a-f0-9]{64}$/',$token)){$q=$pdo->prepare('SELECT pr.id,pr.user_id FROM password_resets pr WHERE pr.token_hash=? AND pr.used_at IS NULL AND pr.expires_at>NOW() LIMIT 1');$q->execute([hash('sha256',$token)]);$reset=$q->fetch();}
if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $password=$_POST['password']??'';$confirm=$_POST['confirm_password']??'';
  if(!$reset)$error='Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
  elseif(strlen($password)<8)$error='Password baru minimal 8 karakter.';
  elseif($password!==$confirm)$error='Konfirmasi password belum sama.';
  else{
    $pdo->beginTransaction();
    try{$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$reset['user_id']]);$pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=? AND used_at IS NULL')->execute([$reset['id']]);$pdo->commit();$success=true;}
    catch(Throwable $e){$pdo->rollBack();$error='Password belum bisa diperbarui. Coba lagi.';}
  }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Password Baru | Teras Aksara</title><link rel="stylesheet" href="assets/style.css"></head><body class="login-page"><main class="login-shell"><section class="login-welcome"><a class="login-brand" href="index.php"><span class="brand-mark">T</span><span>TERAS AKSARA<small>PERPUSTAKAAN SEKOLAH</small></span></a><p class="eyebrow">KEAMANAN AKUN</p><h1>Buat password<br>yang baru.</h1><p class="welcome-copy">Gunakan password minimal 8 karakter agar akunmu tetap aman.</p></section><section class="login-form-panel"><p class="eyebrow">RESET PASSWORD</p><h2>Atur password baru</h2><?php if($success):?><div class="notice success">Password berhasil diperbarui.</div><a class="button" href="index.php">Kembali ke login</a><?php elseif(!$reset):?><div class="alert" role="alert">Tautan reset tidak valid atau sudah kedaluwarsa.</div><a href="forgot_password.php">Minta tautan baru</a><?php else:?><?php if($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif;?><form method="post" class="login-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="token" value="<?=e($token)?>"><label>Password baru<input name="password" type="password" minlength="8" autocomplete="new-password" required></label><label>Ulangi password<input name="confirm_password" type="password" minlength="8" autocomplete="new-password" required></label><button>Simpan password baru</button></form><?php endif;?></section></main></body></html>
