<?php
require '../bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
check_csrf();

$userId = (int)($_POST['user_id'] ?? 0);
$borrowerName = trim($_POST['borrower_name'] ?? '');
$bookId = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);
$dueDate = trim($_POST['due_date'] ?? '');
$date = DateTime::createFromFormat('Y-m-d', $dueDate);
if (!$bookId || $bookId < 1 || !$date || $date->format('Y-m-d') !== $dueDate || $dueDate < date('Y-m-d')) {
    http_response_code(422); exit('Pilih buku dan tanggal pengembalian yang valid.');
}
if (!$userId && ($borrowerName === '' || mb_strlen($borrowerName) > 100)) {
    http_response_code(422); exit('Pilih anggota atau isi nama peminjam baru.');
}

$pdo->beginTransaction();
try {
    if (!$userId) {
        $username = 'pinjam_' . bin2hex(random_bytes(8));
        $temporaryPassword = password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT);
        $createUser = $pdo->prepare("INSERT INTO users(name,username,password,role) VALUES(?,?,?,'anggota')");
        $createUser->execute([$borrowerName, $username, $temporaryPassword]);
        $userId = (int)$pdo->lastInsertId();
    } else {
        $member = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='anggota'");
        $member->execute([$userId]);
        if (!$member->fetch()) throw new RuntimeException('Anggota tidak ditemukan.');
    }

    $decrement = $pdo->prepare('UPDATE books SET stock=stock-1 WHERE id=? AND stock>0');
    $decrement->execute([$bookId]);
    if (!$decrement->rowCount()) throw new RuntimeException('Stok buku habis atau buku tidak ditemukan.');

    $insert = $pdo->prepare('INSERT INTO loans(user_id,book_id,loan_date,due_date) VALUES(?,?,CURDATE(),?)');
    $insert->execute([$userId, $bookId, $dueDate]);
    $pdo->commit();
    header('Location: ../loans.php?success=borrowed'); exit;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
