<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/deploy/healthcheck.php';
use DevShelf\McpEndpoint;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Mcp\Server\Transport\Http\Middleware\DnsRebindingProtectionMiddleware;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
$count=0;
function check(bool $ok,string $label): void {
    global $count;
    if (!$ok) throw new RuntimeException($label);
    ++$count; echo "PASS $label\n";
}
$factory=new Psr17Factory();
$handler=new class implements RequestHandlerInterface {
    public function handle(ServerRequestInterface $request): ResponseInterface { return new \Nyholm\Psr7\Response(200); }
};
$guard=new DnsRebindingProtectionMiddleware(['127.0.0.1'],['http://127.0.0.1'],$factory,$factory);
$saved=$_SERVER;
try {
    $_SERVER=['HTTP_HOST'=>'127.0.0.1','REQUEST_METHOD'=>'POST','REQUEST_URI'=>'/mcp','SERVER_PORT'=>'80'];
    $raw=(new ServerRequestCreator($factory,$factory,$factory,$factory))->fromGlobals();
    check($raw->getHeaderLine('Host')==='127.0.0.1, 127.0.0.1','reproduce no-port duplicate Host');
    $request=McpEndpoint::request($factory);
    check($request->getHeader('Host')===['127.0.0.1'],'single actual Host retained');
    check($guard->process($request,$handler)->getStatusCode()===200,'SDK accepts normalized loopback Host');
    foreach (['evil.invalid','127.0.0.1, evil.invalid'] as $host) {
        $_SERVER['HTTP_HOST']=$host;
        check($guard->process(McpEndpoint::request($factory),$handler)->getStatusCode()===403,'SDK rejects '.$host);
    }
    $_SERVER['HTTP_HOST']='127.0.0.1'; $_SERVER['HTTP_ORIGIN']='https://evil.invalid';
    check($guard->process(McpEndpoint::request($factory),$handler)->getStatusCode()===403,'SDK rejects hostile Origin');
} finally { $_SERVER=$saved; }
$dir=sys_get_temp_dir().'/devshelf-deployment-'.bin2hex(random_bytes(6)); mkdir($dir,0700);
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
if (!$socket) throw new RuntimeException($error);
$address=stream_socket_get_name($socket,false); fclose($socket);
file_put_contents($dir.'/router.php', <<<'ROUTER'
<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($path==='/redirect/api/v1/health') { header('Location: /api/v1/health'); exit; }
if ($path==='/bad/api/v1/health') { echo 'not json'; exit; }
if (!in_array($path,['/api/v1/health','/shelf-check/api/v1/health'],true)) http_response_code(404);
echo '{"data":{"status":"ok"}}';
ROUTER);
$process=proc_open([PHP_BINARY,'-d','extension_dir='.ini_get('extension_dir'),'-S',$address,$dir.'/router.php'],[0=>['pipe','r'],1=>['file',$dir.'/server.log','a'],2=>['file',$dir.'/server.log','a']],$pipes);
try {
    if (!is_resource($process)) throw new RuntimeException('server start failed');
    fclose($pipes[0]);
    for ($i=0;$i<50;$i++) {
        $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.1);
        if ($probe) { fclose($probe); break; } usleep(100000);
    }
    foreach ([''=>true,'/shelf-check'=>true,'/missing'=>false,'/redirect'=>false,'/bad'=>false,'//evil.invalid'=>false] as $base=>$expected) {
        file_put_contents($dir.'/build-info.json',json_encode(['base'=>$base]));
        check(devshelfHealthy($dir.'/build-info.json','http://'.$address)===$expected,'health path '.($base?:'/'));
    }
    file_put_contents($dir.'/build-info.json','{}');
    check(!devshelfHealthy($dir.'/build-info.json','http://'.$address),'health rejects missing base');
} finally {
    if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
echo "$count deployment checks passed\n";
