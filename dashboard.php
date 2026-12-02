<?php require 'bootstrap.php';require_login();header('Location: '.role_home($_SESSION['user']['role']));exit;
