<?php
declare(strict_types=1);
namespace DevShelf;
final class Input {
    public static function text(mixed $v, int $max=2000, bool $required=false): string { if (!is_string($v) || !mb_check_encoding($v, 'UTF-8') || mb_strlen($v)>$max || ($required && trim($v)==='')) throw new ApiError(422,'invalid_input'); return trim($v); }
    public static function enum(mixed $v,array $allowed): string { if (!in_array($v,$allowed,true)) throw new ApiError(422,'invalid_input'); return $v; }
    public static function bool(mixed $v): int { if (!in_array($v,[true,false,0,1,'0','1'],true)) throw new ApiError(422,'invalid_input'); return (int)(bool)$v; }
    public static function id(mixed $v): int { if (filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])===false) throw new ApiError(422,'invalid_input'); return (int)$v; }
    public static function ids(mixed $v): array { if (!is_array($v) || count($v)>100) throw new ApiError(422,'selection_limit'); return array_values(array_unique(array_map(self::id(...),$v))); }
    public static function url(mixed $v): string { $v=self::text($v,4096); if ($v==='') return ''; $p=parse_url($v); if (!$p || !in_array(strtolower($p['scheme']??''),['http','https'],true) || empty($p['host']) || isset($p['user']) || isset($p['pass']) || preg_match('/[\x00-\x20\\\\]/',$v)) throw new ApiError(422,'invalid_url'); return $v; }
}
