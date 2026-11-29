<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use DevShelf\{Config,Db,Library,Images,Auth,ApiError};
$c=new Config();
if(!preg_match('/dbname=devshelf_test(?:;|$|_)/',$c->get('db_dsn')))exit("Refusing a non-test database\n");
$db=new Db($c);$lib=new Library($db,$c);

// Separate processes and database connections exercise real transaction contention.
if (($argv[1]??'')==='worker') {
    echo "ready\n";fflush(STDOUT);
    $p=json_decode(trim(fgets(STDIN)),true,32,JSON_THROW_ON_ERROR);
    try {
        switch($p['op']) {
            case 'resource': $lib->save($p['data'],$p['id']);break;
            case 'collection': $lib->saveCollection($p['data'],$p['id']);break;
            case 'image': (new Images($db,$c))->store($p['id'],base64_decode($p['bytes']));break;
            case 'remove': $lib->remove($p['id']);break;
            case 'token': (new Auth($db,$c))->createToken(['name'=>$p['name']]);break;
        }
        echo json_encode(['status'=>200]);
    } catch(ApiError $e) { echo json_encode(['status'=>$e->status,'code'=>$e->errorCode]); }
    exit;
}
$checks=0;$resources=[];$collections=[];$cookie=tempnam(sys_get_temp_dir(),'ds-audit-cookie-');$csrf='';$suffix=bin2hex(random_bytes(5));$tag='audit-'.$suffix;
function check(bool $ok,string $label):void{global $checks;if(!$ok)throw new RuntimeException('FAIL '.$label);$checks++;echo "PASS $label\n";}
function fails(callable $fn,int $status,string $label):void{try{$fn();}catch(ApiError $e){check($e->status===$status,$label);return;}throw new RuntimeException('FAIL '.$label);}
function request(string $path,string $method='GET',?array $data=null,?string $token=null):array{
    global $c,$cookie,$csrf;
    $headers=['Content-Type: application/json','X-CSRF-Token: '.$csrf];if($token)$headers[]='Authorization: Bearer '.$token;
    $ch=curl_init($c->get('url').'/api/v1'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_TIMEOUT=>20]);
    if($data!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($data));
    $raw=curl_exec($ch);if($raw===false)throw new RuntimeException(curl_error($ch));$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
    return [$code,json_decode($raw,true),$raw];
}
function login():void{global $csrf;$s=request('/session');$csrf=$s[1]['data']['csrf'];$s=request('/login','POST',['username'=>'admin','password'=>getenv('DEVSHELF_TEST_PASSWORD')]);if($s[0]!==200)throw new RuntimeException('Test login failed');$csrf=$s[1]['data']['csrf'];}
function race(array $operations):array{
    $workers=[];
    try {
        foreach($operations as $op) {
            $proc=proc_open([PHP_BINARY,'-d','extension_dir='.ini_get('extension_dir'),__FILE__,'worker'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
            if(!is_resource($proc))throw new RuntimeException('Cannot start worker');
            $workers[]=[$proc,$pipes,$op];
            stream_set_timeout($pipes[1],15);
            if(trim(fgets($pipes[1])?:'')!=='ready')throw new RuntimeException('Worker failed to start');
        }
        foreach($workers as [$proc,$pipes,$op]){fwrite($pipes[0],json_encode($op)."\n");fflush($pipes[0]);}
        $results=[];
        foreach($workers as [$proc,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);$result=json_decode($out,true);if(!$result)throw new RuntimeException('Worker failed: '.$err);$results[]=$result;}
        return $results;
    } finally {foreach($workers as [$proc,$pipes]){foreach($pipes as $pipe)fclose($pipe);proc_terminate($proc);proc_close($proc);}}
}
function sessionFile():string{global $c,$cookie;preg_match('/devshelf_session\s+([^\s]+)/',file_get_contents($cookie),$m);if(empty($m[1]))throw new RuntimeException('Missing session cookie');return $c->storage('sessions').'/sess_'.$m[1];}
function addResource(array $p=[]):array{global $lib,$resources,$tag;$r=$lib->save(array_merge(['title'=>$tag,'type'=>'reference','tags'=>[$tag]],$p));$resources[]=$r['id'];return $r;}
try {
    $s=request('/session');$csrf=$s[1]['data']['csrf'];
    check(request('/login','POST',['username'=>'missing-'.$suffix,'password'=>'password'])[0]===401,'nonexistent administrator never authenticates');
    check(request('/login','POST',['username'=>'admin','password'=>str_repeat('a',73)])[0]===422,'bcrypt byte limit enforced before verification');
    login();
    $r=addResource(['ai_allowed'=>true,'notes'=>'private-'.$suffix]);$id=$r['id'];
    check(request('/resources/'.$id,'PATCH',['title'=>'missing revision'])[0]===422,'resource update requires revision');
    $new=$lib->save(['revision'=>$r['revision'],'ai_allowed'=>false],$id);
    $stale=request('/resources/'.$id,'PUT',$r);
    check($stale[0]===409&&$stale[1]['error']['code']==='edit_conflict','stale editor cannot undo AI revocation');
    check(!$lib->get($id)['ai_allowed'],'AI setting remains revoked');
    $issued=(new Auth($db,$c))->createToken(['name'=>$tag]);$token=$issued['token'];
    $co=$lib->saveCollection(['name'=>$tag,'resource_ids'=>[$id]]);$collections[]=$co['id'];
    foreach(['/resources/'.$id,'/resources/'.$id.'/thumbnail'] as $path) check(request($path,'GET',null,$token)[0]===404,'revocation hides '.$path);
    foreach(['/resources?q='.$tag,'/tags','/collections/'.$co['id'],'/collections/'.$co['id'].'/export?include_notes=1&format=json'] as $path){$response=request($path,'GET',null,$token);check($response[0]===200&&!str_contains($response[2],'private-'.$suffix),'revocation filters '.$path);}
    $r=$lib->get($id);
    $results=race([
        ['op'=>'resource','id'=>$id,'data'=>['revision'=>$r['revision'],'title'=>'winner-a','tags'=>[$tag.'-a']]],
        ['op'=>'resource','id'=>$id,'data'=>['revision'=>$r['revision'],'title'=>'winner-b','tags'=>[$tag.'-b']]]
    ]);
    $codes=array_column($results,'status');sort($codes);check($codes===[200,409],'simultaneous resource edits have exactly one winner');
    $r=$lib->get($id);check($r['tags'][0]['name']===$tag.'-'.substr($r['title'],-1),'winning fields and tag relations are atomic');
    $second=addResource();$results=race([
        ['op'=>'collection','id'=>(int)$co['id'],'data'=>['revision'=>$co['revision'],'name'=>'order-a','resource_ids'=>[$id,$second['id']]]],
        ['op'=>'collection','id'=>(int)$co['id'],'data'=>['revision'=>$co['revision'],'name'=>'order-b','resource_ids'=>[$second['id'],$id]]]
    ]);
    $codes=array_column($results,'status');sort($codes);check($codes===[200,409],'opposite collection orders do not overwrite or deadlock');
    $current=$lib->collection((int)$co['id']);check(array_column($current['resources'],'id')===($current['name']==='order-a'?[$id,$second['id']]:[$second['id'],$id]),'winning collection order is complete');
    fails(fn()=>$lib->saveCollection(['revision'=>$current['revision'],'name'=>'invalid','resource_ids'=>[$id,4294967295]],(int)$co['id']),404,'missing collection member rejected');
    check($lib->collection((int)$co['id'])===$current,'failed collection save preserves metadata and order');
    $tagId=$r['tags'][0]['id'];$lib->saveTag(['name'=>$tag.'-renamed'],$tagId);
    fails(fn()=>$lib->save($r,$id),409,'tag rename invalidates an older resource draft');
    $r=$lib->get($id);$lib->deleteTag($tagId);
    fails(fn()=>$lib->save($r,$id),409,'tag deletion cannot be resurrected by an older draft');
    $im=imagecreatetruecolor(8,8);ob_start();imagepng($im);$bytes=ob_get_clean();imagedestroy($im);
    $images=new Images($db,$c);$images->store($id,$bytes);$old=$db->one('SELECT thumbnail FROM resources WHERE id=?',[$id])['thumbnail'];$before=glob($c->storage('thumbnails').'/*');sort($before);
    // Force a database failure after image encoding, before the transaction commits.
    $db->query("CREATE TRIGGER devshelf_audit_image BEFORE UPDATE ON resources FOR EACH ROW BEGIN IF @devshelf_fail_image=1 AND NOT (NEW.thumbnail <=> OLD.thumbnail) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='injected test failure'; END IF; END");
    $db->query('SET @devshelf_fail_image=1');
    try{$images->store($id,$bytes);throw new RuntimeException('Expected DB failure');}catch(PDOException){check(true,'image database failure propagated');}
    finally{$db->query('SET @devshelf_fail_image=0');$db->query('DROP TRIGGER devshelf_audit_image');}
    $after=glob($c->storage('thumbnails').'/*');sort($after);
    check($before===$after&&is_file($images->path($id,false))&&$db->one('SELECT thumbnail FROM resources WHERE id=?',[$id])['thumbnail']===$old,'failed image update retains old file and removes new file');
    $path=$c->storage('thumbnails');
    // Root can write despite mode bits; a /proc path exercises actual write failure there.
    $badRoot=sys_get_temp_dir().'/ds-audit-storage-'.$suffix;mkdir($badRoot,0700);symlink('/proc',$badRoot.'/thumbnails');
    putenv('DEVSHELF_STORAGE='.$badRoot);$badConfig=new Config();putenv('DEVSHELF_STORAGE='.$c->get('storage'));
    try{fails(fn()=>(new Images($db,$badConfig))->store($id,$bytes),500,'unwritable image storage fails without publication');}finally{unlink($badRoot.'/thumbnails');rmdir($badRoot);}
    check(is_file($images->path($id,false)),'storage failure preserves existing thumbnail');
    $disconnected=new Db($c);$connection=(int)$disconnected->one('SELECT CONNECTION_ID() id')['id'];
    $before=glob($path.'/*');$db->query('KILL CONNECTION '.$connection);
    try{(new Images($disconnected,$c))->store($id,$bytes);throw new RuntimeException('Expected disconnected DB');}catch(PDOException){check(true,'lost database connection fails image save');}
    $retained=array_values(array_diff(glob($path.'/*'),$before));
    check(count($retained)===1&&is_file($images->path($id,false)),'unconfirmed publication preserves files for reconciliation');
    foreach($retained as $file)unlink($file);
    for($i=0;$i<4;$i++){
        $r=addResource();$images->store($r['id'],$bytes);$before=glob($path.'/*');$oldPath=$images->path($r['id'],false);
        $results=race([['op'=>'image','id'=>$r['id'],'bytes'=>base64_encode($bytes)],['op'=>'remove','id'=>$r['id']]]);
        $after=glob($path.'/*');check(!$db->one('SELECT id FROM resources WHERE id=?',[$r['id']])&&!is_file($oldPath)&&!array_diff($after,$before),'concurrent image replacement and deletion leaves no orphan '.$i);
    }
    $count=(int)$db->one('SELECT COUNT(*) n FROM api_tokens')['n'];if($count>29)throw new RuntimeException('Test DB already has too many tokens');
    for($i=$count;$i<29;$i++)$db->query('INSERT INTO api_tokens(name,token_hash) VALUES(?,?)',[$tag,hash('sha256',random_bytes(32))]);
    $results=race([['op'=>'token','name'=>$tag],['op'=>'token','name'=>$tag]]);$codes=array_column($results,'status');sort($codes);
    check($codes===[200,422]&&(int)$db->one('SELECT COUNT(*) n FROM api_tokens')['n']===30,'concurrent token creation enforces limit');
    $session=sessionFile();$contents=file_get_contents($session);$contents=preg_replace('/at\|i:\d+;/','at|i:'.(time()-43201).';',$contents);file_put_contents($session,$contents);
    check(request('/resources')[0]===401,'expired session cannot read');
    check(request('/resources/'.$id,'PATCH',['revision'=>$lib->get($id)['revision'],'ai_allowed'=>true])[0]===401,'expired session cannot write');
    login();check(request('/resources')[0]===200,'fresh CSRF allows login after expiry');
    $originalHash=$db->one("SELECT password_hash FROM users WHERE username='admin'")['password_hash'];
    try{
        $db->query("UPDATE users SET password_hash=? WHERE username='admin'",[password_hash('reset-test-'.$suffix,PASSWORD_DEFAULT)]);
        // Deliberately leave the session file: reset must invalidate even an in-flight/recreated file.
        check(request('/resources')[0]===401,'password reset invalidates retained session files');
    }finally{$db->query("UPDATE users SET password_hash=? WHERE username='admin'",[$originalHash]);}
    login();check(request('/resources')[0]===200,'administrator can recover after session invalidation');
    echo "\n$checks audit checks passed\n";
} finally {
    foreach($collections as $id)$db->query('DELETE FROM collections WHERE id=?',[$id]);
    foreach($resources as $id)if($db->one('SELECT id FROM resources WHERE id=?',[$id]))$lib->remove($id);
    $db->query('DELETE FROM tags WHERE name LIKE ?',[$tag.'%']);$db->query('DELETE FROM api_tokens WHERE name=?',[$tag]);@unlink($cookie);
}
