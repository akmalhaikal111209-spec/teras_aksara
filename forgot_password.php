<?php
require 'bootstrap.php';
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $email=strtolower(trim($_POST['email']??''));
  if(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='Masukkan alamat email yang valid.';
  else{
    $q=$pdo->prepare('SELECT id,name,email FROM users WHERE email=? LIMIT 1');$q->execute([$email]);$user=$q->fetch();
    if($user){
      $raw=bin2hex(random_bytes(32));$hash=hash('sha256',$raw);$expiry=date('Y-m-d H:i:s',time()+1800);
      $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([$user['id']]);
      $pdo->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,?)')->execute([$user['id'],$hash,$expiry]);
      $base=(isset($_SERVER['HTTPS'])?'https://':'http://').($_SERVER['HTTP_HOST']??'localhost').rtrim(dirname($_SERVER['SCRIPT_NAME']??'/'),'/\\');
      $link=$base.'/reset_password.php?token='.urlencode($raw);
      $subject='Atur ulang password Teras Aksara';$body="Halo {$user['name']},\n\nGunakan tautan ini untuk membuat password baru (berlaku 30 menit):\n$link\n\nJika kamu tidak meminta reset, abaikan email ini.";
      $sent=@mail($user['email'],$subject,$body,'From: Teras Aksara <noreply@teras-aksara.local>');
      if(!$sent)$pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE token_hash=?')->execute([$hash]);
    }
    $message=isset($sent)&&!$sent?'Email reset belum aktif di konfigurasi PHP. Minta admin mengatur SMTP atau mengubah password dari menu Peminjam.':'Jika email terdaftar, tautan reset password sudah dikirim. Cek inbox dan folder spam.';
  }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lupa Password | Teras Aksara</title><link rel="stylesheet" href="assets/style.css"></head><body class="login-page"><main class="login-shell"><section class="login-welcome"><a class="login-brand" href="index.php"><span class="brand-mark">T</span><span>TERAS AKSARA<small>PERPUSTAKAAN SEKOLAH</small></span></a><p class="eyebrow">BANTUAN AKUN</p><h1>Kembali ke<br>ceritamu.</h1><p class="welcome-copy">Kami akan mengirim tautan aman untuk membuat password baru.</p></section><section class="login-form-panel"><p class="eyebrow">RESET PASSWORD</p><h2>Lupa password?</h2><p class="form-intro">Masukkan email yang dipakai saat mendaftar.</p><?php if($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif;?><?php if($message):?><div class="notice success" role="status"><?=e($message)?></div><?php endif;?><form method="post" class="login-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Email<input name="email" type="email" autocomplete="email" required></label><button>Kirim tautan reset</button></form><div class="auth-links"><a href="index.php">Kembali ke login</a></div></section></main></body></html>
