<?php
// 在隔离库执行原用例；按目标准备测试表，不改查询和断言。
require __DIR__ . '/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\KingbaseMysqlCoreSession;

$options=getopt('',array('file:','method:','mode:','backend:','isolated-database:','create-database','list-tests','offline'));
$root=Bootstrap::root();
if (empty($options['file']) || !\KingbaseTestSuite\Support\TestLayout::isOfficialCoreFile($options['file'])) exit(2);
if (($options['mode']??'mysql')!=='mysql') { fwrite(STDERR,"The unchanged source SQL tests use MySQL syntax; do not run them against Oracle/SQL Server.\n"); exit(2); }
$list=isset($options['list-tests']);
$offline=isset($options['offline']);
$backend=$options['backend']??'kingbase';
if (!in_array($backend,array('kingbase','native'),true)) throw new InvalidArgumentException('Invalid backend');
if ($offline && basename($options['file'])!=='CacheTest.php') { fwrite(STDERR,"Only the audited database-free CacheTest supports --offline.\n"); exit(2); }
if (!$list && !$offline && (empty($options['isolated-database']) || !preg_match('/^ksuite_[A-Za-z0-9_]{1,48}$/D',$options['isolated-database']))) {
    fwrite(STDERR,"Core tests have fixed DROP/TRUNCATE names. Supply an isolated database named ksuite_*.\n"); exit(2);
}
if (!$list && $backend==='kingbase') {
    $policy=json_decode(file_get_contents($root.'/tests/support/thinkorm4/core/applicability.json'),true);
    $restriction=$policy['kingbase_not_applicable'][basename($options['file'])]??null;
    if ($restriction && empty($options['method'])) {
        fwrite(STDERR,"This source file mixes direct PDO_MYSQL and other methods; select one --method so applicability is explicit.\n"); exit(2);
    }
    if ($restriction && in_array($options['method'],$restriction['methods'],true)) {
        Bootstrap::log('NOT_APPLICABLE',array('method'=>$options['method'],'reason'=>$restriction['reason'])); exit(0);
    }
}
Bootstrap::driverGuard();
$phpunitVersion=\KingbaseTestSuite\Support\PhpUnitRuntime::load('thinkorm4');
Bootstrap::loadFramework('thinkorm4');
$cfg=Bootstrap::localConfig()['targets'][$backend.'_mysql'];
$originalDatabase=$cfg['database'];
$kingbaseCoreSession=!$list && !$offline && $backend==='kingbase';
if (!$list && !$offline) {
    if ($options['isolated-database']===$originalDatabase) throw new RuntimeException('Refuse to use shared target database');
    if ($kingbaseCoreSession) {
        $cfg['dsn']=KingbaseMysqlCoreSession::isolatedDsn($cfg,$options['isolated-database']);
    }
    if (isset($options['create-database'])) {
        $prefix=$backend==='kingbase'?'kdb:':'mysql:';
        $dsn=$prefix.'host='.$cfg['hostname'].';port='.$cfg['hostport'].';dbname='.$cfg['database'];
        $pdo=new PDO($dsn,$cfg['username'],$cfg['password'],array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
        $statement=$pdo->prepare('SELECT COUNT(*) FROM '.($backend==='kingbase'?'pg_database':'information_schema.schemata').' WHERE '.($backend==='kingbase'?'datname':'schema_name').'=:name');
        $statement->execute(array('name'=>$options['isolated-database']));
        if ((int)$statement->fetchColumn()!==0) throw new RuntimeException('Isolation database already exists; refusing automatic reuse');
        $pdo->exec('CREATE DATABASE '.($backend==='kingbase'?'"':'`').$options['isolated-database'].($backend==='kingbase'?'"':'`'));
        Bootstrap::log('CREATED_ISOLATION_DATABASE',array('name'=>$options['isolated-database'],'kept'=>true));
    }
    $cfg['database']=$options['isolated-database'];
}
$cfg['type']=$backend==='kingbase'?'kingbaseMysql':'mysql';
$cfg['charset']='utf8'; $cfg['prefix']='test_'; $cfg['fields_cache']=false; $cfg['break_reconnect']=false;
$cfg['params']=array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION);
// A few unchanged source classes create their own manager/connector from getenv().
// These must use the same isolated target, not missing values or the shared database.
foreach (array('HOSTNAME'=>'hostname','HOSTPORT'=>'hostport','DATABASE'=>'database','USERNAME'=>'username','PASSWORD'=>'password') as $suffix=>$key) {
    putenv('TESTS_DB_MYSQL_'.$suffix.'='.(string)$cfg[$key]);
}
\think\facade\Db::setConfig(array('default'=>'mysql','connections'=>array('mysql'=>$cfg,'mysql_manage'=>$cfg)));
if ($kingbaseCoreSession) {
    foreach (array('mysql','mysql_manage') as $connection) {
        $pdo=\think\facade\Db::connect($connection)->connect();
        KingbaseMysqlCoreSession::verify($pdo,$connection,$cfg['database']);
    }
}
if (!$list && !$offline && basename($options['file'])==='DatabaseConnectorsTest.php' && ($options['method']??'')==='testMysqlTablesRetrieval') {
    // The unchanged method expects at least one table but provides no table fixture.
    // This known table belongs only to the explicitly selected ksuite_* database.
    \think\facade\Db::execute('CREATE TABLE IF NOT EXISTS `ksuite_harness_presence` (`id` INT PRIMARY KEY)');
    Bootstrap::log('CORE_FIXTURE',array('database'=>$cfg['database'],'table'=>'ksuite_harness_presence','purpose'=>'nonempty isolated table-list fixture','kept'=>true));
}
$GLOBALS['argv']=array('phpunit','--configuration',$root.'/tests/support/thinkorm4/core/phpunit.xml','--colors=never');
if ($list) $GLOBALS['argv'][]='--list-tests';
if (!empty($options['method'])) { $GLOBALS['argv'][]='--filter'; $GLOBALS['argv'][]='/::'.preg_quote($options['method'],'/').'(?: with data set.*)?$/'; }
$testFile=$options['file'];
if ($kingbaseCoreSession && basename($testFile)==='DbJsonFieldsTest.php') {
    $testFile=__DIR__.'/thinkorm4/core/DbJsonFieldsWithoutCollationTest.php';
    Bootstrap::log('CORE_FIXTURE',array('source'=>'DbJsonFieldsTest.php','collation'=>'database default'));
}
$GLOBALS['argv'][]=$testFile;
$_SERVER['argv']=$GLOBALS['argv']; $_SERVER['argc']=count($GLOBALS['argv']);
Bootstrap::log('PHPUNIT',array('version'=>$phpunitVersion));
\PHPUnit\TextUI\Command::main();
