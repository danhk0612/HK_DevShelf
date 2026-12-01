<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use DevShelf\{Config,Db,Library,SafeFetcher,ApiError};
$c=new Config();if(!preg_match('/dbname=devshelf_test(?:;|$|_)/',$c->get('db_dsn')))exit("Refusing a non-test database\n");
$db=new Db($c);$base=$c->get('url');$cookie=tempnam(sys_get_temp_dir(),'ds-cookie-');$csrf='';$token='';$checks=0;
function check(bool $value,string $name):void{global $checks;if(!$value)throw new RuntimeException('FAIL: '.$name);$checks++;echo "PASS $name\n";}
function request(string $path,string $method='GET',mixed $data=null,bool $ai=false,array $extra=[],bool $useCsrf=true):array{
 global $base,$cookie,$csrf,$token;
 $ch=curl_init($base.$path);$headers=['Accept: application/json'];if($ai)$headers[]='Authorization: Bearer '.$token;if($useCsrf&&$csrf)$headers[]='X-CSRF-Token: '.$csrf;
 if($data!==null&&!is_array($data) || (is_array($data)&&!isset($data['image']))){$headers[]='Content-Type: application/json';$data=json_encode($data);}
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>[...$headers,...$extra],CURLOPT_COOKIEFILE=>$ai?'':$cookie,CURLOPT_COOKIEJAR=>$ai?'':$cookie,CURLOPT_TIMEOUT=>25]);if($data!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,$data);
 $raw=curl_exec($ch);if($raw===false)throw new RuntimeException(curl_error($ch));$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return [$status,json_decode($raw,true),$raw];
}
try {
 [$code,$s]=request('/api/v1/session');$csrf=$s['data']['csrf'];check($code===200&&!$s['data']['authenticated'],'anonymous session');
 check(request('/api/v1/resources')[0]===401,'anonymous library denied');
 check(request('/api/v1/login','POST',['username'=>'admin','password'=>getenv('DEVSHELF_TEST_PASSWORD')],false,[],false)[0]===403,'login CSRF denied');
 [$code,$s]=request('/api/v1/login','POST',['username'=>'admin','password'=>getenv('DEVSHELF_TEST_PASSWORD')]);check($code===200,'password login');$csrf=$s['data']['csrf'];
 check(request('/api/v1/resources','POST',['title'=>'no','type'=>'prompt'],false,[],false)[0]===403,'write CSRF denied');
 $suffix=bin2hex(random_bytes(4));
 $input=['title'=>'한글 테스트 '.$suffix,'type'=>'skill','url'=>'https://github.com/modelcontextprotocol/php-sdk#'.$suffix,'description'=>'공식 개발 자료','notes'=>'개인메모 검색어'.$suffix,'body'=>"# 저장 본문\n<script>alert(1)</script>\n[bad](javascript:alert(1))\n```php\necho 1;\n```",'tags'=>['공통-'.$suffix,'PHP-'.$suffix],'ai_allowed'=>true];
 [$code,$r]=request('/api/v1/resources','POST',$input);check($code===201,'create URL resource');$public=$r['data']['id'];
 [$code,$r]=request('/api/v1/resources','POST',['title'=>'비공개-'.$suffix,'type'=>'instruction','body'=>'SECRET-'.$suffix,'tags'=>['비공개태그-'.$suffix]]);check($code===201,'create authored private resource');$private=$r['data']['id'];
 check(request('/api/v1/resources','POST',$input)[0]===409,'duplicate URL conflict');
 [$code,$first]=request('/api/v1/resources?q='.$suffix.'&limit=1&page=1');[$code,$second]=request('/api/v1/resources?q='.$suffix.'&limit=1&page=2');check($first['data']['next_page']===2&&$second['data']['next_page']===null&&$first['data']['items'][0]['id']!==$second['data']['items'][0]['id'],'pagination boundaries');
 check(request('/api/v1/resources','POST',['title'=>'x','type'=>'bad'])[0]===422,'type validation');
 check(request('/api/v1/resources','POST',['title'=>'x','type'=>'prompt','url'=>'javascript:alert(1)'])[0]===422,'URL scheme validation');
 [$code,$r]=request('/api/v1/resources?q='.urlencode('개인메모 검색어'.$suffix));check($r['data']['total']===1,'Korean notes search');
 [$code,$r]=request('/api/v1/resources/'.$public);check(!str_contains($r['data']['body_html'],'<script')&&!str_contains($r['data']['body_html'],'href="javascript:'),'safe Markdown');
 $tagIds=array_column($r['data']['tags'],'id');
 [$code,$r]=request('/api/v1/resources?tags='.implode(',',$tagIds));check($r['data']['total']===1&&$r['data']['tag_match']==='all','AND tag filter');
 [$code,$r]=request('/api/v1/resources?type=skill&status=unreviewed&ai_allowed=1&q='.$suffix.'&limit=1');check($code===200&&count($r['data']['items'])===1&&!isset($r['data']['items'][0]['body'])&&!isset($r['data']['items'][0]['notes']),'bounded summary projection');
 [$code,$r]=request('/api/v1/collections','POST',['name'=>'조합-'.$suffix,'resource_ids'=>[$private,$public],'instructions'=>'Review first']);check($code===201,'save ordered collection');$collection=$r['data']['id'];check(array_column($r['data']['resources'],'id')===[$private,$public],'collection order');
 $mode=$db->one('SELECT @@SESSION.sql_mode mode')['mode'];$db->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,ONLY_FULL_GROUP_BY'");check(count((new Library($db,$c))->collections()['items'])>0,'strict SQL group mode');$db->query('SET SESSION sql_mode=?',[$mode]);
 [$code,$r]=request('/api/v1/tokens','POST',['name'=>'test-'.$suffix]);check($code===201,'mint token');$token=$r['data']['token'];$tokenId=$r['data']['id'];check($db->one('SELECT token_hash FROM api_tokens WHERE id=?',[$tokenId])['token_hash']===hash('sha256',$token),'token stored hashed');
 [$code,$r]=request('/api/v1/resources?q='.$suffix,'GET',null,true);check(count($r['data']['items'])===1&&$r['data']['items'][0]['id']===$public,'AI search visibility');
 check(request('/api/v1/resources/'.$private,'GET',null,true)[0]===404,'AI detail visibility');
 request('/api/v1/resources/'.$public,'PATCH',['ai_allowed'=>false,'revision'=>request('/api/v1/resources/'.$public)[1]['data']['revision']]);check(request('/api/v1/resources/'.$public,'GET',null,true)[0]===404,'visibility revocation is immediate');request('/api/v1/resources/'.$public,'PATCH',['ai_allowed'=>true,'revision'=>request('/api/v1/resources/'.$public)[1]['data']['revision']]);
 check(request('/api/v1/resources/'.$public,'PATCH',['title'=>'overwritten'],true)[0]===403,'AI mutations denied');
 check(request('/api/v1/metadata','POST',['url'=>'https://example.com'],true)[0]===403,'AI external fetching denied');
 check(request('/api/v1/tokens','GET',null,true)[0]===403,'AI token management denied');
 [$code,$r]=request('/api/v1/tags','GET',null,true);check(!str_contains(json_encode($r,JSON_UNESCAPED_UNICODE),'비공개태그-'.$suffix),'AI tag visibility');
 [$code,$r]=request('/api/v1/collections/'.$collection,'GET',null,true);check($r['data']['omitted']===1&&array_column($r['data']['resources'],'id')===[$public],'AI collection visibility');
 foreach(['markdown','json'] as $format){
     [$code,$r,$raw]=request('/api/v1/collections/'.$collection.'/export?format='.$format.'&include_body=1','GET',null,true);
     check($code===200&&!str_contains($raw,'SECRET-'.$suffix),'AI '.$format.' export visibility');
     check($r['data']['omitted']===1,'AI '.$format.' export omitted count');
     if($format==='markdown'){
         $markdown=$r['data']['markdown'];
         check(preg_match('/^(`{3,})json\n(.*?)\n\1$/ms',$markdown,$match)===1,'export contains fenced JSON');
         check(json_decode($match[2],true,512,JSON_THROW_ON_ERROR)['omitted']===1 && str_ends_with($markdown,"제외된 자료: 1\n"),'Markdown JSON and summary agree');
     }
 }
 [$code,$r,$raw]=request('/api/v1/prompts','POST',['resource_ids'=>[$private,$public],'include_body'=>true,'include_notes'=>true],true);check($code===200&&$r['data']['omitted']===1&&!str_contains($raw,'SECRET-'.$suffix),'AI prompt visibility');
 [$code,$r]=request('/api/v1/prompts','POST',['resource_ids'=>[$private,$public],'include_body'=>true]);check(count($r['data']['data']['resources'])===2,'human export includes explicit private selection');
 check(request('/api/v1/resources','GET',null,true,['Origin: https://attacker.example'])[0]===403,'Origin protection');
 check(request('/mcp','POST',['jsonrpc'=>'2.0','id'=>1,'method'=>'initialize'],true,['Origin: https://attacker.example'])[0]===403,'MCP Origin protection');
 foreach(['http://127.0.0.1/','http://169.254.169.254/','http://10.0.0.1/','http://[::1]/','http://2130706433/','file:///etc/passwd','http://example.com:22/','http://localhost/'] as $url)check(request('/api/v1/metadata','POST',['url'=>$url])[0]===422,'SSRF blocked '.$url);
 check(SafeFetcher::resolveUrl('https://example.com/a/b','//127.0.0.1/')==='https://127.0.0.1/','scheme-relative redirect resolution');
 check(SafeFetcher::resolveUrl('https://example.com/a/b','/private')==='https://example.com/private','root-relative redirect resolution');
 foreach(['0.0.0.0','127.0.0.1','10.1.1.1','169.254.169.254','172.16.0.1','192.168.1.1','100.65.0.1','192.0.2.1','192.88.99.1','198.18.0.1','198.51.100.1','203.0.113.1','224.0.0.1','255.255.255.255','::1'] as $ip)check(!SafeFetcher::publicIp($ip),'reserved IP '.$ip);
 $image=imagecreatetruecolor(100,50);ob_start();imagepng($image);$bytes=ob_get_clean();$tmp=tempnam(sys_get_temp_dir(),'ds-image-');file_put_contents($tmp,$bytes);
 [$code,$r]=request('/api/v1/resources/'.$public.'/thumbnail','POST',['image'=>new CURLFile($tmp,'image/png','test.png')]);check($code===200,'thumbnail upload');
 $old=$db->one('SELECT thumbnail FROM resources WHERE id=?',[$public])['thumbnail'];$info=getimagesize($c->storage('thumbnails').'/'.$old);check($info[0]===640&&$info[1]===360&&$info['mime']==='image/webp','thumbnail normalized');
 request('/api/v1/resources/'.$public.'/thumbnail','POST',['image'=>new CURLFile($tmp,'image/png','test.png')]);check(!is_file($c->storage('thumbnails').'/'.$old),'replaced image cleanup');
 file_put_contents($tmp,'<svg onload="alert(1)"></svg>');check(request('/api/v1/resources/'.$public.'/thumbnail','POST',['image'=>new CURLFile($tmp,'image/svg+xml','bad.svg')])[0]===422,'SVG rejected');unlink($tmp);
 request('/api/v1/resources/'.$private.'/thumbnail','GET',null,true);check(request('/api/v1/resources/'.$private.'/thumbnail','GET',null,true)[0]===404,'AI thumbnail visibility');
 [$code,$r]=request('/api/v1/resources/'.$public,'PATCH',['title'=>'최신-'.$suffix,'favorite'=>true,'status'=>'recommended','revision'=>request('/api/v1/resources/'.$public)[1]['data']['revision']]);check($code===200,'partial update');
 [$code,$r]=request('/api/v1/collections/'.$collection);check($r['data']['resources'][1]['title']==='최신-'.$suffix,'collection reflects current resource');
 // Official SDK lifecycle over actual HTTP, no hand-written server protocol.
 [$code,$r,$raw]=request('/mcp','POST',['jsonrpc'=>'2.0','id'=>1,'method'=>'initialize','params'=>['protocolVersion'=>'2025-11-25','capabilities'=>(object)[],'clientInfo'=>['name'=>'devshelf-test','version'=>'1']]],true,['Accept: application/json, text/event-stream']);check($code===200&&isset($r['result']['serverInfo']),'MCP initialization');
 [$code,$r,$raw]=request('/mcp','POST',['jsonrpc'=>'2.0','id'=>2,'method'=>'tools/list'],true,['Accept: application/json, text/event-stream','MCP-Protocol-Version: 2025-11-25']);check($code===200&&count($r['result']['tools']??[])===7,'MCP seven tools');
 foreach(['search_resources'=>['q'=>$suffix],'get_resource'=>['id'=>$public],'list_tags'=>(object)[],'list_collections'=>(object)[],'get_collection'=>['id'=>$collection],'export_collection'=>['id'=>$collection,'include_body'=>true],'build_reference_prompt'=>['resource_ids'=>[$private,$public],'include_body'=>true]] as $tool=>$args){[$code,$r,$raw]=request('/mcp','POST',['jsonrpc'=>'2.0','id'=>3,'method'=>'tools/call','params'=>['name'=>$tool,'arguments'=>$args]],true,['Accept: application/json, text/event-stream','MCP-Protocol-Version: 2025-11-25']);check($code===200&&!isset($r['error'])&&!($r['result']['isError']??false)&&!str_contains($raw,'SECRET-'.$suffix),'MCP tool '.$tool);}
 [$code,$r]=request('/mcp','POST',['jsonrpc'=>'2.0','id'=>4,'method'=>'server/discover','params'=>['_meta'=>['io.modelcontextprotocol/protocolVersion'=>'2026-07-28','io.modelcontextprotocol/clientCapabilities'=>(object)[]]]],true,['Accept: application/json, text/event-stream','MCP-Protocol-Version: 2026-07-28','Mcp-Method: server/discover']);check($code===200&&!isset($r['error']),'MCP modern discovery');
 check(request('/mcp','POST',['jsonrpc'=>'2.0','id'=>5,'method'=>'tools/list'],true,['MCP-Protocol-Version: 2099-01-01'])[0]===400,'unsupported MCP protocol rejected');
 request('/api/v1/tags/'.$tagIds[0],'PUT',['name'=>'수정태그-'.$suffix]);check($db->one('SELECT name FROM tags WHERE id=?',[$tagIds[0]])['name']==='수정태그-'.$suffix,'tag rename');
 request('/api/v1/tags/'.$tagIds[0],'DELETE');check(!$db->one('SELECT * FROM resource_tags WHERE tag_id=?',[$tagIds[0]]),'tag delete cascade');
 request('/api/v1/resources/'.$public.'/thumbnail','DELETE');check($db->one('SELECT thumbnail FROM resources WHERE id=?',[$public])['thumbnail']===null,'thumbnail removal');
 request('/api/v1/resources/'.$public,'DELETE');check(!$db->one('SELECT * FROM collection_resources WHERE resource_id=?',[$public]),'resource delete cascade');
 request('/api/v1/resources/'.$private,'DELETE');request('/api/v1/collections/'.$collection,'DELETE');request('/api/v1/tokens/'.$tokenId,'DELETE');check(request('/api/v1/resources','GET',null,true)[0]===401,'revoked token rejected');
 echo "\n$checks checks passed\n";
}finally{@unlink($cookie);}
