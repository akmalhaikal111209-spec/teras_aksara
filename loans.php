<?php
require 'layout.php'; require_admin();
$members = $pdo->query("SELECT id,name,username FROM users WHERE role='anggota' ORDER BY name")->fetchAll();
$books = $pdo->query('SELECT id,title,stock FROM books ORDER BY title')->fetchAll();
$rows = $pdo->query('SELECT l.*,DATEDIFF(l.due_date,l.loan_date) AS loan_days,u.name,b.title FROM loans l JOIN users u ON u.id=l.user_id JOIN books b ON b.id=l.book_id ORDER BY (l.returned_at IS NULL) DESC,l.due_date ASC LIMIT 150')->fetchAll();
$active = (int)$pdo->query('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL')->fetchColumn();
$overdue = (int)$pdo->query('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL AND due_date<CURDATE()')->fetchColumn();
$dueSoon = (int)$pdo->query('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL '.LOAN_REMINDER_DAYS.' DAY)')->fetchColumn();
header_ui('Transaksi sirkulasi');
?>
<section class="cards stats-cards">
  <article class="card"><small>Peminjaman aktif</small><strong><?=e($active)?></strong></article>
  <article class="card"><small>Terlambat dikembalikan</small><strong><?=e($overdue)?></strong></article>
  <article class="card"><small>Jatuh tempo ≤ <?=LOAN_REMINDER_DAYS?> hari</small><strong><?=e($dueSoon)?></strong></article>
  <article class="card"><small>Total transaksi</small><strong><?=e(count($rows))?></strong></article>
</section>
<?php if(($_GET['success']??'')==='borrowed'):?><div class="notice success" role="status">Peminjaman berhasil dicatat dan stok buku sudah diperbarui.</div><?php elseif(($_GET['success']??'')==='returned'):?><div class="notice success" role="status">Pengembalian berhasil dicatat. Stok buku dan denda sudah diperbarui.</div><?php endif;?>
<section class="panel"><div class="section-heading"><div><p class="eyebrow">Sirkulasi buku</p><h2>Catat peminjaman</h2><p>Pilih anggota yang terdaftar atau isi nama peminjam baru.</p></div></div>
<form method="post" action="actions/loan.php" class="formgrid" data-validate>
  <input type="hidden" name="csrf" value="<?=csrf()?>">
  <label>Anggota terdaftar<select name="user_id"><option value="0">— Pilih atau isi nama baru —</option><?php foreach($members as $member):?><option value="<?=$member['id']?>"><?=e($member['name'])?> · @<?=e($member['username'])?></option><?php endforeach;?></select></label>
  <label>Nama peminjam baru<input name="borrower_name" maxlength="100" placeholder="Isi jika belum terdaftar"></label>
  <label>Buku<select name="book_id" required><option value="">Pilih buku</option><?php foreach($books as $book):?><option value="<?=$book['id']?>" <?=$book['stock']<1?'disabled':''?>><?=e($book['title'])?> · stok <?=$book['stock']?></option><?php endforeach;?></select></label>
  <label>Tanggal jatuh tempo<input type="date" name="due_date" min="<?=date('Y-m-d')?>" required value="<?=date('Y-m-d',strtotime('+7 days'))?>"><small>Tanggal pinjam tercatat otomatis saat transaksi disimpan.</small></label>
  <button type="submit">Catat peminjaman</button>
</form></section>
<section class="panel"><div class="section-heading"><div><p class="eyebrow">Riwayat sirkulasi</p><h2>Transaksi terbaru</h2><p>Denda berjalan: Rp <?=number_format(FINE_PER_LATE_DAY,0,',','.')?> per hari keterlambatan.</p></div><input type="search" id="loan-search" placeholder="Cari nama atau judul buku" aria-label="Cari transaksi"></div><div class="tablewrap"><table id="loan-table"><thead><tr><th>Peminjam</th><th>Buku</th><th>Tanggal pinjam</th><th>Tenggat</th><th>Lama pinjam</th><th>Status</th><th>Denda</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $row):$daysLeft=loan_days_until_due($row['due_date']);$late=!$row['returned_at']&&$daysLeft<0;$fine=$row['returned_at']?(int)$row['fine']:loan_fine_amount($row['due_date']);?><tr><td><?=e($row['name'])?></td><td><?=e($row['title'])?></td><td><?=e($row['loan_date'])?></td><td><?=e($row['due_date'])?></td><td><?=e($row['loan_days'])?> hari</td><td><span class="status <?=($row['returned_at']?'returned':($late?'overdue':($daysLeft<=LOAN_REMINDER_DAYS?'due-soon':'active')))?>"><?=$row['returned_at']?'Dikembalikan':($late?'Terlambat':($daysLeft===0?'Jatuh tempo hari ini':($daysLeft<=LOAN_REMINDER_DAYS?'Segera jatuh tempo':'Dipinjam')))?></span></td><td>Rp <?=number_format($fine,0,',','.')?><?=$late?' berjalan':''?></td><td><?php if(!$row['returned_at']):?><form method="post" action="actions/return.php" onsubmit="return confirm('Konfirmasi pengembalian buku ini?')"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$row['id']?>"><button class="secondary">Proses kembali</button></form><?php else:?><span class="muted">Selesai</span><?php endif;?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="8" class="empty-state">Belum ada transaksi. Catat peminjaman pertama dari formulir di atas.</td></tr><?php endif;?></tbody></table></div></section>
<script>document.querySelector('#loan-search')?.addEventListener('input',e=>{const q=e.target.value.toLocaleLowerCase('id');document.querySelectorAll('#loan-table tbody tr').forEach(row=>row.hidden=!row.innerText.toLocaleLowerCase('id').includes(q))});</script>
<?php footer_ui();?>
