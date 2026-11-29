<?php
declare(strict_types=1);
namespace DevShelf;
final class Images {
    public function __construct(private Db $db,private Config $config) {}
    public function store(int $id,string $bytes): void {
        if(strlen($bytes)>5242880) throw new ApiError(422,'image_too_large');
        $info=@getimagesizefromstring($bytes);$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if(!$info||!in_array($mime,['image/png','image/jpeg','image/webp'],true)||!in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)||$info[0]>8000||$info[1]>8000||$info[0]*$info[1]>20000000) throw new ApiError(422,'invalid_image');
        $source=@imagecreatefromstring($bytes);if(!$source)throw new ApiError(422,'invalid_image');
        $dest=imagecreatetruecolor(640,360);$bg=imagecolorallocate($dest,234,240,242);imagefill($dest,0,0,$bg);$scale=min(640/$info[0],360/$info[1]);$w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));imagecopyresampled($dest,$source,(int)((640-$w)/2),(int)((360-$h)/2),0,0,$w,$h,$info[0],$info[1]);
        $name=bin2hex(random_bytes(20)).'.webp';$path=$this->config->storage('thumbnails').'/'.$name;
        try {
            // GD can report success without writing a complete file: verify before publishing.
            if(!@imagewebp($dest,$path,80)||!is_file($path)||filesize($path)===0||!@getimagesize($path)||!chmod($path,0600)) throw new ApiError(500,'storage_failed');
            $this->replace($id,$name);
        } catch(\Throwable $e) {
            // A lost connection during COMMIT has an unknown outcome. Keep the file
            // unless a fresh read proves it is not the published thumbnail.
            try {
                $row=$this->db->one('SELECT thumbnail FROM resources WHERE id=?',[$id]);
                if (($row['thumbnail']??null)!==$name) @unlink($path);
            } catch(\Throwable) { error_log('DevShelf thumbnail publication could not be confirmed'); }
            throw $e;
        }
        finally { imagedestroy($source);imagedestroy($dest); }
    }
    public function replace(int $id,?string $name): void {
        $old=$this->db->transaction(function() use($id,$name){$row=$this->db->one('SELECT thumbnail FROM resources WHERE id=? FOR UPDATE',[$id]);if(!$row)throw new ApiError(404,'not_found');$this->db->query('UPDATE resources SET thumbnail=?,updated_at=NOW() WHERE id=?',[$name,$id]);return $row['thumbnail'];});
        if($old)@unlink($this->config->get('storage').'/thumbnails/'.$old);
    }
    public function path(int $id,bool $ai): string { $row=$this->db->one('SELECT thumbnail FROM resources WHERE id=?'.($ai?' AND ai_allowed=1':''),[$id]);if(!$row||!$row['thumbnail'])throw new ApiError(404,'not_found');$path=$this->config->storage('thumbnails').'/'.$row['thumbnail'];if(!is_file($path))throw new ApiError(404,'not_found');return $path; }
}
