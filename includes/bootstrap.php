<?php
declare(strict_types=1);
session_start();
const ROOT = __DIR__ . '/..';
const DB_FILE = ROOT . '/storage/app.sqlite';
if (!is_dir(ROOT.'/storage/uploads')) mkdir(ROOT.'/storage/uploads',0750,true);
$db = new PDO('sqlite:'.DB_FILE);
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ("admin","subcontractor")), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
$db->exec('CREATE TABLE IF NOT EXISTS requests (id INTEGER PRIMARY KEY AUTOINCREMENT, subcontractor_id INTEGER NOT NULL REFERENCES users(id), location TEXT NOT NULL, title TEXT NOT NULL, report TEXT NOT NULL, type TEXT NOT NULL CHECK(type IN ("client","inspection")), status TEXT NOT NULL DEFAULT "pending" CHECK(status IN ("pending","done")), completion_note TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, completed_at TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS photos (id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL REFERENCES requests(id) ON DELETE CASCADE, stored_name TEXT NOT NULL, original_name TEXT NOT NULL, mime TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
function user(): ?array { return $_SESSION['user'] ?? null; }
function must_login(): void { if (!user()) { header('Location: index.php'); exit; } }
function must_admin(): void { must_login(); if(user()['role']!=='admin'){http_response_code(403);exit('Acesso negado');} }
function h(?string $v): string {return htmlspecialchars($v??'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf(): string {if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf(): void {if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(419);exit('Sessão inválida. Atualize a página.');}}
function redirect(string $url): never {header('Location: '.$url);exit;}
function flash(string $message): void {$_SESSION['flash']=$message;}
function can_access(array $r): bool {return user()['role']==='admin'||(int)$r['subcontractor_id']===(int)user()['id'];}
function get_request(PDO $db,int $id): array { $s=$db->prepare('SELECT r.*,u.name AS subcontractor FROM requests r JOIN users u ON u.id=r.subcontractor_id WHERE r.id=?');$s->execute([$id]);$r=$s->fetch(PDO::FETCH_ASSOC);if(!$r||!can_access($r)){http_response_code(404);exit('Solicitação não encontrada');}return $r; }
function save_photos(PDO $db,int $id): void {
 if(empty($_FILES['photos']['name'][0]))return;
 $names=$_FILES['photos']['name'];if(count($names)>8)throw new RuntimeException('Máximo de 8 fotos por envio.');
 $finfo=new finfo(FILEINFO_MIME_TYPE);$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 foreach($names as $i=>$name){
  $err=$_FILES['photos']['error'][$i];if($err!==UPLOAD_ERR_OK)throw new RuntimeException('Falha ao enviar foto.');
  $tmp=$_FILES['photos']['tmp_name'][$i];if($_FILES['photos']['size'][$i]>8*1024*1024)throw new RuntimeException('Cada foto deve ter até 8 MB.');
  $mime=$finfo->file($tmp);if(!isset($types[$mime])||!getimagesize($tmp))throw new RuntimeException('Use fotos JPG, PNG ou WebP.');
  $stored=bin2hex(random_bytes(16)).'.'.$types[$mime];
  if(!move_uploaded_file($tmp,ROOT.'/storage/uploads/'.$stored))throw new RuntimeException('Não foi possível armazenar a foto.');
  $s=$db->prepare('INSERT INTO photos(request_id,stored_name,original_name,mime) VALUES(?,?,?,?)');$s->execute([$id,$stored,substr(basename($name),0,180),$mime]);
 }
}
function cleanup(PDO $db): int {
 $s=$db->query("SELECT p.id,p.stored_name FROM photos p JOIN requests r ON r.id=p.request_id WHERE r.status='done' AND r.completed_at <= datetime('now','-3 days')");$rows=$s->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as $row){$d=$db->prepare('DELETE FROM photos WHERE id=?');$d->execute([$row['id']]);@unlink(ROOT.'/storage/uploads/'.$row['stored_name']);}
 return count($rows);
}
