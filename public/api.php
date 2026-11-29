<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use DevShelf\{Config,Db,Auth,Library,Input,ApiError,SafeFetcher,Images,McpEndpoint};
header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
function reply(mixed $data,int $status=200): never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode(['data'=>$data],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function body(): array {if((int)($_SERVER['CONTENT_LENGTH']??0)>262144)throw new ApiError(413,'request_too_large');$raw=file_get_contents('php://input',false,null,0,262145);if(strlen($raw)>262144)throw new ApiError(413,'request_too_large');try{$p=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(JsonException){throw new ApiError(400,'invalid_json');}if(!is_array($p)||!str_starts_with(ltrim($raw),'{'))throw new ApiError(400,'invalid_json');return $p;}
try {
$c=new Config();$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$base=$c->base();if($base && !str_starts_with($path,$base.'/'))throw new ApiError(404,'not_found');$path=substr($path,strlen($base));$method=$_SERVER['REQUEST_METHOD'];
if($path==='/api/v1/health'&&$method==='GET')reply(['status'=>'ok','version'=>'0.1.0']);
$db=new Db($c);$auth=new Auth($db,$c);$auth->origin();
if($path==='/api/v1/session'&&$method==='GET') {$auth->session();reply(['authenticated'=>!empty($_SESSION['user']),'csrf'=>$_SESSION['csrf'],'name'=>$c->get('name'),'url'=>$c->get('url'),'setup_required'=>!$db->one('SELECT id FROM users LIMIT 1')]);}
if($path==='/api/v1/login'&&$method==='POST')reply($auth->login(body()));
if($path==='/mcp') {$auth->require(tokenOnly:true);McpEndpoint::run($c,new Library($db,$c,true),$auth->tokenId);exit;}
$write=!in_array($method,['GET','HEAD'],true);
$auth->require($write && $path!=='/api/v1/prompts');if($write&&$path==='/api/v1/prompts'&&!$auth->ai)$auth->csrf();
$lib=new Library($db,$c,$auth->ai);$images=new Images($db,$c);
if($path==='/api/v1/logout'&&$method==='POST') {$_SESSION=[];session_destroy();reply(null);}
if($path==='/api/v1/resources') {if($method==='GET')reply($lib->search($_GET));if($method==='POST')reply($lib->save(body()),201);}
if(preg_match('#^/api/v1/resources/([1-9][0-9]*)(/thumbnail)?$#D',$path,$m)) {
 $id=Input::id($m[1]);
 if(isset($m[2])) {
  if($method==='GET'){header('Content-Type: image/webp');readfile($images->path($id,$auth->ai));exit;}
  if($method==='DELETE'){$images->replace($id,null);reply(null);}
  if($method==='POST') {
   $lib->get($id);
   if(str_starts_with($_SERVER['CONTENT_TYPE']??'','multipart/form-data')) {$f=$_FILES['image']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>5242880||!is_uploaded_file($f['tmp_name']))throw new ApiError(422,'invalid_image');$bytes=file_get_contents($f['tmp_name']);}
   else {$p=body();$r=(new SafeFetcher())->fetch(Input::url($p['url']??''),5242880);if(!in_array($r['type'],['image/png','image/jpeg','image/webp'],true))throw new ApiError(422,'invalid_image');$bytes=$r['body'];}
   $images->store($id,$bytes);reply($lib->get($id));
  }
 } else {
  if($method==='GET')reply($lib->get($id,!$auth->ai || (bool)Input::bool($_GET['include_notes']??false),!$auth->ai || (bool)Input::bool($_GET['include_body']??false)));
  if($method==='PUT'||$method==='PATCH')reply($lib->save(body(),$id));
  if($method==='DELETE'){$lib->remove($id);reply(null);}
 }
}
if($path==='/api/v1/tags'){if($method==='GET')reply($lib->tags());if($method==='POST')reply($lib->saveTag(body()),201);}
if(preg_match('#^/api/v1/tags/([1-9][0-9]*)$#D',$path,$m)){if($method==='PUT')reply($lib->saveTag(body(),Input::id($m[1])));if($method==='DELETE'){$lib->deleteTag(Input::id($m[1]));reply(null);}}
if($path==='/api/v1/collections'){if($method==='GET')reply($lib->collections(Input::id($_GET['page']??1),Input::id($_GET['limit']??20)));if($method==='POST')reply($lib->saveCollection(body()),201);}
if(preg_match('#^/api/v1/collections/([1-9][0-9]*)(/export)?$#D',$path,$m)){
 $id=Input::id($m[1]);if(isset($m[2])&&$method==='GET'){$r=$lib->export($id,$_GET);$format=Input::enum($_GET['format']??'markdown',['markdown','json']);reply($format==='json'?$r['data']:['markdown'=>$r['markdown'],'omitted'=>$r['omitted']]);}
 if(!isset($m[2])){if($method==='GET')reply($lib->collection($id));if($method==='PUT')reply($lib->saveCollection(body(),$id));if($method==='DELETE'){$lib->deleteCollection($id);reply(null);}}
}
if($path==='/api/v1/prompts'&&$method==='POST')reply($lib->prompt(body()));
if($path==='/api/v1/metadata'&&$method==='POST')reply((new SafeFetcher())->metadata(Input::url(body()['url']??'')));
if(str_starts_with($path,'/api/v1/tokens')){
 if($auth->ai)throw new ApiError(403,'read_only');
 if($path==='/api/v1/tokens'){if($method==='GET')reply($auth->tokens());if($method==='POST')reply($auth->createToken(body()),201);}
 if(preg_match('#^/api/v1/tokens/([1-9][0-9]*)$#D',$path,$m)&&$method==='DELETE'){$db->query('DELETE FROM api_tokens WHERE id=?',[Input::id($m[1])]);reply(null);}
}
throw new ApiError(404,'not_found');
}catch(ApiError $e){http_response_code($e->status);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>['code'=>$e->errorCode,'details'=>(object)$e->details]],JSON_UNESCAPED_UNICODE);}
catch(Throwable $e){http_response_code(500);header('Content-Type: application/json; charset=utf-8');echo '{"error":{"code":"server_error","details":{}}}';error_log('DevShelf request failed: '.get_class($e));}
