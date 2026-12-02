<?php
require '../bootstrap.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); }
check_csrf();
$action = $_POST['action'] ?? '';
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
if (!in_array($action, ['create','update','delete'], true)) { http_response_code(400); exit('Aksi buku tidak valid.'); }
if ($action === 'delete') {
    $delete = $pdo->prepare('DELETE FROM books WHERE id=? AND NOT EXISTS(SELECT 1 FROM loans WHERE book_id=?)');
    $delete->execute([$id,$id]);
    if (!$delete->rowCount()) { http_response_code(409); exit('Buku tidak ditemukan atau masih memiliki riwayat transaksi.'); }
    header('Location: ../books.php?success=deleted'); exit;
}
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
$stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
$isbn = trim($_POST['isbn'] ?? ''); $shelf = trim($_POST['shelf'] ?? ''); $externalUrl=trim($_POST['external_url']??'');
if ($title === '' || mb_strlen($title) > 180 || $author === '' || mb_strlen($author) > 120 || !$categoryId || $stock === false || $stock === null || $stock < 0) {
    http_response_code(422); exit('Judul, penulis, kategori, dan stok valid wajib diisi. Stok tidak boleh negatif.');
}
if($externalUrl!==''){$urlParts=parse_url($externalUrl);if(!filter_var($externalUrl,FILTER_VALIDATE_URL)||strtolower($urlParts['scheme']??'')!=='https'){http_response_code(422);exit('Tautan bacaan harus berupa URL HTTPS yang valid.');}}
$category = $pdo->prepare('SELECT id FROM categories WHERE id=?'); $category->execute([$categoryId]);
if (!$category->fetch()) { http_response_code(422); exit('Kategori buku tidak ditemukan.'); }
$coverPath = null;
if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file=$_FILES['cover'];
    if($file['error']!==UPLOAD_ERR_OK||$file['size']>3*1024*1024){http_response_code(422);exit('Sampul maksimal 3 MB.');}
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($extensions[$mime])){http_response_code(422);exit('Format sampul harus JPG, PNG, atau WebP.');}
    $directory=__DIR__.'/../assets/uploads/covers';
    if(!is_dir($directory)&&!mkdir($directory,0775,true)){http_response_code(500);exit('Folder sampul tidak dapat dibuat.');}
    $filename=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$filename)){http_response_code(500);exit('Sampul gagal diunggah.');}
    $coverPath='assets/uploads/covers/'.$filename;
}
$digitalPath = null;
if(isset($_FILES['digital_file'])&&$_FILES['digital_file']['error']!==UPLOAD_ERR_NO_FILE){
    $file=$_FILES['digital_file'];if($file['error']!==UPLOAD_ERR_OK||$file['size']>20*1024*1024){http_response_code(422);exit('File bacaan maksimal 20 MB.');}
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);if($mime!=='application/pdf'){http_response_code(422);exit('File bacaan harus berupa PDF.');}
    $directory=__DIR__.'/../storage/books';if(!is_dir($directory)&&!mkdir($directory,0775,true)){http_response_code(500);exit('Folder file bacaan tidak dapat dibuat.');}if(!is_file(__DIR__.'/../storage/.htaccess'))file_put_contents(__DIR__.'/../storage/.htaccess',"Options -Indexes\nRequire all denied\n");
    $filename=bin2hex(random_bytes(16)).'.pdf';if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$filename)){http_response_code(500);exit('File bacaan gagal diunggah.');}$digitalPath='storage/books/'.$filename;
}
if ($action === 'update') {
    if (!$id) { http_response_code(422); exit('ID buku tidak valid.'); }
    $exists = $pdo->prepare('SELECT id FROM books WHERE id=?'); $exists->execute([$id]);
    if (!$exists->fetch()) { http_response_code(404); exit('Buku tidak ditemukan.'); }
    $sets=['category_id=?','title=?','author=?','isbn=?','shelf=?','stock=?','external_url=?'];$values=[$categoryId,$title,$author,$isbn,$shelf,$stock,$externalUrl!==''?$externalUrl:null];
    if($coverPath){$sets[]='cover_path=?';$values[]=$coverPath;}if($digitalPath){$sets[]='digital_path=?';$values[]=$digitalPath;}$values[]=$id;
    $save=$pdo->prepare('UPDATE books SET '.implode(',',$sets).' WHERE id=?');$save->execute($values);
    header('Location: ../books.php?success=saved'); exit;
}
$insert = $pdo->prepare('INSERT INTO books(category_id,title,author,isbn,shelf,stock,cover_path,digital_path,external_url) VALUES(?,?,?,?,?,?,?,?,?)');
$insert->execute([$categoryId,$title,$author,$isbn,$shelf,$stock,$coverPath,$digitalPath,$externalUrl!==''?$externalUrl:null]);
header('Location: ../books.php?success=created');
