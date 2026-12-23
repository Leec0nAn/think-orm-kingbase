<?php
// 在隔离库执行原用例；按目标准备测试表，不改查询和断言。
require __DIR__ . '/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\KingbaseMysqlCoreSession;
use KingbaseTestSuite\Support\RunnerOptions;
use KingbaseTestSuite\Support\TestCatalog;
use KingbaseTestSuite\Support\TestLayout;

try {
    $options=RunnerOptions::parse($argv,array('file','method','mode','backend','isolated-database','isolation-owner'),array('offline'));
} catch (Throwable $error) {
    fwrite(STDERR,$error->getMessage().PHP_EOL); exit(2);
}
$root=Bootstrap::root();
if (empty($options['file']) || !TestLayout::isOfficialCoreFile($options['file'])) exit(2);
$options['file']=realpath($options['file']);
if (($options['mode']??'mysql')!=='mysql') { fwrite(STDERR,"The unchanged source SQL tests use MySQL syntax; do not run them against Oracle/SQL Server.\n"); exit(2); }
$offline=isset($options['offline']);
$backend=$options['backend']??'kingbase';
if ($backend!=='kingbase') throw new InvalidArgumentException('Only Kingbase tests are supported');
if ($offline && basename($options['file'])!=='CacheTest.php') { fwrite(STDERR,"Only the audited database-free CacheTest supports --offline.\n"); exit(2); }
try {
    if (!is_string($options['method']??null) || $options['method']==='') {
        throw new InvalidArgumentException('必须指定已登记的上游测试方法');
    }
    TestCatalog::assertRegistered('thinkorm4','mysql',$options['file'],
        'tests\\orm\\'.basename($options['file'],'.php'),$options['method'],'phpunit_source');
    if ($offline && (isset($options['isolated-database']) || isset($options['isolation-owner']))) {
        throw new InvalidArgumentException('禁止从子进程创建或复用隔离数据库');
    }
} catch (Throwable $error) {
    fwrite(STDERR,$error->getMessage().PHP_EOL); exit(2);
}
$policy=json_decode(file_get_contents($root.'/tests/support/thinkorm4/core/applicability.json'),true);
$restriction=$policy['kingbase_not_applicable'][basename($options['file'])]??null;
if ($restriction && in_array($options['method'],$restriction['methods'],true)) {
    Bootstrap::log('NOT_APPLICABLE',array('method'=>$options['method'],'reason'=>$restriction['reason'])); exit(0);
}
if (!$offline && (!is_string($options['isolated-database']??null)
    || !is_string($options['isolation-owner']??null))) {
    fwrite(STDERR,"必须通过父进程创建并确认本轮隔离库。\n"); exit(2);
}
Bootstrap::driverGuard();
$phpunitVersion=\KingbaseTestSuite\Support\PhpUnitRuntime::load('thinkorm4');
Bootstrap::loadFramework('thinkorm4');
$kingbaseCoreSession=!$offline;
if ($kingbaseCoreSession) {
    $cfg=Bootstrap::localConfig()['targets']['kingbase_mysql'];
    KingbaseMysqlCoreSession::assertIsolationOwner($cfg,$options['isolated-database'],$options['isolation-owner']);
    $cfg['dsn']=KingbaseMysqlCoreSession::isolatedDsn($cfg,$options['isolated-database']);
    $cfg['database']=$options['isolated-database'];
    $cfg['type']='kingbaseMysql';
    $cfg['charset']='utf8'; $cfg['prefix']='test_'; $cfg['fields_cache']=false; $cfg['break_reconnect']=false;
    $cfg['params']=array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION);
    // 上游部分测试自行根据环境变量建连，必须指向同一个隔离库。
    foreach (array('HOSTNAME'=>'hostname','HOSTPORT'=>'hostport','DATABASE'=>'database','USERNAME'=>'username','PASSWORD'=>'password') as $suffix=>$key) {
        putenv('TESTS_DB_MYSQL_'.$suffix.'='.(string)$cfg[$key]);
    }
    \think\facade\Db::setConfig(array('default'=>'mysql','connections'=>array('mysql'=>$cfg,'mysql_manage'=>$cfg)));
    foreach (array('mysql','mysql_manage') as $connection) {
        $pdo=\think\facade\Db::connect($connection)->connect();
        KingbaseMysqlCoreSession::verify($pdo,$connection,$cfg['database']);
    }
}
$GLOBALS['argv']=array('phpunit','--configuration',$root.'/tests/support/thinkorm4/core/phpunit.xml','--colors=never');
$GLOBALS['argv'][]='--filter';
$GLOBALS['argv'][]='/::'.preg_quote($options['method'],'/').'(?: with data set.*)?$/';
$testFile=$options['file'];
if ($kingbaseCoreSession && basename($testFile)==='DbJsonFieldsTest.php') {
    $testFile=__DIR__.'/thinkorm4/core/DbJsonFieldsWithoutCollationTest.php';
    Bootstrap::log('CORE_FIXTURE',array('source'=>'DbJsonFieldsTest.php','collation'=>'database default'));
}
$GLOBALS['argv'][]=$testFile;
$_SERVER['argv']=$GLOBALS['argv']; $_SERVER['argc']=count($GLOBALS['argv']);
Bootstrap::log('PHPUNIT',array('version'=>$phpunitVersion));
\PHPUnit\TextUI\Command::main();
