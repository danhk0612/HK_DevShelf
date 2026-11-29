<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use DevShelf\{Config,Db,Library};
$c=new Config();if(!preg_match('/dbname=devshelf_test(?:;|$|_)/',$c->get('db_dsn')))exit("Test DB required\n");$db=new Db($c);$lib=new Library($db,$c,true);$results=[];$ids=[];$wire=[];$token='ds_'.rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');$db->query('INSERT INTO api_tokens(name,token_hash) VALUES(?,?)',['performance-test',hash('sha256',$token)]);$tokenId=(int)$db->pdo->lastInsertId();
try{
 function wire(string $url,string $token,?array $payload=null):array {
  $ch=curl_init($url);$headers=['Authorization: Bearer '.$token,'Accept: application/json, text/event-stream','Content-Type: application/json','MCP-Protocol-Version: 2025-11-25'];
  curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15]);
  if($payload!==null){curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload));}
  $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$ms=curl_getinfo($ch,CURLINFO_TOTAL_TIME)*1000;curl_close($ch);
  if($status!==200||$body===false)throw new RuntimeException('HTTP benchmark failed: '.$status);
  return ['ms'=>round($ms,2),'bytes'=>strlen($body)];
 }
 wire($c->get('url').'/mcp',$token,['jsonrpc'=>'2.0','id'=>1,'method'=>'initialize','params'=>['protocolVersion'=>'2025-11-25','capabilities'=>(object)[],'clientInfo'=>['name'=>'performance-test','version'=>'1']]]);
 foreach([500,5000] as $count){
  $db->transaction(function()use($db,$count,&$ids){for($i=count($ids);$i<$count;$i++){$db->query("INSERT INTO resources(title,type,url,description,notes,body,opinion,ai_allowed) VALUES(?,'reference','',?,?,?,'',1)",['성능 테스트 '.$i,'SvelteKit PHP 개발 자료','검색 메모 한국어','본문 '.str_repeat('개발 지침 ',120)]);$ids[]=(int)$db->pdo->lastInsertId();}});
  $tag=$db->one("SELECT id FROM tags WHERE name='benchmark-tag'");if(!$tag){$db->query("INSERT INTO tags(name) VALUES('benchmark-tag')");$tag=['id'=>$db->pdo->lastInsertId()];}
  foreach($ids as $id)$db->query('INSERT IGNORE INTO resource_tags(resource_id,tag_id) VALUES(?,?)',[$id,$tag['id']]);
  foreach(['list'=>[],'Korean search'=>['q'=>'한국어'],'tag filter'=>['tags'=>[(int)$tag['id']]]]as $name=>$params){$times=[];for($run=0;$run<12;$run++){$start=hrtime(true);$data=$lib->search($params);$times[]=(hrtime(true)-$start)/1e6;}sort($times);$results[]=['rows'=>$count,'query'=>$name,'median_ms'=>round($times[6],2),'p95_ms'=>round($times[11],2),'response_bytes'=>strlen(json_encode($data,JSON_UNESCAPED_UNICODE)),'php_peak_mib'=>round(memory_get_peak_usage(true)/1048576,2)];}
  foreach(['REST','MCP'] as $transport){$samples=[];for($run=0;$run<7;$run++){$payload=$transport==='MCP'?['jsonrpc'=>'2.0','id'=>2,'method'=>'tools/call','params'=>['name'=>'search_resources','arguments'=>['q'=>'한국어','limit'=>20]]]:null;$sample=wire($c->get('url').($transport==='MCP'?'/mcp':'/api/v1/resources?q='.rawurlencode('한국어')),$token,$payload);$samples[]=$sample['ms'];}sort($samples);$wire[]=['rows'=>$count,'transport'=>$transport,'query'=>'Korean search','median_ms'=>$samples[3],'max_ms'=>$samples[6],'response_bytes'=>$sample['bytes']];}
 }
 echo json_encode(['service'=>$results,'http'=>$wire],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
}finally{$db->query('DELETE FROM api_tokens WHERE id=?',[$tokenId]);foreach(array_chunk($ids,200)as $chunk)$db->query('DELETE FROM resources WHERE id IN('.implode(',',array_fill(0,count($chunk),'?')).')',$chunk);$db->query("DELETE FROM tags WHERE name='benchmark-tag'");}
