<?php
session_start();
require __DIR__.'/config/database.php';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
const FINE_PER_LATE_DAY = 1000;
const LOAN_REMINDER_DAYS = 3;
function loan_days_until_due(string $dueDate, ?string $asOf=null): int {
    $today=DateTimeImmutable::createFromFormat('!Y-m-d',$asOf??date('Y-m-d'));
    $due=DateTimeImmutable::createFromFormat('!Y-m-d',$dueDate);
    if(!$today||!$due)return 0;
    return (int)$today->diff($due)->format('%r%a');
}
function loan_late_days(string $dueDate, ?string $asOf=null): int {
    return max(0,-loan_days_until_due($dueDate,$asOf));
}
function loan_fine_amount(string $dueDate, ?string $asOf=null): int {
    return loan_late_days($dueDate,$asOf)*FINE_PER_LATE_DAY;
}
function ensure_app_schema(PDO $pdo): void {
    static $done=false; if($done)return; $done=true;
    if(!$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn()){
        $pdo->exec("CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,username VARCHAR(50) UNIQUE NOT NULL,email VARCHAR(190) NULL UNIQUE,password VARCHAR(255) NOT NULL,role ENUM('admin','anggota') NOT NULL DEFAULT 'anggota',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE categories (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(80) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE books (id INT AUTO_INCREMENT PRIMARY KEY,category_id INT NOT NULL,title VARCHAR(180) NOT NULL,author VARCHAR(120) NOT NULL,isbn VARCHAR(30),shelf VARCHAR(30),stock INT NOT NULL DEFAULT 0,cover_path VARCHAR(255) NULL,digital_path VARCHAR(255) NULL,external_url VARCHAR(500) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(category_id) REFERENCES categories(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE loans (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,book_id INT NOT NULL,loan_date DATE NOT NULL,due_date DATE NOT NULL,returned_at DATE NULL,fine INT NOT NULL DEFAULT 0,FOREIGN KEY(user_id) REFERENCES users(id),FOREIGN KEY(book_id) REFERENCES books(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $columns=$pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('email',$columns,true))$pdo->exec('ALTER TABLE users ADD email VARCHAR(190) NULL');
    $bookColumns=$pdo->query('SHOW COLUMNS FROM books')->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('cover_path',$bookColumns,true))$pdo->exec('ALTER TABLE books ADD cover_path VARCHAR(255) NULL');
    if(!in_array('digital_path',$bookColumns,true))$pdo->exec('ALTER TABLE books ADD digital_path VARCHAR(255) NULL');
    if(!in_array('external_url',$bookColumns,true))$pdo->exec('ALTER TABLE books ADD external_url VARCHAR(500) NULL');
    $indexes=$pdo->query('SHOW INDEX FROM users')->fetchAll();$hasUniqueEmail=false;
    foreach($indexes as $index){if(($index['Column_name']??'')==='email'&&(int)$index['Non_unique']===0)$hasUniqueEmail=true;}
    if(!$hasUniqueEmail){try{$pdo->exec('CREATE UNIQUE INDEX users_email_unique ON users(email)');}catch(PDOException $e){/* Legacy duplicate emails need admin cleanup. */}}
    $pdo->exec("CREATE TABLE IF NOT EXISTS favorites (user_id INT NOT NULL, book_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,book_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(book_id) REFERENCES books(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(token_hash), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("INSERT IGNORE INTO categories(name) VALUES ('Novel'),('Romansa'),('Fiksi Indonesia'),('Sastra'),('Pengembangan Diri'),('Teknologi'),('Esai')");
    $seed=[
      ['3726 MDPL','Nurwina Sari','Novel'],['Bandung After Rain','Wulan Nur Amalia','Romansa'],['Hujan','Tere Liye','Novel'],['Malioboro at Midnight','Skysphire','Romansa'],['Parable of the Sower','Octavia E. Butler','Novel'],['Seporsi Mie Ayam Sebelum Mati','Brian Khrisna','Novel'],['Laskar Pelangi','Andrea Hirata','Fiksi Indonesia'],['Dilan: Dia adalah Dilanku Tahun 1990','Pidi Baiq','Romansa'],['Laut Bercerita','Leila S. Chudori','Fiksi Indonesia'],['Ronggeng Dukuh Paruk','Ahmad Tohari','Sastra'],['0 MDPL','Nurwina Sari','Novel'],['Luka Cita','Valerie Patkar','Romansa'],['Bumi','Tere Liye','Novel'],['Pulang','Tere Liye','Fiksi Indonesia'],['Negeri 5 Menara','Ahmad Fuadi','Fiksi Indonesia'],['Filosofi Teras','Henry Manampiring','Pengembangan Diri'],['Atomic Habits','James Clear','Pengembangan Diri'],['The Psychology of Money','Morgan Housel','Pengembangan Diri']
    ];
    $findCat=$pdo->prepare('SELECT id FROM categories WHERE name=?');$hasBook=$pdo->prepare('SELECT id FROM books WHERE title=? AND author=?');$addBook=$pdo->prepare('INSERT INTO books(category_id,title,author,shelf,stock) VALUES(?,?,?,?,?)');
    $seeded=$pdo->prepare("SELECT 1 FROM app_settings WHERE setting_key='seed_books_v1'");$seeded->execute();
    if(!$seeded->fetchColumn()){
      foreach($seed as [$title,$author,$category]){$hasBook->execute([$title,$author]);if($hasBook->fetchColumn())continue;$findCat->execute([$category]);$catId=$findCat->fetchColumn();if($catId)$addBook->execute([$catId,$title,$author,'Koleksi',2]);}
      $pdo->exec("INSERT INTO app_settings(setting_key,setting_value) VALUES('seed_books_v1','done')");
    }
    $coverSeeded=$pdo->prepare("SELECT 1 FROM app_settings WHERE setting_key='seed_book_covers_v1'");$coverSeeded->execute();
    if(!$coverSeeded->fetchColumn()){
      $covers=[
        ['3726 MDPL','assets/uploads/covers/3726-mdpl.jpg'],
        ['Bandung After Rain','assets/uploads/covers/bandung-after-rain.jpg'],
        ['Hujan','assets/uploads/covers/hujan.jpg'],
        ['Malioboro at Midnight','assets/uploads/covers/malioboro-at-midnight.jpg'],
        ['Seporsi Mie Ayam Sebelum Mati','assets/uploads/covers/seporsi-mie-ayam-sebelum-mati.jpg'],
        ['Laskar Pelangi','assets/uploads/covers/laskar-pelangi.jpg'],
        ['Dilan: Dia adalah Dilanku Tahun 1990','assets/uploads/covers/dilan-1990.jpg'],
        ['Laut Bercerita','assets/uploads/covers/laut-bercerita.jpg'],
        ['Ronggeng Dukuh Paruk','assets/uploads/covers/ronggeng-dukuh-paruk.jpg'],
        ['Bumi','assets/uploads/covers/bumi.jpg'],
        ['Atomic Habits','assets/uploads/covers/atomic-habits.jpg'],
      ];
      $setCover=$pdo->prepare("UPDATE books SET cover_path=? WHERE title=? AND (cover_path IS NULL OR cover_path='')");
      foreach($covers as [$title,$path]){if(is_file(__DIR__.'/'.$path))$setCover->execute([$path,$title]);}
      $pdo->exec("INSERT INTO app_settings(setting_key,setting_value) VALUES('seed_book_covers_v1','done')");
    }
    $onlineBookSeeded=$pdo->prepare("SELECT 1 FROM app_settings WHERE setting_key='seed_online_book_v1'");$onlineBookSeeded->execute();
    if(!$onlineBookSeeded->fetchColumn()){
      $title='If a birds falls in love with a fish, where will they live?';
      $source='https://seizei.substack.com/p/if-a-birds-falls-in-love-with-a-fish';
      $findOnlineCategory=$pdo->prepare("SELECT id FROM categories WHERE name='Esai'");$findOnlineCategory->execute();$categoryId=$findOnlineCategory->fetchColumn();
      $findOnlineBook=$pdo->prepare('SELECT id FROM books WHERE title=? LIMIT 1');$findOnlineBook->execute([$title]);$bookId=$findOnlineBook->fetchColumn();
      if($bookId){$pdo->prepare('UPDATE books SET external_url=COALESCE(NULLIF(external_url,\'\'),?),category_id=?,shelf=\'Online\',stock=0 WHERE id=?')->execute([$source,$categoryId,$bookId]);}
      elseif($categoryId){$pdo->prepare('INSERT INTO books(category_id,title,author,shelf,stock,external_url) VALUES(?,?,?,\'Online\',0,?)')->execute([$categoryId,$title,'Seizei',$source]);}
      $pdo->exec("INSERT INTO app_settings(setting_key,setting_value) VALUES('seed_online_book_v1','done')");
    }
}
ensure_app_schema($pdo);
function require_login(){if(empty($_SESSION['user'])){header('Location: index.php');exit;}}
function role_home($role){return $role==='admin'?'dashboard_admin.php':'dashboard_siswa.php';}
function require_admin(){require_login();if($_SESSION['user']['role']!=='admin'){http_response_code(403);exit('Akses ditolak');}}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function check_csrf(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(400);exit('Token tidak valid');}}
