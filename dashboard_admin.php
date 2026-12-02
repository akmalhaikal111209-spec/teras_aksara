<?php
require 'layout.php'; require_admin();
$counts=[
  'Judul buku'=>(int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn(),
  'Total eksemplar'=>(int)$pdo->query('SELECT COALESCE(SUM(stock),0) FROM books')->fetchColumn(),
  'Peminjaman aktif'=>(int)$pdo->query('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL')->fetchColumn(),
];
$overdue=(int)$pdo->query('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL AND due_date<CURDATE()')->fetchColumn();
$recent=$pdo->query('SELECT l.id,l.loan_date,l.due_date,l.returned_at,u.name borrower,b.title FROM loans l JOIN users u ON u.id=l.user_id JOIN books b ON b.id=l.book_id ORDER BY l.id DESC LIMIT 6')->fetchAll();
header_ui('Dashboard Admin');
?>
<section class="panel dashboard-hero"><p class="eyebrow">RINGKASAN PERPUSTAKAAN</p><h2>Selamat datang, <?=e($_SESSION['user']['name'])?></h2><p>Pantau koleksi, peminjam, dan pengembalian dari satu tempat.</p><div class="quick-actions"><a class="button" href="books.php">＋ Tambah buku</a><a class="button secondary" href="loans.php">Catat peminjaman</a><a class="text-action" href="reports.php">Lihat laporan →</a></div></section>
<section class="cards stats-cards"><?php foreach($counts as $label=>$value):?><article class="card"><small><?=e($label)?></small><strong><?=number_format($value)?></strong></article><?php endforeach;?></section>
<?php if($overdue):?><div class="notice warning" role="status">Perhatian: ada <?=e($overdue)?> peminjaman yang melewati tanggal pengembalian.</div><?php endif;?>
<section class="panel"><div class="section-heading"><div><p class="eyebrow">AKTIVITAS TERBARU</p><h2>Transaksi sirkulasi</h2></div><a class="text-action" href="loans.php">Buka semua transaksi →</a></div><div class="tablewrap"><table><thead><tr><th>Peminjam</th><th>Judul buku</th><th>Tanggal pinjam</th><th>Tenggat</th><th>Status</th></tr></thead><tbody><?php foreach($recent as $item):$late=!$item['returned_at']&&$item['due_date']<date('Y-m-d');?><tr><td><?=e($item['borrower'])?></td><td><?=e($item['title'])?></td><td><?=e($item['loan_date'])?></td><td><?=e($item['due_date'])?></td><td><span class="status <?=$item['returned_at']?'returned':($late?'overdue':'active')?>"><?=$item['returned_at']?'Dikembalikan':($late?'Terlambat':'Dipinjam')?></span></td></tr><?php endforeach;?><?php if(!$recent):?><tr><td colspan="5" class="empty-state">Belum ada transaksi. Gunakan tombol “Catat peminjaman” untuk memulai.</td></tr><?php endif;?></tbody></table></div></section>
<?php footer_ui();?>
