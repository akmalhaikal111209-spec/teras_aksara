<?php
require '../bootstrap.php';require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Metode tidak diizinkan.');}check_csrf();
$action=$_POST['action']??'';$id=(int)($_POST['id']??0);
if($action==='delete'){$q=$pdo->prepare("DELETE FROM users WHERE id=? AND role='anggota' AND NOT EXISTS(SELECT 1 FROM loans WHERE user_id=?)");$q->execute([$id,$id]);if(!$q->rowCount()){http_response_code(409);exit('Anggota masih memiliki riwayat transaksi atau tidak ditemukan.');}header('Location: ../members.php?success=deleted');exit;}
$name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';
if(!in_array($action,['create','update'],true)||$name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)){http_response_code(422);exit('Nama lengkap dan email yang valid wajib diisi.');}
$dupe=$pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');$dupe->execute([$email,$id]);if($dupe->fetch()){http_response_code(409);exit('Email sudah dipakai akun lain.');}
if($action==='update'){
  if(!$id){http_response_code(422);exit('ID anggota tidak valid.');}
  if($password!==''){if(strlen($password)<8)exit('Password minimal 8 karakter.');$q=$pdo->prepare("UPDATE users SET name=?,email=?,password=? WHERE id=? AND role='anggota'");$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$id]);}
  else{$q=$pdo->prepare("UPDATE users SET name=?,email=? WHERE id=? AND role='anggota'");$q->execute([$name,$email,$id]);}
  header('Location: ../members.php?success=saved');exit;
}
if(strlen($password)<8)exit('Password anggota minimal 8 karakter.');
$username='siswa_'.bin2hex(random_bytes(6));$q=$pdo->prepare("INSERT INTO users(name,username,email,password,role) VALUES(?,?,?,?,'anggota')");$q->execute([$name,$username,$email,password_hash($password,PASSWORD_DEFAULT)]);header('Location: ../members.php?success=created');
