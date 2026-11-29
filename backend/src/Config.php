<?php
declare(strict_types=1);
namespace DevShelf;
final class Config {
    private array $values;
    public function __construct() {
        $root = dirname(__DIR__, 2);
        $local = is_file($root . '/config/local.php') ? require $root . '/config/local.php' : [];
        $defaults = ['name'=>'DevShelf','url'=>'http://localhost:8080','db_dsn'=>'mysql:host=127.0.0.1;dbname=devshelf;charset=utf8mb4','db_user'=>'devshelf','db_password'=>'','storage'=>$root.'/storage'];
        foreach ($defaults as $key=>$value) $this->values[$key] = getenv('DEVSHELF_'.strtoupper($key)) !== false ? getenv('DEVSHELF_'.strtoupper($key)) : ($local[$key] ?? $value);
        $this->values['url'] = rtrim($this->values['url'], '/');
    }
    public function get(string $key): string { return (string)$this->values[$key]; }
    public function base(): string { return rtrim(parse_url($this->get('url'), PHP_URL_PATH) ?: '', '/'); }
    public function origin(): string { $p = parse_url($this->get('url')); return $p['scheme'].'://'.$p['host'].(isset($p['port'])?':'.$p['port']:''); }
    public function storage(string $sub = ''): string {
        $path = $this->get('storage').($sub ? '/'.$sub : '');
        if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) throw new \RuntimeException('Storage unavailable');
        return $path;
    }
}
