<?php
declare(strict_types=1);
namespace DevShelf;
final class SafeFetcher {
    public static function publicIp(string $ip): bool { return filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)!==false && !str_starts_with($ip,'169.254.') && !str_starts_with($ip,'100.64.') && ip2long($ip)!==false && !(ip2long($ip)>=ip2long('100.64.0.0') && ip2long($ip)<=ip2long('100.127.255.255')) && !(ip2long($ip)>=ip2long('224.0.0.0')) && !str_starts_with($ip,'192.0.0.') && !str_starts_with($ip,'192.0.2.') && !str_starts_with($ip,'192.88.99.') && !str_starts_with($ip,'198.51.100.') && !str_starts_with($ip,'203.0.113.') && !str_starts_with($ip,'198.18.') && !str_starts_with($ip,'198.19.'); }
    public static function resolveUrl(string $base,string $relative): string {
        $relative=trim($relative); if(preg_match('#^[a-z][a-z0-9+.-]*:#i',$relative)) return Input::url($relative);
        $p=parse_url($base);$origin=$p['scheme'].'://'.$p['host'].(isset($p['port'])?':'.$p['port']:'');
        if(str_starts_with($relative,'//')) return Input::url($p['scheme'].':'.$relative);
        if(str_starts_with($relative,'/')) return Input::url($origin.$relative);
        if(str_starts_with($relative,'?')) return Input::url($origin.($p['path']??'/').$relative);
        $path=substr($p['path']??'/',0,strrpos($p['path']??'/','/')+1).$relative;
        return Input::url($origin.$path);
    }
    public function fetch(string $url,int $max=2097152): array {
        $deadline=microtime(true)+15;
        for($redirect=0;$redirect<=4;$redirect++) {
            $url=Input::url($url);$p=parse_url($url);$url=strtolower($p['scheme']).substr($url,strlen($p['scheme']));$p=parse_url($url);$host=strtolower($p['host']??'');$port=$p['port']??($p['scheme']==='https'?443:80);
            if(!in_array($port,[80,443],true)||!preg_match('/^[a-z0-9.-]+$/D',$host)||str_ends_with($host,'.')||!str_contains($host,'.')) throw new ApiError(422,'unsafe_url');
            $ips=filter_var($host,FILTER_VALIDATE_IP)?[$host]:gethostbynamel($host);
            if(!$ips) throw new ApiError(422,'fetch_failed');
            foreach($ips as $ip) if(!self::publicIp($ip)) throw new ApiError(422,'unsafe_url');
            $time=$deadline-microtime(true); if($time<=0) throw new ApiError(422,'fetch_failed');
            $body='';$headers=[];$size=0;
            $ch=curl_init($url);
            curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT_MS=>min(4000,(int)($time*1000)),CURLOPT_TIMEOUT_MS=>(int)($time*1000),CURLOPT_RESOLVE=>["$host:$port:".$ips[0]],CURLOPT_USERAGENT=>'DevShelf/0.1 metadata',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_HEADERFUNCTION=>function($ch,$line) use(&$headers,&$size) {$size+=strlen($line);if($size>32768)return 0;$parts=explode(':',$line,2);if(count($parts)===2)$headers[strtolower(trim($parts[0]))]=trim($parts[1]);return strlen($line);},CURLOPT_WRITEFUNCTION=>function($ch,$chunk) use(&$body,$max) {if(strlen($body)+strlen($chunk)>$max)return 0;$body.=$chunk;return strlen($chunk);}]);
            $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$peer=curl_getinfo($ch,CURLINFO_PRIMARY_IP);curl_close($ch);
            if($peer!==$ips[0]) throw new ApiError(422,'unsafe_url');
            if($ok===false) throw new ApiError(422,'fetch_failed');
            if(in_array($status,[301,302,303,307,308],true)&&isset($headers['location'])) {$url=self::resolveUrl($url,$headers['location']);continue;}
            if($status<200||$status>=300) throw new ApiError(422,'fetch_failed');
            return ['body'=>$body,'type'=>strtolower(explode(';',$headers['content-type']??'')[0]),'url'=>$url];
        }
        throw new ApiError(422,'fetch_failed');
    }
    public function metadata(string $url): array {
        $r=$this->fetch($url);if(!in_array($r['type'],['text/html','application/xhtml+xml'],true))throw new ApiError(422,'unsupported_content');
        $dom=new \DOMDocument();$previous=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$r['body'],LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($previous);
        $meta=[];foreach($dom->getElementsByTagName('meta') as $m) $meta[strtolower($m->getAttribute('property')?:$m->getAttribute('name'))]=$m->getAttribute('content');
        $image=$meta['og:image']??$meta['twitter:image']??null;
        if($image) {try{$image=self::resolveUrl($r['url'],$image);}catch(ApiError){$image=null;}}
        return ['title'=>mb_substr($meta['og:title']??($dom->getElementsByTagName('title')->item(0)?->textContent??''),0,300),'description'=>mb_substr($meta['og:description']??$meta['description']??'',0,2000),'image_url'=>$image,'source_url'=>$r['url']];
    }
}
