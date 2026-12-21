<?php
namespace KingbaseTestSuite\Support;

class Bootstrap
{
    private static $loaded;
    private static $logStream;
    public static function sourceVariant()
    {
        $variant=getenv('KS_TEST_CODE_VARIANT');
        if ($variant===false || $variant==='') return 'adapted';
        if (!in_array($variant,array('original','adapted'),true)) throw new \InvalidArgumentException('Invalid test source variant');
        return $variant;
    }
    public static function root() { return dirname(dirname(__DIR__)); }
    public static function localConfig()
    {
        $file = self::root() . '/config/local.jsonc';
        if (!is_readable($file)) throw new EnvironmentException('Cannot read test database configuration: ' . $file);
        // Treat quoted JSON strings as single tokens so comment markers inside a value stay intact.
        $json = preg_replace_callback('~"(?:[^"\\\\]++|\\\\.)*"|//[^\r\n]*|/\*.*?\*/~s', function ($token) {
            return $token[0][0] === '/' ? ' ' : $token[0];
        }, file_get_contents($file));
        $config = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($config) || !isset($config['targets']) || !is_array($config['targets'])) throw new EnvironmentException('Invalid test database configuration: ' . $file);
        // Blank entries are unconfigured; a checkout must not try to connect using placeholders.
        foreach ($config['targets'] as $key => $target) {
            if (!is_array($target)) throw new EnvironmentException('Invalid test target: ' . $key);
            if (empty($target['dsn'])) {
                foreach (array('hostname', 'database', 'username') as $field) {
                    if (!isset($target[$field]) || !is_string($target[$field]) || trim($target[$field]) === '') {
                        unset($config['targets'][$key]);
                        break;
                    }
                }
                if (!isset($target['hostport']) || filter_var($target['hostport'], FILTER_VALIDATE_INT, array(
                    'options' => array('min_range' => 1, 'max_range' => 65535),
                )) === false) {
                    unset($config['targets'][$key]);
                }
            }
        }
        if (!$config['targets']) throw new EnvironmentException('Configure a dedicated test database in ' . $file);
        return $config;
    }
    public static function sanitize($value)
    {
        if (is_array($value)) { foreach ($value as $key => $item) $value[$key] = self::sanitize($item); return $value; }
        if (is_resource($value)) return 'resource:' . get_resource_type($value);
        if (!is_string($value)) return $value;
        try {
            $targets = self::localConfig()['targets'];
        } catch (EnvironmentException $error) {
            // 无可用私有配置时仍可报告运行时或配置阻塞。
            return $value;
        }
        foreach ($targets as $target) {
            if (!empty($target['password'])) $value = str_replace($target['password'], '***', $value);
        }
        return $value;
    }
    public static function log($tag, $value)
    {
        $line = '[' . $tag . '] ' . json_encode(self::sanitize($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) . PHP_EOL;
        if (self::$logStream) {
            fwrite(self::$logStream, $line);
        } else {
            echo $line;
        }
    }
    public static function logTo($stream)
    {
        // 用例超时被终止时，已取得的 SQL 和存值证据不随 PHPUnit 输出缓冲丢失。
        self::$logStream = $stream;
    }
    public static function driverGuard()
    {
        $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $expected = array('5.6' => '27d910e5e986befe1460751e6bc95a153f03ed7900fe69a5d3f94a0358f325b3', '8.0' => 'ff3fcc51bb3f28e4ca63a9064b87aa237e5a954e8e8556d5defe3b1b4f55b255');
        if (!isset($expected[$version]) || PHP_ZTS || !extension_loaded('pdo_kdb')) throw new EnvironmentException('Expected PHP5.6/8.0 NTS with the supplied current PDO_KDB');
        $mapped = array();
        foreach (file('/proc/self/maps') as $line) {
            if (preg_match('~(/[^ ]*(?:pdo_kdb|libkci)[^ ]*)~', $line, $match)) $mapped[trim($match[1])] = true;
        }
        $result = array();
        foreach (array_keys($mapped) as $path) {
            $hash = hash_file('sha256', $path);
            $wanted = basename($path) === 'pdo_kdb.so' ? $expected[$version] : '0a242ddc4fe55728ddd5966d3d158aa9b1bc5db4d36a9ca651d13177e503a3ff';
            if ($hash !== $wanted) throw new EnvironmentException('Wrong driver/library fingerprint: ' . $path);
            $result[$path] = $hash;
        }
        if (count($result) !== 2) throw new EnvironmentException('Current driver/library pair is not fully mapped');
        return $result;
    }
    public static function paths()
    {
        $paths = array(
            'thinkphp_base' => self::root() . '/baselines/upstream/tp32/ThinkPHP',
            'thinkphp_adapter' => dirname(self::root()) . '/src',
            'thinkorm' => dirname(self::root()),
            'deps' => self::root() . '/vendor',
        );
        $file = self::root() . '/config/source-paths.json';
        if (is_file($file) || is_link($file)) {
            if (!is_readable($file)) throw new EnvironmentException('Cannot read source paths: ' . $file);
            $overrides = json_decode(file_get_contents($file), true);
            if (!is_array($overrides)) throw new EnvironmentException('Invalid source paths: ' . $file);
            foreach ($overrides as $key => $path) {
                if (!isset($paths[$key]) || !is_string($path) || $path === '') {
                    throw new EnvironmentException('Invalid source path: ' . $key);
                }
                if ($key === 'deps') {
                    if ($path === 'auto') continue;
                }
                $paths[$key] = $path[0] === '/' ? $path : self::root() . '/' . $path;
            }
        }
        // 三组对照的原框架分支只加载干净基线；默认测试仍使用正式适配工程。
        if (self::sourceVariant()==='original') $paths['thinkorm']=self::root().'/baselines/upstream/thinkorm4';
        return $paths;
    }

    private static function registerOrmClasses($ormSource, $deps)
    {
        $maps = array(
            'think\\' => array($ormSource . '/src', $deps . '/topthink/think-helper/src', $deps . '/topthink/think-validate/src', $deps . '/topthink/think-container/src'),
            'Psr\\Log\\' => array($deps . '/psr/log/src'),
            'Psr\\SimpleCache\\' => array($deps . '/psr/simple-cache/src'),
            'Psr\\Container\\' => array($deps . '/psr/container/src'),
        );
        spl_autoload_register(function ($class) use ($maps) {
            foreach ($maps as $prefix => $dirs) {
                if (strpos($class, $prefix) !== 0) continue;
                foreach ($dirs as $dir) {
                    $file = $dir . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                    if (is_file($file)) { require_once $file; return; }
                }
            }
        }, true, true);
    }

    public static function loadFramework($framework)
    {
        if (self::$loaded && self::$loaded !== $framework) throw new \RuntimeException('Each framework must run in its own PHP process');
        if (self::$loaded) return;
        $paths = self::paths();
        if ($framework === 'thinkphp3.2.5') {
            if (PHP_MAJOR_VERSION !== 5 || PHP_MINOR_VERSION !== 6) throw new EnvironmentException('ThinkPHP 3.2.5 requires the PHP5.6 test runtime');
            defined('EXT') or define('EXT', '.class.php');
            defined('LIB_PATH') or define('LIB_PATH', $paths['thinkphp_base'] . '/Library/');
            defined('APP_DEBUG') or define('APP_DEBUG', false);
            defined('MEMORY_LIMIT_ON') or define('MEMORY_LIMIT_ON', false);
            $original=self::sourceVariant()==='original';
            spl_autoload_register(function ($class) use ($paths,$original) {
                if (strpos($class, 'Think\\') !== 0) return;
                if (strpos($class, 'Think\\Db\\Driver\\Kingbase') === 0) {
                    if ($original) throw new \RuntimeException('Original-framework branch must not load Kingbase classes');
                    $file = $paths['thinkphp_adapter'] . '/' . str_replace('\\', '/', $class) . '.class.php';
                }
                else $file = LIB_PATH . str_replace('\\', '/', $class) . '.class.php';
                if (is_file($file)) require_once $file;
            }, true, true);
            if (!is_file($paths['thinkphp_base'] . '/Common/functions.php')) {
                throw new EnvironmentException('Set thinkphp_base in config/source-paths.json to the ThinkPHP 3.2.5 ThinkPHP directory');
            }
            require_once $paths['thinkphp_base'] . '/Common/functions.php';
            \C('DB_FIELDS_CACHE', false); \C('DB_BIND_PARAM', true); \C('DB_DEBUG', false);
        } elseif ($framework === 'thinkorm4') {
            if (PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 0) throw new EnvironmentException('ThinkORM 4 requires the PHP8.0 test runtime');
            if (self::sourceVariant() === 'adapted') {
                $testVendor = self::root() . '/vendor';
                $autoload = $testVendor . '/autoload.php';
                if (!is_readable($autoload)) {
                    throw new EnvironmentException('Run composer install in test/ to load the local ThinkORM source');
                }
                // Composer 的 path 仓库链接当前源码，不加载外部 ThinkORM 包。
                if (realpath($testVendor . '/topthink/think-orm') !== realpath(dirname(self::root()))) {
                    throw new EnvironmentException('Run composer install in test/ to link the local ThinkORM source');
                }
                require_once $autoload;
                require_once __DIR__ . '/OrmFixtureModel.php';
                self::$loaded = $framework;
                return;
            }
            self::registerOrmClasses($paths['thinkorm'], $paths['deps']);
            if (!is_file($paths['deps'] . '/topthink/think-helper/src/helper.php')) {
                throw new EnvironmentException('Install the framework Composer dependencies or set deps in config/source-paths.json');
            }
            require_once $paths['deps'] . '/topthink/think-helper/src/helper.php';
            require_once $paths['thinkorm'] . '/stubs/load_stubs.php';
            require_once $paths['thinkorm'] . '/src/helper.php';
            require_once __DIR__ . '/OrmFixtureModel.php';
        } else throw new \InvalidArgumentException('Unknown framework: ' . $framework);
        self::$loaded = $framework;
    }
}
