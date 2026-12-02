<?php
namespace KingbaseTestSuite\Support;

/** 测试目录迁移映射：只处理文件定位，不参与被测数据库逻辑。 */
class TestLayout
{
    public static function data()
    {
        static $data;
        if (null === $data) {
            $path = dirname(__DIR__) . '/package-layout.json';
            $data = json_decode(file_get_contents($path), true);
            if (!is_array($data) || empty($data['applied'])) {
                throw new \RuntimeException('测试目录映射不存在或尚未完成迁移');
            }
        }
        return $data;
    }

    public static function classFile($class)
    {
        $data = self::data();
        return isset($data['class_map'][$class]) ? self::currentPath($data['class_map'][$class], $data) : null;
    }

    public static function resolve($path)
    {
        $data = self::data();
        foreach ($data['files'] as $entry) {
            if ($entry['old'] === $path || self::currentPath($entry['old'], $data) === $path) {
                return self::currentPath($entry['new'], $data);
            }
        }
        return self::currentPath($path, $data);
    }

    /** 清单保留编制时的完整路径，复制测试包后按当前根目录定位。 */
    private static function currentPath($path, array $data)
    {
        if (strncmp($path, 'tests/', 6) === 0) return dirname(dirname(__DIR__)) . '/' . $path;
        $prefix = rtrim($data['root'], '/') . '/tests/';
        if (strncmp($path, $prefix, strlen($prefix)) === 0) {
            return dirname(__DIR__) . '/' . substr($path, strlen($prefix));
        }
        return $path;
    }

    public static function isOfficialCoreFile($path)
    {
        $path = realpath($path);
        if (false === $path) return false;
        $data = self::data();
        foreach ($data['files'] as $entry) {
            if ($entry['role'] === 'core' && $entry['framework'] === 'thinkorm4'
                && realpath(self::currentPath($entry['new'], $data)) === $path) return true;
        }
        return false;
    }
}
