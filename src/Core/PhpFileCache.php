<?php

namespace App\Core;

/**
 * Configuration compiled into a PHP file of CACHE_DIR (routes, services,
 * entities), built again when the file is missing.
 */
class PhpFileCache
{
    /**
     * @param string $name file name in CACHE_DIR, e.g. "routes.php"
     * @param callable $build returns the value to cache when not cached yet
     */
    public static function remember(string $name, callable $build): array
    {
        $file = CACHE_DIR . '/' . $name;
        if (is_file($file)) {
            $value = include $file;
            if (is_array($value)) {
                return $value;
            }
        }

        $value = $build();
        self::write($file, '<?php return ' . var_export($value, true) . ';');

        return $value;
    }

    private static function write(string $file, string $content): void
    {
        // The folder may have been removed (deploy, manual cleanup): without
        // it nothing would be cached anymore.
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log("Cache folder {$dir} could not be created");
            return;
        }

        // Written aside then renamed: a concurrent request never includes a
        // half written file.
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($tmp, $content, LOCK_EX) === false || !rename($tmp, $file)) {
            @unlink($tmp);
            error_log("Cache file {$file} could not be written");
        }
    }
}
