<?php
namespace KingbaseTestSuite\Support;

/** 只定位用例清单中明确登记的测试文件。 */
final class TestLayout
{
    public static function data()
    {
        static $data;
        if (null === $data) {
            $path = dirname(__DIR__) . '/package-layout.json';
            $data = json_decode(file_get_contents($path), true);
            if (!is_array($data) || ($data['schema_version'] ?? null) !== 2
                || empty($data['applied']) || !is_array($data['class_map'] ?? null)
                || !is_array($data['official_files'] ?? null)) {
                throw new \RuntimeException('测试目录映射无效');
            }
            foreach ($data['official_files'] as $file) {
                if (!is_string($file) || !preg_match('~^\.\./tests/orm/[A-Za-z0-9_]+Test\.php$~D', $file)
                    || !in_array($file, $data['class_map'], true)) {
                    throw new \RuntimeException('上游测试文件清单无效');
                }
            }
        }
        return $data;
    }

    public static function classFile($class)
    {
        $data = self::data();
        if (!isset($data['class_map'][$class])) return null;
        $file = self::resolve($data['class_map'][$class]);
        if ($file === false) throw new \RuntimeException('测试类文件缺失或未登记：' . $class);
        return $file;
    }

    public static function resolve($path)
    {
        $data = self::data();
        if (!is_string($path) || !in_array($path, $data['class_map'], true)) return false;
        $root = realpath(dirname(dirname(__DIR__)));
        if (in_array($path, $data['official_files'], true)) {
            $file = dirname($root) . '/tests/orm/' . basename($path);
        } elseif (preg_match('~^tests/thinkorm4/(?:[A-Za-z0-9_-]+/)+[A-Za-z0-9_]+\.php$~D', $path)) {
            $file = $root . '/' . $path;
        } else {
            return false;
        }
        // 不允许符号链接、../ 跳转到白名单以外的文件。
        return is_file($file) && realpath($file) === $file ? $file : false;
    }

    public static function isOfficialCoreFile($path)
    {
        if (!is_string($path) || !is_file($path)) return false;
        $file = realpath($path);
        $relative = '../tests/orm/' . basename($file);
        return in_array($relative, self::data()['official_files'], true)
            && self::resolve($relative) === $file;
    }

    public static function isIntegrationFile($path)
    {
        if (!is_string($path) || !is_file($path)) return false;
        $file = realpath($path);
        $root = realpath(dirname(dirname(__DIR__)));
        if (strpos($file, $root . '/tests/thinkorm4/') !== 0) return false;
        return self::resolve(substr($file, strlen($root) + 1)) === $file;
    }
}
