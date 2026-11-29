<?php
declare(strict_types=1);

/** Check local Apache at the built path; this does not check database readiness. */
function devshelfHealthy(string $buildInfoPath, string $origin='http://127.0.0.1'): bool {
    $info=json_decode(@file_get_contents($buildInfoPath) ?: '',true);
    $base=$info['base']??null;
    if (!is_string($base) || !preg_match('#^(?:/[A-Za-z0-9_-]+)*$#D',$base)) return false;
    $context=stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0]]);
    $body=@file_get_contents($origin.$base.'/api/v1/health',false,$context);
    if ($body===false || !preg_match('#^HTTP/\S+ 200(?: |$)#',$http_response_header[0]??'')) return false;
    $result=json_decode($body,true);
    return is_array($result) && ($result['data']['status']??null)==='ok';
}

if (realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    exit(devshelfHealthy('/var/www/devshelf/public/build-info.json')?0:1);
}
