<?php
// Local development/test only.
require_once dirname(__DIR__).'/vendor/autoload.php';
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$base=(new DevShelf\Config())->base();$local=$base&&str_starts_with($path,$base.'/')?substr($path,strlen($base)):$path;
if(str_starts_with($local,'/api/')||$local==='/mcp'){require __DIR__.'/api.php';return true;}
$file=realpath(__DIR__.$local);
if($local!=='/'&&$file&&str_starts_with($file,__DIR__.'/')&&is_file($file)&&!str_ends_with($file,'.php')&&!str_contains($local,'/.')){
 $types=['js'=>'text/javascript','css'=>'text/css','svg'=>'image/svg+xml','png'=>'image/png','webp'=>'image/webp','html'=>'text/html'];header('Content-Type: '.($types[pathinfo($file,PATHINFO_EXTENSION)]??'application/octet-stream'));readfile($file);return true;
}
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' blob:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");header('Content-Type: text/html; charset=utf-8');readfile(__DIR__.'/index.html');
