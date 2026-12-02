<?php
require 'bootstrap.php';
if(!empty($_SESSION['user'])){header('Location: '.role_home($_SESSION['user']['role']));exit;}
$error='';$info='';$mode=($_GET['mode']??'login')==='register'?'register':'login';
$adminCount=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$adminSetupAvailable=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND email IS NULL")->fetchColumn()>0;
if(($_GET['reset']??'')==='success')$info='Password berhasil diperbarui. Silakan masuk dengan password baru.';
if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $mode=($_POST['mode']??'login')==='register'?'register':'login';
  $role=(($_POST['role']??$_GET['role']??'siswa')==='admin')?'admin':'anggota';
  $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';
  if($name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8){$error='Isi nama lengkap dan email yang valid. Password minimal 8 karakter.';}
  elseif($mode==='register'&&$role==='admin'&&$adminCount>0&&!$adminSetupAvailable){$error='Akun admin sudah tersedia. Masuk menggunakan email dan password admin yang terdaftar.';}
  else{
    $find=$pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');$find->execute([$email]);$user=$find->fetch();
    if(!$user&&$mode==='login'&&$role==='anggota'){
      $legacyStudents=$pdo->prepare("SELECT * FROM users WHERE role='anggota' AND email IS NULL AND name=? ORDER BY id");$legacyStudents->execute([$name]);
      foreach($legacyStudents->fetchAll() as $legacyStudent){if(password_verify($password,$legacyStudent['password'])){$pdo->prepare('UPDATE users SET email=? WHERE id=?')->execute([$email,$legacyStudent['id']]);$find->execute([$email]);$user=$find->fetch();break;}}
    }
    if($mode==='register'){
      if($user)$error='Email ini sudah terdaftar. Silakan masuk atau gunakan fitur lupa password.';
      else{
        $accountRole=$role==='admin'?'admin':'anggota';
        if($accountRole==='admin'&&$adminSetupAvailable){
          $legacyAdmin=$pdo->query("SELECT id FROM users WHERE role='admin' AND email IS NULL ORDER BY id LIMIT 1")->fetchColumn();
          $pdo->prepare('UPDATE users SET name=?,email=?,password=? WHERE id=?')->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$legacyAdmin]);
        }else{
          $username=($accountRole==='admin'?'admin_':'siswa_').bin2hex(random_bytes(6));
          $insert=$pdo->prepare('INSERT INTO users(name,username,email,password,role) VALUES(?,?,?,?,?)');
          $insert->execute([$name,$username,$email,password_hash($password,PASSWORD_DEFAULT),$accountRole]);
        }
        $find->execute([$email]);$user=$find->fetch();
      }
    }elseif($role==='admin'&&$mode==='login'&&!$user){
      // Kaitkan akun admin lama tanpa email hanya jika password lamanya benar.
      $legacy=$pdo->query("SELECT * FROM users WHERE role='admin' AND email IS NULL ORDER BY id LIMIT 1")->fetch();
      if($legacy&&$legacy['name']===$name&&password_verify($password,$legacy['password'])){$pdo->prepare('UPDATE users SET email=? WHERE id=?')->execute([$email,$legacy['id']]);$find->execute([$email]);$user=$find->fetch();}
    }
    $roleOkay=$user&&$user['role']===$role;
    $passwordOkay=$roleOkay&&password_verify($password,$user['password']);
    if($passwordOkay){
      if($mode!=='register'&&$name!==$user['name']){$error='Nama tidak sesuai dengan email akun. Periksa kembali nama lengkapmu.';}
      else{session_regenerate_id(true);$_SESSION['user']=['id'=>$user['id'],'name'=>$user['name'],'role'=>$user['role'],'email'=>$user['email']];header('Location: '.role_home($user['role']));exit;}
    }elseif(!$error)$error='Email, nama, password, atau jenis akun tidak sesuai.';
  }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=$mode==='register'?'Daftar':'Masuk'?> | Teras Aksara</title><link rel="stylesheet" href="assets/style.css"></head><body class="login-page"><main class="login-shell"><section class="login-welcome"><a class="login-brand" href="index.php"><span class="brand-mark">T</span><span>TERAS AKSARA<small>PERPUSTAKAAN SEKOLAH</small></span></a><div class="book-illustration" aria-hidden="true"><i></i><i></i><i></i></div><p class="eyebrow">RUANG BACA DIGITAL</p><h1>Cerita baru<br>menunggumu.</h1><p class="welcome-copy">Cari bacaan, simpan buku favorit, dan lihat koleksi perpustakaan dalam satu tempat.</p><div class="welcome-tags"><span>Koleksi pilihan</span><span>Temukan ceritamu</span></div><small class="welcome-footer">Teras Aksara · Perpustakaan sekolah</small></section><section class="login-form-panel"><div class="mobile-login-brand"><span class="brand-mark">T</span> TERAS AKSARA</div><p class="eyebrow"><?= $mode==='register'?(($_GET['role']??'')==='admin'?'SETUP ADMIN':'ANGGOTA BARU'):'SELAMAT DATANG KEMBALI' ?></p><h2><?=$mode==='register'?(($_GET['role']??'')==='admin'?'Buat akun admin':'Buat akun siswa'):'Masuk ke Teras Aksara'?></h2><p class="form-intro">Isi email, nama lengkap, dan password pilihanmu. Password ini dipakai setiap kali masuk.</p><?php if($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif;?><?php if($info):?><div class="notice success" role="status"><?=e($info)?></div><?php endif;?><form method="post" class="login-form" data-validate><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="mode" value="<?=$mode?>"><input type="hidden" name="role" value="<?=($_GET['role']??'siswa')==='admin'?'admin':'siswa'?>"><label>Nama lengkap<input name="name" autocomplete="name" value="<?=e($_POST['name']??'')?>" required></label><label>Email<input name="email" type="email" autocomplete="email" value="<?=e($_POST['email']??'')?>" required></label><label>Password<input name="password" type="password" autocomplete="<?=$mode==='register'?'new-password':'current-password'?>" minlength="8" required></label><button type="submit"><?=$mode==='register'?'Buat akun':(($_GET['role']??'')==='admin'?'Masuk sebagai admin':'Masuk sebagai siswa')?></button></form><div class="auth-links"><?php if($mode==='register'):?><a href="index.php">Sudah punya akun? Masuk</a><?php else:?><a href="index.php?mode=register">Buat akun siswa</a><a href="forgot_password.php">Lupa password?</a><a href="index.php?role=admin">Login admin</a><?php if($adminCount===0||$adminSetupAvailable):?><a href="index.php?mode=register&amp;role=admin"><?=$adminSetupAvailable?'Atur akun admin lama':'Buat akun admin pertama'?></a><?php endif;?><?php endif;?></div></section></main><footer class="login-footer">Perpustakaan sekolah · Literasi untuk semua</footer></body></html>
