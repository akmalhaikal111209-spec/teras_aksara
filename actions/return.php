<?php
require '../bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
check_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(422); exit('Transaksi tidak valid.'); }
$pdo->beginTransaction();
try {
    $find = $pdo->prepare('SELECT * FROM loans WHERE id=? AND returned_at IS NULL FOR UPDATE');
    $find->execute([$id]); $loan = $find->fetch();
    if (!$loan) throw new RuntimeException('Transaksi tidak ditemukan atau sudah dikembalikan.');
    $fine = loan_fine_amount($loan['due_date']);
    $save = $pdo->prepare('UPDATE loans SET returned_at=CURDATE(),fine=? WHERE id=? AND returned_at IS NULL');
    $save->execute([$fine, $id]);
    if (!$save->rowCount()) throw new RuntimeException('Status pengembalian gagal diperbarui.');
    $pdo->prepare('UPDATE books SET stock=stock+1 WHERE id=?')->execute([$loan['book_id']]);
    $pdo->commit(); header('Location: ../loans.php?success=returned'); exit;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422); exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
