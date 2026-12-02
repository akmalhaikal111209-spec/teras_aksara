const search=document.querySelector('#search');
const category=document.querySelector('#category');
const results=document.querySelector('#results');
const catalogStatus=document.querySelector('#catalog-status');
let searchTimer;
const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

function renderEmptyCatalog(){
  if(results.dataset.favorites==='1'){
    results.innerHTML='<div class="empty-catalog"><span>♡</span><h2>Belum ada buku favorit</h2><p>Simpan buku yang ingin kamu baca dari katalog.</p><a class="button" href="catalog.php">Jelajahi buku</a></div>';
  }else{
    results.innerHTML='<div class="empty-catalog"><span>📚</span><h2>Belum ketemu bukunya</h2><p>Coba kata kunci lain atau ubah kategori.</p></div>';
  }
}

async function setFavorite(bookId,button){
  const wasSaved=button.dataset.saved==='1';
  const action=wasSaved?'remove':'save';
  button.disabled=true;
  button.textContent=wasSaved?'Menghapus…':'Menyimpan…';
  try{
    const body=new URLSearchParams({book_id:bookId,action,csrf:document.querySelector('#csrf-token')?.value||''});
    const response=await fetch('api/favorite.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body});
    const data=await response.json().catch(()=>({}));
    if(!response.ok)throw new Error(data.error||'Favorit belum berhasil diperbarui.');
    button.dataset.saved=data.saved?'1':'0';
    button.setAttribute('aria-pressed',data.saved?'true':'false');
    button.setAttribute('aria-label',data.saved?'Hapus dari favorit':'Simpan ke favorit');
    button.classList.toggle('is-favorite',data.saved);
    if(data.saved){
      button.textContent='♥ Tersimpan';
      if(catalogStatus)catalogStatus.textContent=results.dataset.favorites==='1'?`${data.count} buku tersimpan`:'Buku berhasil disimpan ke favorit.';
    }else if(results.dataset.favorites==='1'){
      button.closest('.book-card')?.remove();
      const remaining=results.querySelectorAll('.book-card').length;
      if(catalogStatus)catalogStatus.textContent=`${data.count} buku tersimpan`;
      if(!remaining)renderEmptyCatalog();
    }else{
      button.textContent='♡ Simpan favorit';
      if(catalogStatus)catalogStatus.textContent='Buku dihapus dari favorit.';
    }
  }catch(error){
    button.dataset.saved=wasSaved?'1':'0';
    button.setAttribute('aria-pressed',wasSaved?'true':'false');
    button.classList.toggle('is-favorite',wasSaved);
    button.textContent=wasSaved?'♥ Tersimpan':'♡ Simpan favorit';
    if(catalogStatus)catalogStatus.textContent=error.message;
  }finally{if(button.isConnected)button.disabled=false;}
}

async function loadCatalog(){
  if(!results)return;
  if(catalogStatus)catalogStatus.textContent='Mencari koleksi…';
  try{
    const params=new URLSearchParams({q:search?.value||'',category:category?.value||'',favorites:results.dataset.favorites==='1'?'1':''});
    const response=await fetch(`api/catalog.php?${params}`);if(!response.ok)throw new Error('Katalog belum dapat dimuat.');
    const books=await response.json();
    if(catalogStatus)catalogStatus.textContent=results.dataset.favorites==='1'?`${books.length} buku tersimpan`:`${books.length} buku ditemukan`;
    if(books.length){results.innerHTML=books.map(book=>{
      const fallback=`<div class="cover-fallback cover-tone-${Number(book.id)%6}"><span>TERAS AKSARA</span><strong>${escapeHtml(book.title)}</strong><small>${escapeHtml(book.author)}</small></div>`;
      const cover=book.cover_path?`<img class="book-cover" src="${escapeHtml(book.cover_path)}" alt="Sampul ${escapeHtml(book.title)}" onerror="this.outerHTML=this.nextElementSibling.outerHTML">${fallback}`:fallback;
      const saved=Number(book.favorited)?'1':'0';
      const pdfActions=Number(book.has_file)?`<a class="read-link" href="book_file.php?id=${book.id}&view=1" target="_blank" rel="noopener">Baca</a><a class="read-link" href="book_file.php?id=${book.id}">Unduh</a>`:'';
      const onlineAction=book.external_url?`<a class="read-link" href="${escapeHtml(book.external_url)}" target="_blank" rel="noopener noreferrer">Baca online</a>`:'';
      const actions=results.dataset.role==='anggota'?`<div class="book-actions"><button type="button" class="favorite-button ${saved==='1'?'is-favorite':''}" data-favorite="${book.id}" data-saved="${saved}" aria-pressed="${saved==='1'?'true':'false'}">${saved==='1'?'✓ Tersimpan':'♡ Tambah ke Favorit'}</button>${pdfActions}${onlineAction}</div>`:'';
      const availability=book.external_url?'Bacaan online':(Number(book.stock)>0?`${escapeHtml(book.stock)} tersedia`:'Stok habis');
      return `<article class="book-card"><div class="book-cover-wrap">${cover}</div><div class="book-card-content"><span class="category-chip small-chip">${escapeHtml(book.category)}</span><h2>${escapeHtml(book.title)}</h2><p class="book-author">${escapeHtml(book.author)}</p><div class="book-meta"><span>Rak ${escapeHtml(book.shelf||'Belum diatur')}</span><span class="stock-pill ${book.external_url?'digital-pill':(Number(book.stock)>0?'in-stock':'out-stock')}">${availability}</span></div>${actions}</div></article>`;
    }).join('');}else renderEmptyCatalog();
    results.querySelectorAll('[data-favorite]').forEach(button=>{button.textContent=button.dataset.saved==='1'?'♥ Tersimpan':'♡ Simpan favorit';button.setAttribute('aria-label',button.dataset.saved==='1'?'Hapus dari favorit':'Simpan ke favorit');button.addEventListener('click',()=>setFavorite(button.dataset.favorite,button));});
  }catch(error){if(catalogStatus)catalogStatus.textContent=error.message;results.innerHTML='<div class="notice warning">Katalog belum dapat dimuat. Muat ulang halaman atau hubungi pustakawan.</div>';}
}

search?.addEventListener('input',()=>{clearTimeout(searchTimer);searchTimer=setTimeout(loadCatalog,180)});
category?.addEventListener('change',loadCatalog);loadCatalog();
document.querySelectorAll('[data-validate]').forEach(form=>form.addEventListener('submit',event=>{for(const input of form.querySelectorAll('[required]'))if(!input.value.trim()){event.preventDefault();input.focus();input.reportValidity();break;}}));
