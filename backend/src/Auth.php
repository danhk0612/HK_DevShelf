<?php
declare(strict_types=1);
namespace DevShelf;
final class Auth {
    public bool $ai=false;
    public ?int $tokenId=null;
    public function __construct(private Db $db,private Config $config) {}
    public function origin(): void {
        if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN']!==$this->config->origin()) throw new ApiError(403,'origin_denied');
        if (isset($_SERVER['HTTP_HOST']) && strtolower($_SERVER['HTTP_HOST'])!==strtolower(parse_url($this->config->get('url'),PHP_URL_HOST).(parse_url($this->config->get('url'),PHP_URL_PORT)?':'.parse_url($this->config->get('url'),PHP_URL_PORT):''))) throw new ApiError(403,'host_denied');
    }
    public function session(): void {
        if (session_status()===PHP_SESSION_ACTIVE) return;
        session_name('devshelf_session');
        session_save_path($this->config->storage('sessions'));
        ini_set('session.use_strict_mode','1');
        ini_set('session.gc_maxlifetime','43200');
        ini_set('session.gc_probability','1');
        ini_set('session.gc_divisor','100');
        session_set_cookie_params(['lifetime'=>0,'path'=>$this->config->base().'/', 'secure'=>str_starts_with($this->config->get('url'),'https://'),'httponly'=>true,'samesite'=>'Strict']);
        if (!session_start()) throw new ApiError(500,'storage_failed');
        if (isset($_SESSION['at']) && time()-$_SESSION['at']>=43200) $_SESSION=[];
        if (!empty($_SESSION['user'])) {
            $user=$this->db->one('SELECT password_hash FROM users WHERE id=?',[$_SESSION['user']]);
            if (!$user || !hash_equals(hash('sha256',$user['password_hash']),$_SESSION['auth_hash']??'')) $_SESSION=[];
        }
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    public function csrf(): void { $this->session(); if (!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??'')) throw new ApiError(403,'csrf_failed'); }
    public function require(bool $write=false,bool $tokenOnly=false): void {
        $this->origin();
        $header=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
        if ($header!=='') {
            if (!preg_match('/^Bearer (ds_[A-Za-z0-9_-]{43})$/D',$header,$m)) throw new ApiError(401,'unauthorized');
            $row=$this->db->one('SELECT id FROM api_tokens WHERE token_hash=?',[hash('sha256',$m[1])]);
            if (!$row) throw new ApiError(401,'unauthorized');
            $this->ai=true; $this->tokenId=(int)$row['id'];
            if ($write) throw new ApiError(403,'read_only');
            $this->db->query('UPDATE api_tokens SET last_used_at=NOW() WHERE id=? AND (last_used_at IS NULL OR last_used_at < NOW() - INTERVAL 5 MINUTE)',[$row['id']]);
            return;
        }
        if ($tokenOnly) throw new ApiError(401,'unauthorized');
        $this->session(); if (empty($_SESSION['user'])) throw new ApiError(401,'unauthorized');
        if ($write) $this->csrf();
    }
    public function login(array $data): array {
        $this->origin(); $this->csrf();
        $name=Input::text($data['username']??'',100,true); Input::text($data['password']??'',1024,true); $password=$data['password'];
        if (strlen($password)>72 || str_contains($password,"\0")) throw new ApiError(422,'invalid_input');
        $this->db->query('DELETE FROM login_attempts WHERE expires_at < NOW() LIMIT 100');
        // One global bucket plus one source bucket; never trust forwarded IP headers.
        $buckets=[hash('sha256','global'),hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown')];
        foreach ($buckets as $i=>$bucket) {
            $this->db->query('INSERT INTO login_attempts(bucket,attempts,expires_at) VALUES(?,1,DATE_ADD(NOW(), INTERVAL 15 MINUTE)) ON DUPLICATE KEY UPDATE attempts=IF(expires_at<NOW(),1,attempts+1),expires_at=IF(expires_at<NOW(),DATE_ADD(NOW(),INTERVAL 15 MINUTE),expires_at)',[$bucket]);
            $row=$this->db->one('SELECT attempts FROM login_attempts WHERE bucket=?',[$bucket]);
            if ($row['attempts']>($i===0?100:10)) throw new ApiError(429,'rate_limited');
        }
        $user=$this->db->one('SELECT * FROM users WHERE username=?',[$name]);
        $valid=password_verify($password,$user['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        if (!$user || !$valid) throw new ApiError(401,'invalid_credentials');
        $this->db->query('DELETE FROM login_attempts WHERE bucket=?',[$buckets[1]]);
        session_regenerate_id(true); $_SESSION=['user'=>(int)$user['id'],'auth_hash'=>hash('sha256',$user['password_hash']),'at'=>time(),'csrf'=>bin2hex(random_bytes(32))];
        return ['authenticated'=>true,'csrf'=>$_SESSION['csrf']];
    }
    public function tokens(): array { return $this->db->all('SELECT id,name,created_at,last_used_at FROM api_tokens ORDER BY id DESC'); }
    public function createToken(array $data): array {
        $name=Input::text($data['name']??'',100,true); $token='ds_'.rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        return $this->db->transaction(function() use($name,$token) {
            // Different administrator sessions must share the same limit lock.
            if (!$this->db->one('SELECT id FROM users ORDER BY id LIMIT 1 FOR UPDATE')) throw new ApiError(401,'unauthorized');
            if (count($this->tokens())>=30) throw new ApiError(422,'token_limit');
            $this->db->query('INSERT INTO api_tokens(name,token_hash) VALUES(?,?)',[$name,hash('sha256',$token)]);
            return ['id'=>(int)$this->db->pdo->lastInsertId(),'token'=>$token];
        });
    }
}
