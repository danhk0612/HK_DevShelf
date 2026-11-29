<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use DevShelf\{Config,Db};
$c=new Config();$db=new Db($c);$command=$argv[1]??'';
try {
if($command==='migrate') {
    $db->query('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) PRIMARY KEY, applied_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
    if((int)$db->one("SELECT GET_LOCK('devshelf_migrate',30) acquired")['acquired']!==1) throw new RuntimeException('Migration locked');
    try {foreach(glob(dirname(__DIR__).'/migrations/*.sql') as $file) {$v=basename($file);if($db->one('SELECT version FROM schema_migrations WHERE version=?',[$v]))continue;$db->pdo->exec(file_get_contents($file));$db->query('INSERT INTO schema_migrations(version) VALUES(?)',[$v]);echo "Applied $v\n";}}finally{$db->query("SELECT RELEASE_LOCK('devshelf_migrate')");}
} elseif($command==='admin') {
    $username=DevShelf\Input::text($argv[2]??'admin',100,true);
    fwrite(STDERR,"Password via stdin (12+ characters, max 72 UTF-8 bytes; use a hidden shell prompt): ");$password=rtrim(fgets(STDIN)?:'',"\r\n");DevShelf\Input::text($password,72,true);if(mb_strlen($password)<12||strlen($password)>72||str_contains($password,"\0"))throw new RuntimeException('Password must be at least 12 characters, at most 72 UTF-8 bytes, without NUL');
    $db->transaction(function() use($db,$username,$password) {
        $db->query('INSERT INTO users(username,password_hash) VALUES(?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)',[$username,password_hash($password,PASSWORD_DEFAULT)]);
        $db->query('DELETE FROM users WHERE username<>?',[$username]);
    });
    // Single administrator: remove old account and expire all browser sessions on reset.
    foreach(glob($c->storage('sessions').'/sess_*') as $f)@unlink($f);echo "Administrator saved; browser sessions invalidated.\n";
} else {echo "Usage: php backend/bin/console.php migrate | admin [username]\n";exit(1);}
} catch(Throwable $e) {fwrite(STDERR,"Command failed: ".$e->getMessage()."\n");exit(1);}
