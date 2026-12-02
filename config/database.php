<?php
$host='localhost'; $db='perpustakaan_sekolah'; $user='root'; $pass='';
$options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO("mysql:host=$host;charset=utf8mb4",$user,$pass,$options);
$server->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,$options);
