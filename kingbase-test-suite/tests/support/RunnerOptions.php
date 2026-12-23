<?php
namespace KingbaseTestSuite\Support;

/** 独立测试子进程仅接受执行入口所传的明确参数。 */
final class RunnerOptions
{
    public static function parse(array $argv, array $values, array $flags): array
    {
        $options = array();
        for ($i = 1; $i < count($argv); ++$i) {
            $argument = $argv[$i];
            if (strncmp($argument, '--', 2) !== 0) throw new \InvalidArgumentException('无效测试参数');
            $parts = explode('=', substr($argument, 2), 2);
            $name = $parts[0];
            if (isset($options[$name])) throw new \InvalidArgumentException('重复参数：--' . $name);
            if (in_array($name, $flags, true) && count($parts) === 1) {
                $options[$name] = true;
            } elseif (in_array($name, $values, true)) {
                $value = $parts[1] ?? null;
                if ($value === null && isset($argv[$i + 1]) && strncmp($argv[$i + 1], '--', 2) !== 0) {
                    $value = $argv[++$i];
                }
                if ($value === null || $value === '') throw new \InvalidArgumentException('缺少参数值：--' . $name);
                $options[$name] = $value;
            } else {
                throw new \InvalidArgumentException('无效测试参数：--' . $name);
            }
        }
        return $options;
    }
}
