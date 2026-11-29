<?php
declare(strict_types=1);
namespace DevShelf;
use PDO;
final class Db {
    public PDO $pdo;
    public function __construct(Config $c) { $this->pdo = new PDO($c->get('db_dsn'),$c->get('db_user'),$c->get('db_password'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); $this->pdo->exec("SET time_zone = '+00:00'"); }
    public function query(string $sql, array $args=[]): \PDOStatement { $s=$this->pdo->prepare($sql); $s->execute($args); return $s; }
    public function all(string $sql,array $args=[]): array { return $this->query($sql,$args)->fetchAll(); }
    public function one(string $sql,array $args=[]): ?array { return $this->query($sql,$args)->fetch() ?: null; }
    public function transaction(callable $fn): mixed { $this->pdo->beginTransaction(); try {$v=$fn(); $this->pdo->commit(); return $v;} catch (\Throwable $e) {if($this->pdo->inTransaction())$this->pdo->rollBack(); throw $e;} }
}
