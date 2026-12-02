<?php
require 'bootstrap.php';require_login();
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);if(!$id){http_response_code(404);exit('File buku tidak ditemukan.');}
$q=$pdo->prepare('SELECT id,title,digital_path FROM books WHERE id=?');$q->execute([$id]);$book=$q->fetch();
if(!$book||!$book['digital_path']){http_response_code(404);exit('Buku ini belum memiliki file bacaan digital.');}
$root=realpath(__DIR__.'/storage/books');$file=realpath(__DIR__.'/'.$book['digital_path']);
if(!$root||!$file||strpos($file,$root.DIRECTORY_SEPARATOR)!==0||!is_file($file)){http_response_code(404);exit('File bacaan tidak tersedia.');}
$view=($_GET['view']??'')==='1';header('Content-Type: application/pdf');header('Content-Length: '.filesize($file));header('X-Content-Type-Options: nosniff');header('Content-Disposition: '.($view?'inline':'attachment').'; filename="'.rawurlencode($book['title']).'.pdf"');readfile($file);
