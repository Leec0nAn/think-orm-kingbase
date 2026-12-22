<?php
namespace KingbaseTestSuite\Support;

/** 统一校验用例登记信息，供主入口与独立执行进程使用。 */
final class TestCatalog
{
    private const MODES = array('mysql' => 'MySQL', 'oracle' => 'Oracle', 'sqlserver' => 'SQL Server');

    public static function rows(): array
    {
        $rows = self::load();
        $ids = $hashes = array();
        foreach ($rows as $row) {
            self::validate($row, $hashes);
            if (isset($ids[$row['id']])) {
                throw new \RuntimeException('重复用例编号：' . $row['id']);
            }
            $ids[$row['id']] = true;
        }
        return $rows;
    }

    public static function assertRegistered(string $framework, string $mode, string $file, string $class,
        string $method, string $execution): array
    {
        $hashes = array();
        foreach (self::load() as $row) {
            if ($row['framework'] === $framework && $row['klass'] === $class
                && $row['method'] === $method && $row['execution'] === $execution
                && isset(self::MODES[$mode]) && in_array(self::MODES[$mode], $row['modes'], true)
                && TestLayout::resolve($row['file']) === $file) {
                self::validate($row, $hashes);
                return $row;
            }
        }
        throw new \RuntimeException('未登记的测试类、方法或兼容模式');
    }

    // 专用的负向模式校验不属于三种模式交付清单；仍校验包含该方法的已登记文件。
    public static function assertPostgresqlRejection(string $file, string $class, string $method): void
    {
        if ($class !== 'KingbaseTestSuite\\ThinkORM4\\AdapterPoints\\ModeConfigurationPriorityTest'
            || $method !== 'testRejectPostgresqlModeEndpoint') {
            throw new \RuntimeException('未登记的 PostgreSQL 模式拒绝测试');
        }
        $hashes = array();
        foreach (self::load() as $row) {
            if ($row['klass'] === $class && TestLayout::resolve($row['file']) === $file) {
                self::validate($row, $hashes);
                return;
            }
        }
        throw new \RuntimeException('未登记的 PostgreSQL 模式拒绝测试文件');
    }

    private static function load(): array
    {
        $rows = self::read('cases.json', 2, 'tests');
        foreach (self::read('manifests/core-modes.json', 1, 'rows') as $row) {
            if (($row['framework'] ?? null) !== 'thinkorm4' || !is_string($row['mode'] ?? null)
                || !isset(self::MODES[$row['mode']]) || !is_string($row['class'] ?? null)) {
                throw new \RuntimeException('兼容模式参考用例登记无效');
            }
            $row['frameworks'] = array('ThinkORM 4');
            $row['modes'] = array(self::MODES[$row['mode']]);
            $row['klass'] = $row['class'];
            unset($row['class']);
            $row['group'] = 'core-modes-reference';
            $row['kind'] = 'core';
            $row['execution'] = 'integration';
            $rows[] = $row;
        }
        return $rows;
    }

    private static function read(string $file, int $schema, string $key): array
    {
        $data = json_decode(file_get_contents(Bootstrap::root() . '/tests/' . $file), true);
        if (!is_array($data) || ($data['schema_version'] ?? null) !== $schema
            || !is_array($data[$key] ?? null) || !$data[$key]
            || array_values($data[$key]) !== $data[$key]) {
            throw new \RuntimeException('测试清单格式无效：' . $file);
        }
        foreach ($data[$key] as $row) {
            if (!is_array($row)) throw new \RuntimeException('测试清单条目无效：' . $file);
            foreach (array('id', 'file', 'method', 'framework') as $field) {
                if (!is_string($row[$field] ?? null) || $row[$field] === '') {
                    throw new \RuntimeException('测试清单缺少字段：' . $field);
                }
            }
            if ($key === 'tests' && (!is_string($row['klass'] ?? null) || !is_array($row['modes'] ?? null)
                || !is_string($row['execution'] ?? null))) {
                throw new \RuntimeException('测试清单缺少类、模式或执行类型：' . $row['id']);
            }
        }
        return $data[$key];
    }

    private static function validate(array $row, array &$hashes): void
    {
        if ($row['framework'] !== 'thinkorm4' || ($row['frameworks'] ?? null) !== array('ThinkORM 4')
            || !$row['modes'] || array_values($row['modes']) !== $row['modes']
            || array_diff($row['modes'], self::MODES) || count(array_unique($row['modes'])) !== count($row['modes'])
            || !in_array($row['execution'], array('integration', 'phpunit_source'), true)
            || !in_array($row['kind'] ?? null, array('core', 'supplemental'), true)
            || !in_array($row['group'] ?? null, array('adapter-points', 'stored-programs', 'framework-regression',
                'core', 'core-modes-reference'), true)
            || !preg_match('/^test[A-Za-z0-9_]+$/D', $row['method'])
            || !is_string($row['sha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $row['sha256'])) {
            throw new \RuntimeException('测试清单登记无效：' . $row['id']);
        }
        $file = TestLayout::resolve($row['file']);
        $official = $row['execution'] === 'phpunit_source';
        if ($file === false || TestLayout::classFile($row['klass']) !== $file
            || ($official ? !TestLayout::isOfficialCoreFile($file) || $row['modes'] !== array('MySQL')
                : !TestLayout::isIntegrationFile($file))) {
            throw new \RuntimeException('测试文件不属于对应白名单：' . $row['id']);
        }
        if (!isset($hashes[$file])) $hashes[$file] = hash_file('sha256', $file);
        if ($hashes[$file] !== $row['sha256']) {
            throw new \RuntimeException('测试源码摘要与清单不匹配：' . $row['file']);
        }
    }
}
