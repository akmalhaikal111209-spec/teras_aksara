<?php require 'layout.php';require_login();$cats=$pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();header_ui('Jelajahi buku');?>
<section class="catalog-intro"><p class="eyebrow">TEMUKAN BACAANMU</p><p>Cari berdasarkan judul, penulis, atau kategori. Simpan judul yang ingin kamu baca.</p></section>
<div class="catalog-toolbar"><label class="search-box"><span>⌕</span><input id="search" type="search" placeholder="Cari judul, penulis, kategori…" autocomplete="off"></label><label class="category-select"><span>Kategori</span><select id="category"><option value="">Semua kategori</option><?php foreach($cats as $cat):?><option value="<?=e($cat['id'])?>"><?=e($cat['name'])?></option><?php endforeach;?></select></label></div>
<input type="hidden" id="csrf-token" value="<?=e(csrf())?>"><p id="catalog-status" class="muted" aria-live="polite">Memuat koleksi…</p><div id="results" class="bookgrid catalog-grid" data-role="<?=e($_SESSION['user']['role'])?>"></div>
<?php footer_ui();?>
