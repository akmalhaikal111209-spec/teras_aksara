<?php
require '../bootstrap.php';require_login();
function favorite_error(int $status,string $message): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>$message]);exit;}
if($_SESSION['user']['role']!=='anggota')favorite_error(403,'Fitur favorit hanya untuk siswa.');
if($_SERVER['REQUEST_METHOD']!=='POST')favorite_error(405,'Metode tidak diizinkan.');check_csrf();
$bookId=filter_var($_POST['book_id']??null,FILTER_VALIDATE_INT);if(!$bookId||$bookId<1)favorite_error(422,'Buku tidak valid.');
$check=$pdo->prepare('SELECT id FROM books WHERE id=?');$check->execute([$bookId]);if(!$check->fetch())favorite_error(404,'Buku tidak ditemukan.');
$userId=(int)$_SESSION['user']['id'];
$action=$_POST['action']??'toggle';
if(!in_array($action,['save','remove','toggle'],true)){http_response_code(422);exit('Aksi favorit tidak valid.');}

if($action==='save'){
    // Idempotent: klik ulang atau kirim ulang tidak membuat baris favorit ganda.
    $pdo->prepare('INSERT IGNORE INTO favorites(user_id,book_id) VALUES(?,?)')->execute([$userId,$bookId]);
    $saved=true;
}elseif($action==='remove'){
    $pdo->prepare('DELETE FROM favorites WHERE user_id=? AND book_id=?')->execute([$userId,$bookId]);
    $saved=false;
}else{
    $exists=$pdo->prepare('SELECT 1 FROM favorites WHERE user_id=? AND book_id=?');$exists->execute([$userId,$bookId]);
    if($exists->fetchColumn()){$pdo->prepare('DELETE FROM favorites WHERE user_id=? AND book_id=?')->execute([$userId,$bookId]);$saved=false;}
    else{$pdo->prepare('INSERT IGNORE INTO favorites(user_id,book_id) VALUES(?,?)')->execute([$userId,$bookId]);$saved=true;}
}
$count=$pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id=?');$count->execute([$userId]);
header('Content-Type: application/json; charset=utf-8');echo json_encode(['saved'=>$saved,'count'=>(int)$count->fetchColumn()]);
