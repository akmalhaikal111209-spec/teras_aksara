<?php
require 'layout.php';require_login();
if($_SESSION['user']['role']!=='anggota'){header('Location: dashboard_admin.php');exit;}
$query=$pdo->prepare('SELECT l.*,DATEDIFF(l.due_date,l.loan_date) AS loan_days,b.title FROM loans l JOIN books b ON b.id=l.book_id WHERE l.user_id=? ORDER BY l.loan_date DESC,l.id DESC LIMIT 100');
$query->execute([$_SESSION['user']['id']]);$loans=$query->fetchAll();
header_ui('Peminjamanku');
?>
<section class="panel"><div class="section-heading"><div><p class="eyebrow">RIWAYAT BACAAN</p><h2>Jadwal dan status pengembalian</h2><p>Denda keterlambatan dihitung Rp <?=number_format(FINE_PER_LATE_DAY,0,',','.')?> per hari dan mulai dihitung setelah tanggal tenggat.</p></div></div>
<div class="tablewrap"><table><thead><tr><th>Buku</th><th>Tanggal pinjam</th><th>Tenggat kembali</th><th>Lama pinjam</th><th>Status</th><th>Denda</th></tr></thead><tbody>
<?php foreach($loans as $loan):$daysLeft=loan_days_until_due($loan['due_date']);$late=!$loan['returned_at']&&$daysLeft<0;$fine=$loan['returned_at']?(int)$loan['fine']:loan_fine_amount($loan['due_date']);?>
<tr><td><?=e($loan['title'])?></td><td><?=e($loan['loan_date'])?></td><td><?=e($loan['due_date'])?></td><td><?=e($loan['loan_days'])?> hari</td><td><span class="status <?=$loan['returned_at']?'returned':($late?'overdue':($daysLeft<=LOAN_REMINDER_DAYS?'due-soon':'active'))?>"><?=$loan['returned_at']?'Dikembalikan':($late?'Terlambat':($daysLeft===0?'Jatuh tempo hari ini':($daysLeft<=LOAN_REMINDER_DAYS?'Segera jatuh tempo':'Dipinjam')))?></span></td><td>Rp <?=number_format($fine,0,',','.')?><?=$late?' berjalan':''?></td></tr>
<?php endforeach;?><?php if(!$loans):?><tr><td colspan="6" class="empty-state">Belum ada riwayat peminjaman.</td></tr><?php endif;?>
</tbody></table></div></section>
<?php footer_ui();?>
