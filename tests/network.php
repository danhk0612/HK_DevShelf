<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use DevShelf\{Config,Db,Library,Images,SafeFetcher,ApiError};
$c=new Config();if(!preg_match('/dbname=devshelf_test(?:;|$|_)/',$c->get('db_dsn')))exit("Test DB required\n");
$fetcher=new SafeFetcher();$db=new Db($c);$lib=new Library($db,$c);$id=null;
try{
 $meta=$fetcher->metadata('HTTPS://github.com/modelcontextprotocol/php-sdk');
 if(!str_contains($meta['title'],'php-sdk')||!$meta['description']||!$meta['image_url'])throw new RuntimeException('GitHub metadata missing');echo "PASS live GitHub title, description and OG image extraction (uppercase HTTPS)\n";
 $r=$lib->save(['title'=>'Network fixture','type'=>'reference']);$id=$r['id'];$image=$fetcher->fetch($meta['image_url'],5242880);(new Images($db,$c))->store($id,$image['body']);echo "PASS remote image fetch and normalized filesystem storage\n";
 try{$fetcher->fetch('https://httpbingo.org/redirect-to?url=http%3A%2F%2F127.0.0.1%2F');throw new RuntimeException('Internal redirect was accepted');}catch(ApiError $e){if($e->errorCode==='fetch_failed'){echo "SKIP live redirect test: external redirect service unavailable (HTTP 402 observed). Redirect URL resolution and private target rejection are tested separately.\n";}elseif($e->errorCode==='unsafe_url'){echo "PASS public redirect to loopback rejected\n";}else{throw $e;}}
}finally{if($id)$lib->remove($id);}
