<?php
namespace KingbaseTestSuite\Support;

use PDO;

class Context
{
    private $frameworkName;
    private $modeName;
    private $backendName;
    private $cfg;
    private $api;
    private $driverObject;
    private $pdo;
    private $observer;
    private $manager;
    private $connectionName;
    private $objects = array();
    private $children = array();
    private $keep;
    private $prefix;
    private $counter = 0;

    public function __construct($framework, $mode, $backend, $overrides = array(), $keep = false)
    {
        $this->frameworkName = $framework; $this->modeName = $mode; $this->backendName = $backend; $this->keep = $keep;
        if (!in_array($mode, array('mysql','oracle','sqlserver'), true) || !in_array($backend, array('kingbase','native'), true)) throw new \InvalidArgumentException('Invalid target');
        $targets = Bootstrap::localConfig()['targets'];
        $key = $backend . '_' . $mode;
        if (!isset($targets[$key])) throw new EnvironmentException('Target is not configured: ' . $key);
        $cfg = $targets[$key];
        $cfg['type'] = $backend === 'kingbase' ? ($framework === 'thinkphp3.2.5' ? 'kingbase' : array('mysql'=>'kingbaseMysql','oracle'=>'kingbaseOracle','sqlserver'=>'kingbaseSqlsrv')[$mode]) : ($mode === 'sqlserver' ? 'sqlsrv' : $mode);
        $cfg['params'] = array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION);
        // ThinkPHP's original Driver defaults to CASE_LOWER and its Oracle
        // metadata reader relies on that default. Do not override it in tests.
        if ($framework === 'thinkorm4') $cfg['params'][PDO::ATTR_CASE] = PDO::CASE_NATURAL;
        $cfg['prefix'] = ''; $cfg['fields_cache'] = false; $cfg['break_reconnect'] = false; $cfg['trigger_sql'] = false;
        $cfg['charset'] = $backend === 'native' && $mode === 'oracle' ? 'AL32UTF8' : 'utf8';
        $cfg['kingbase_mode'] = $mode; $cfg['kdb_mode'] = $mode;
        $cfg['timezone'] = ''; $cfg['trust_server_certificate'] = true;
        $this->cfg = array_merge($cfg, $overrides);
        // 由当前 Oracle 测试子进程指定连接要求，不影响其他用例。
        $oracleCase=getenv('KS_TEST_ORACLE_PDO_CASE');
        $upperNames=getenv('KS_TEST_ORACLE_UPPER_COLNAME');
        if (($oracleCase!==false && $oracleCase!=='') || ($upperNames!==false && $upperNames!=='')) {
            if ($framework!=='thinkorm4' || $mode!=='oracle') throw new \InvalidArgumentException('Oracle名称配置专项只用于ThinkORM 4 Oracle');
            if ($oracleCase!==false && $oracleCase!=='') {
                $cases=array('natural'=>PDO::CASE_NATURAL,'upper'=>PDO::CASE_UPPER);
                if (!array_key_exists($oracleCase,$cases)) throw new \InvalidArgumentException('非法Oracle专项PDO大小写配置');
                $this->cfg['params'][PDO::ATTR_CASE]=$cases[$oracleCase];
            }
            if ($upperNames!==false && $upperNames!=='') {
                if ($backend!=='kingbase' || !in_array($upperNames,array('on','off'),true)) throw new \InvalidArgumentException('非法Oracle专项列名参数');
                $dsn=$this->dsn($this->cfg);
                // 保留显式配置的搜索路径等启动选项，也兼容子 Context 继承已设置的 DSN。
                // 若已有 options，连接后仍核对实际开关；不覆盖调用方配置。
                if (preg_match('/(?:^|;)\s*options\s*=/i', $dsn) !== 1) {
                    $this->cfg['dsn']=$dsn.";options='-c enable_upper_colname=".$upperNames."'";
                }
            }
        }
        $this->prefix = 'ks' . date('ymdHis') . substr(md5(uniqid('', true)),0,6);
        $this->connectionName = 'case_' . $this->prefix;
    }
    public function framework() { return $this->frameworkName; }
    public function mode() { return $this->modeName; }
    public function backend() { return $this->backendName; }
    public function config() { return $this->cfg; }
    public function uniqueName($suffix = '')
    {
        $suffix = preg_replace('/[^A-Za-z0-9_]/', '', $suffix);
        $name = substr($this->prefix . (++$this->counter) . '_' . $suffix,0,30);
        // Original Oracle metadata readers expect ordinary uppercase object names.
        // Use the same fixture convention on native Oracle and Kingbase Oracle.
        return $this->modeName === 'oracle' ? strtoupper($name) : $name;
    }
    public function newContext($overrides = array())
    {
        $new = new self($this->frameworkName, $this->modeName, $this->backendName, array_merge($this->cfg, $overrides), $this->keep);
        $this->children[] = $new;
        return $new;
    }
    public function dsn($cfg = null)
    {
        if ($cfg === null) $cfg = $this->cfg;
        if (!empty($cfg['dsn'])) return $cfg['dsn'];
        if ($this->backendName === 'kingbase') return 'kdb:host=' . $cfg['hostname'] . ';port=' . $cfg['hostport'] . ';dbname=' . $cfg['database'];
        if ($this->modeName === 'mysql') return 'mysql:host=' . $cfg['hostname'] . ';port=' . $cfg['hostport'] . ';dbname=' . $cfg['database'] . ';charset=utf8mb4';
        if ($this->modeName === 'oracle') return 'oci:dbname=//' . $cfg['hostname'] . ':' . $cfg['hostport'] . '/' . $cfg['database'] . ';charset=AL32UTF8';
        return 'sqlsrv:Server=' . $cfg['hostname'] . ',' . $cfg['hostport'] . ';Database=' . $cfg['database'] . ';TrustServerCertificate=1;LoginTimeout=5';
    }
    private function expectedPdoDriver()
    {
        if ($this->backendName === 'kingbase') return 'kdb';
        $drivers = array('mysql' => 'mysql', 'oracle' => 'oci', 'sqlserver' => 'sqlsrv');
        return $drivers[$this->modeName];
    }
    private function connectFramework()
    {
        if ($this->api) return;
        $required=$this->expectedPdoDriver();
        if (!in_array($required,PDO::getAvailableDrivers(),true)) throw new EnvironmentException('Required PDO_'.$required.' is missing from this PHP runtime');
        Bootstrap::loadFramework($this->frameworkName);
        if ($this->frameworkName === 'thinkphp3.2.5') {
            $c = $this->cfg;
            $config = array('DB_TYPE'=>$c['type'],'DB_HOST'=>$c['hostname'],'DB_PORT'=>$c['hostport'], 'DB_NAME'=>$c['database'],
                'DB_USER'=>$c['username'],'DB_PWD'=>$c['password'],'DB_PREFIX'=>'','DB_DEBUG'=>false,'DB_PARAMS'=>$c['params'],
                'DB_CHARSET'=>$c['charset'],'DB_KDB_MODE'=>isset($c['kdb_mode']) ? $c['kdb_mode'] : $this->modeName);
            foreach ($c as $key=>$value) if (strpos($key,'DB_') === 0) $config[$key]=$value;
            if (!empty($c['dsn']) || ($this->backendName==='native' && $this->modeName==='sqlserver')) $config['DB_DSN']=$this->dsn();
            \C('DB_KDB_MODE', $config['DB_KDB_MODE']);
            $this->driverObject = \Think\Db::getInstance($config);
            $this->api = new \Think\Model('', '', $config);
        } else {
            $this->manager = new \think\DbManager();
            $this->manager->setConfig(array('default'=>$this->connectionName,'connections'=>array($this->connectionName=>$this->cfg),'auto_timestamp'=>false));
            $this->api = $this->manager->connect($this->connectionName);
            $this->driverObject = method_exists($this->api,'getResolvedConnector') ? $this->api->getResolvedConnector() : $this->api;
        }
    }
    public function connection() { $this->connectFramework(); return $this->api; }
    public function driver() { $this->connectFramework(); return $this->driverObject; }
    public function rawPDO()
    {
        $this->connectFramework();
        if (!$this->pdo) {
            $this->pdo = $this->driverObject->connect();
            $expected = $this->expectedPdoDriver();
            if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!==$expected) throw new \RuntimeException('Unexpected actual PDO driver');
            $oracleCase=getenv('KS_TEST_ORACLE_PDO_CASE');
            if ($this->frameworkName==='thinkorm4' && $this->modeName==='oracle' && $oracleCase!==false && $oracleCase!=='') {
                $wanted=$oracleCase==='upper'?PDO::CASE_UPPER:PDO::CASE_NATURAL;
                if ($this->pdo->getAttribute(PDO::ATTR_CASE)!==$wanted) throw new EnvironmentException('实际PDO大小写配置与名称专项要求不符');
                $upperNames=getenv('KS_TEST_ORACLE_UPPER_COLNAME');
                if ($this->backendName==='kingbase' && $upperNames!==false && $upperNames!=='') {
                    $actual=$this->pdo->query("SELECT current_setting('enable_upper_colname', true)")->fetchColumn();
                    if ($actual!==$upperNames) throw new EnvironmentException('实际会话enable_upper_colname与DSN专项要求不符');
                }
            }
            Bootstrap::log('CONNECTION',array('framework'=>$this->frameworkName,'mode'=>$this->modeName,'backend'=>$this->backendName,
                'endpoint'=>$this->cfg['hostname'].':'.$this->cfg['hostport'].'/'.$this->cfg['database'],'class'=>get_class($this->driverObject),
                'source'=>(new \ReflectionClass($this->driverObject))->getFileName(),'pdo_driver'=>$expected));
        }
        return $this->pdo;
    }
    public function observerPDO()
    {
        if (!$this->observer) {
            $dsn = $this->dsn();
            if ($this->backendName==='kingbase' && $this->modeName==='oracle' && empty($this->cfg['dsn'])) $dsn .= ";options='-c enable_upper_colname=off'";
            $this->observer = new PDO($dsn,$this->cfg['username'],$this->cfg['password'],array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_CASE=>PDO::CASE_NATURAL));
        }
        return $this->observer;
    }
    public function execute($sql, $bind = array())
    {
        return $this->runFrameworkSql('execute', $sql, $bind);
    }
    public function query($sql, $bind = array())
    {
        return $this->runFrameworkSql('query', $sql, $bind);
    }
    private function runFrameworkSql($operation, $sql, $bind)
    {
        $api = $this->connection();
        $this->rawPDO();
        $event = strtoupper($operation);
        Bootstrap::log($event, array('sql' => $sql, 'bindings' => $bind));
        if ($this->frameworkName==='thinkphp3.2.5') {
            if ($bind) throw new NotApplicableException('ThinkPHP 3.2.5 raw ' . $operation . '() has no binding-array argument');
            $api = clone $api;
            $result = $api->$operation($sql);
        } elseif ($operation === 'query') {
            $result = $api->query($sql, $bind, true);
        } else {
            $result = $api->execute($sql, $bind);
        }
        Bootstrap::log($event . '_RETURN', $result);
        $this->releaseStatement();
        return $result;
    }
    public function releaseStatement()
    {
        $reflection=new \ReflectionObject($this->driver());
        while ($reflection) {
            if ($reflection->hasProperty('PDOStatement')) {
                $property=$reflection->getProperty('PDOStatement'); $property->setAccessible(true);
                $statement=$property->getValue($this->driver());
                if ($statement instanceof \PDOStatement) {
                    Bootstrap::log('STATEMENT_DIAGNOSTIC',array('sql'=>$statement->queryString,'error_info'=>$statement->errorInfo()));
                    $statement->closeCursor();
                }
                break;
            }
            $reflection=$reflection->getParentClass();
        }
    }
    public function observe($sql, $bind = array())
    {
        Bootstrap::log('INDEPENDENT_SQL',array('sql'=>$sql,'bindings'=>$bind));
        $statement=$this->observerPDO()->prepare($sql); $statement->execute($bind);
        $rows=$statement->fetchAll(PDO::FETCH_ASSOC); $statement->closeCursor();
        Bootstrap::log('INDEPENDENT_ROWS',$rows); return $rows;
    }
    public function tableQuery($table)
    {
        $api=$this->connection();
        if ($this->frameworkName==='thinkphp3.2.5') $api=clone $api;
        return $api->table($table);
    }
    public function insert($table,$data) { $q=$this->tableQuery($table); return $this->frameworkName==='thinkphp3.2.5' ? $q->add($data) : $q->insert($data); }
    public function find($table,$where)
    {
        $q=$this->tableQuery($table);
        return $q->where($where)->find();
    }
    public function makeModel($table,$options=array())
    {
        $this->connectFramework();
        if ($this->frameworkName==='thinkphp3.2.5') { $model=clone $this->api; return $model->table($table); }
        OrmFixtureModel::$fixtureOptions=$this->modelOptions($table,$options);
        return new OrmFixtureModel();
    }
    public function modelOptions($table,$options=array())
    {
        $this->connectFramework();
        if ($this->frameworkName!=='thinkorm4') throw new \LogicException('Model options helper is for ThinkORM only');
        return array_merge(array('db'=>$this->manager,'connection'=>$this->connectionName,'table'=>$table,'autoWriteTimestamp'=>false),$options);
    }
    public function getFields($table) { return $this->driver()->getFields($table); }
    public function getTables() { return $this->driver()->getTables(); }
    public function getLastSql() { return $this->driver()->getLastSql(); }
    public function begin() { return $this->connection()->startTrans(); }
    public function commit() { return $this->connection()->commit(); }
    public function rollback() { return $this->connection()->rollback(); }
    public function close()
    {
        if ($this->driverObject) $this->driverObject->close();
        $this->pdo=null;
    }
    public function quoteIdentifier($name)
    {
        $parts=explode('.',$name);
        foreach ($parts as &$part) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$part)) throw new \InvalidArgumentException('Unsafe identifier: '.$name);
            $part=$this->modeName==='mysql' ? '`'.$part.'`' : ($this->modeName==='sqlserver' ? '['.$part.']' : '"'.$part.'"');
        }
        return implode('.',$parts);
    }
    public function trackObject($kind,$name)
    {
        if (is_array($name)) $name=isset($name['schema']) ? $name['schema'].'.'.$name['name'] : $name['name'];
        if (!in_array(strtoupper($kind),array('TABLE','SEQUENCE','PROCEDURE','FUNCTION','SCHEMA'),true)) throw new \InvalidArgumentException('Unsupported cleanup kind');
        $last=substr(strrchr('.'.$name,'.'),1);
        if (stripos($last,'ks')!==0 && !preg_match('/^RP[A-F0-9]{10}/iD',$last)) throw new \InvalidArgumentException('Only uniquely named suite objects may be tracked');
        $this->quoteIdentifier($name);
        $this->objects[]=array(strtoupper($kind),$name);
    }
    public function executeTrackedDdl($kind, $name, $sql)
    {
        $result = $this->execute($sql);
        $this->trackObject($kind, $name);
        return $result;
    }
    public function execTrackedDdlOnObserver($kind, $name, $sql)
    {
        $result = $this->observerPDO()->exec($sql);
        $this->trackObject($kind, $name);
        return $result;
    }
    public function setSession($name,$value)
    {
        if ($name==='NOCOUNT') {
            if (!in_array(strtoupper($value),array('ON','OFF'),true)) throw new \InvalidArgumentException('Invalid NOCOUNT value');
            return $this->execute('SET NOCOUNT '.strtoupper($value));
        }
        if (!in_array($name,array('sql_mode','ora_statement_level_rollback','enable_upper_colname'),true)) throw new \InvalidArgumentException('Session parameter is not allowed');
        return $this->execute('SET '.$name.' = '.$this->rawPDO()->quote($value));
    }
    public function readResultSets($sql,$bind=array(),$route='public')
    {
        if ($this->frameworkName==='thinkphp3.2.5') {
            if ($this->modeName!=='mysql') throw new NotApplicableException('ThinkPHP 3.2.5 procedure() is only supplied for MySQL');
            if ($bind) throw new NotApplicableException('ThinkPHP 3.2.5 procedure() has no binding-array parameter');
            $result=$this->connection()->procedure($sql);
            Bootstrap::log('PROCEDURE_API_RETURN',array('php_type'=>gettype($result),'value'=>$result));
            // The original procedure() temporarily uses ERRMODE_WARNING. A
            // failed nextRowset may return null instead of throwing; keep its
            // real statement errorInfo before releasing the cursor.
            $this->releaseStatement();
            return $result;
        }
        $api=$this->connection(); $statement=$api->getPDOStatement($sql,$bind,true,true);
        if ($route==='internal') {
            $method=new \ReflectionMethod($this->driver(),'getResult'); $method->setAccessible(true);
            try { return $method->invoke($this->driver(),true); }
            finally { $statement->closeCursor(); }
        }
        $groups=array();
        try {
            do {
                if ($statement->columnCount()>0) $groups[]=$statement->fetchAll(PDO::FETCH_ASSOC);
            } while ($statement->nextRowset());
        } catch (\Exception $e) { Bootstrap::log('ROWSETS_BEFORE_ERROR',$groups); throw $e; }
        finally { $statement->closeCursor(); }
        return $groups;
    }
    public function cleanup()
    {
        $errors=array();
        foreach (array_reverse($this->children) as $child) $errors=array_merge($errors,$child->cleanup());
        if ($this->keep) { Bootstrap::log('KEPT_OBJECTS',$this->objects); return $errors; }
        foreach (array_reverse($this->objects) as $object) {
            list($kind,$name)=$object;
            $sql='DROP '.$kind.' '.$this->quoteIdentifier($name);
            if ($this->backendName==='native' && $this->modeName==='oracle' && $kind==='TABLE') $sql.=' PURGE';
            try { Bootstrap::log('CLEANUP_SQL',$sql); $this->observerPDO()->exec($sql); }
            catch (\Exception $e) { $errors[]=array('object'=>$name,'error'=>$e->getMessage()); }
        }
        $this->objects=array(); return Bootstrap::sanitize($errors);
    }
}
