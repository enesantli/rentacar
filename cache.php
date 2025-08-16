cache.php
<?php
// cache.php — APCu varsa onu, yoksa /tmp altına dosya tabanlı cache
declare(strict_types=1);

class Cache {
  private const NS = 'rpt_';
  public  const DEFAULT_TTL = 30;
  private static ?string $dir = null;

  private static function hasApcu(): bool {
    return function_exists('apcu_fetch') && ini_get('apc.enabled');
  }
  private static function fsDir(): string {
    if (self::$dir !== null) return self::$dir;
    $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'reports_cache';
    if (!is_dir($base)) { @mkdir($base, 0777, true); }
    self::$dir = $base; return $base;
  }
  private static function k(string $key): string { return self::NS . md5($key); }

  public static function get(string $key) {
    $k = self::k($key);
    if (self::hasApcu()) { $ok=false; $v=apcu_fetch($k,$ok); return $ok?$v:null; }
    $file = self::fsDir() . DIRECTORY_SEPARATOR . $k . '.cache';
    if (!is_file($file)) return null;
    $data = @file_get_contents($file); if (!$data) return null;
    $arr = @unserialize($data);
    if (!is_array($arr) || !isset($arr['exp'])) return null;
    if ($arr['exp'] < time()) { @unlink($file); return null; }
    return $arr['val'];
  }
  public static function set(string $key, $val, int $ttl=self::DEFAULT_TTL): void {
    $k = self::k($key);
    if (self::hasApcu()) { @apcu_store($k, $val, $ttl); return; }
    $file = self::fsDir() . DIRECTORY_SEPARATOR . $k . '.cache';
    $arr = ['exp'=> time()+$ttl, 'val'=>$val];
    @file_put_contents($file, serialize($arr), LOCK_EX);
  }
  public static function delete(string $key): void {
    $k = self::k($key);
    if (self::hasApcu()) { @apcu_delete($k); return; }
    $file = self::fsDir() . DIRECTORY_SEPARATOR . $k . '.cache';
    if (is_file($file)) @unlink($file);
  }
}
