<?php
namespace KingbaseTestSuite\Support;

/** 只复用准备、观察及清理辅助；各框架的实际测试方法不写在本trait中。 */
trait ModeFixtures
{
    private $modeEvidence=array();
    private $modeComparable=array();
    private $modeTables=array();
    private $modeVerifiedFinalTables=array();
    private $modeStreamBytes=array();

    protected function modeSetUp()
    {
        if (!defined(get_class($this).'::TEST_MODE') || $this->mode()!==constant(get_class($this).'::TEST_MODE')) {
            $this->notApplicable('本测试类固定用于其声明的数据库模式');
        }
        if (Bootstrap::sourceVariant()==='original' && $this->backend()!=='native') {
            throw new \InvalidArgumentException('Original source is only compared with its native database');
        }
        $this->context()->rawPDO();
    }

    protected function modeField($field) { return $this->mode()==='oracle'?strtoupper($field):$field; }
    protected function modeQ($field) { return $this->context()->quoteIdentifier($this->modeField($field)); }
    protected function modeTable($table) { return $this->context()->tableQuery($table); }
    protected function modeModel($table,$extra=array()) { return $this->context()->makeModel($table,$extra); }
    protected function modeModelOptions($table,$extra=array()) { return $this->context()->modelOptions($table,$extra); }

    protected function modeModelConfig()
    {
        $c=$this->context()->config();
        $config=array('DB_TYPE'=>$c['type'],'DB_HOST'=>$c['hostname'],'DB_PORT'=>$c['hostport'],
            'DB_NAME'=>$c['database'],'DB_USER'=>$c['username'],'DB_PWD'=>$c['password'],
            'DB_PREFIX'=>'','DB_CHARSET'=>$c['charset'],'DB_PARAMS'=>$c['params'],
            'DB_DEBUG'=>false,'DB_FIELDS_CACHE'=>false,'DB_KDB_MODE'=>$this->mode());
        if (!empty($c['dsn']) || ($this->backend()==='native' && $this->mode()==='sqlserver')) $config['DB_DSN']=$this->context()->dsn();
        return $config;
    }

    protected function modeConfigureApplication()
    {
        if ($this->framework()!=='thinkphp3.2.5') return;
        foreach ($this->modeModelConfig() as $key=>$value) \C($key,$value);
        \C('TOKEN_ON',false); \C('DB_FIELDS_CACHE',false);
    }

    protected function modeCreateTable($suffix,$columns=null)
    {
        $c=$this->context();$table=$c->uniqueName($suffix);
        if ($columns===null) {
            $text=$this->mode()==='oracle'?'VARCHAR2(100)':'NVARCHAR(100)';
            $number=$this->mode()==='oracle'?'NUMBER(12,2)':'DECIMAL(12,2)';
            $payload=$this->mode()==='oracle'?'VARCHAR2(4000)':'NVARCHAR(MAX)';
            $date=$this->mode()==='oracle'?'TIMESTAMP':'DATETIME2(0)';
            $columns=$this->modeQ('id').' INT NOT NULL PRIMARY KEY,'.$this->modeQ('name').' '.$text.' NOT NULL,'
                .$this->modeQ('age').' INT DEFAULT 0,'.$this->modeQ('score').' '.$number.' DEFAULT 0,'
                .$this->modeQ('status').' INT DEFAULT 1,'.$this->modeQ('group_id').' INT NULL,'
                .$this->modeQ('payload').' '.$payload.' NULL,'.$this->modeQ('created_at').' '.$date.' NULL';
        }
        $sql='CREATE TABLE '.$c->quoteIdentifier($table).' ('.$columns.')';
        $this->log('FIXTURE_SQL',$sql);
        $c->observerPDO()->exec($sql);
        $c->trackObject('TABLE',$table);
        $this->modeTables[]=$table;
        return $table;
    }

    protected function modeSeed($table,$rows)
    {
        foreach ($rows as $row) {
            $fields=array();$holders=array();$values=array();
            foreach ($row as $field=>$value) {
                $fields[]=$this->modeQ($field);$name=':s'.count($values);$holders[]=$name;$values[$name]=$value;
            }
            $sql='INSERT INTO '.$this->context()->quoteIdentifier($table).' ('.implode(',',$fields).') VALUES ('.implode(',',$holders).')';
            $this->log('FIXTURE_SEED',array('sql'=>$sql,'values'=>$values));
            $st=$this->context()->observerPDO()->prepare($sql);
            foreach ($values as $name=>$value) $st->bindValue($name,$value,is_int($value)?\PDO::PARAM_INT:($value===null?\PDO::PARAM_NULL:\PDO::PARAM_STR));
            $st->execute();$st->closeCursor();
        }
    }

    private function modeEncode($value)
    {
        $type=gettype($value);
        if (is_resource($value)) {
            $id=(int)$value;$kind=get_resource_type($value);
            if (!isset($this->modeStreamBytes[$id]) && $kind==='stream') {
                $meta=stream_get_meta_data($value);$pos=ftell($value);
                $this->modeStreamBytes[$id]=stream_get_contents($value);
                if (!empty($meta['seekable']) && $pos!==false) fseek($value,$pos);
            }
            return array('php_type'=>'resource','resource_type'=>$kind,'hex'=>isset($this->modeStreamBytes[$id])?bin2hex($this->modeStreamBytes[$id]):null);
        }
        if (is_array($value)) {
            $items=array();foreach ($value as $key=>$v) $items[]=array('key_type'=>gettype($key),'key'=>$key,'value'=>$this->modeEncode($v));
            return array('php_type'=>'array','items'=>$items);
        }
        if (is_object($value)) {
            if ($value instanceof \PDO || $value instanceof \PDOStatement) return array('php_type'=>'object','class'=>get_class($value));
            if (method_exists($value,'toArray')) $data=$value->toArray();
            elseif ($value instanceof \Traversable) $data=iterator_to_array($value);
            else $data=get_object_vars($value);
            return array('php_type'=>'object','class'=>get_class($value),'value'=>$this->modeEncode($data));
        }
        if (is_string($value)) return array('php_type'=>'string','value'=>$value,'length'=>strlen($value),'hex'=>bin2hex($value));
        return array('php_type'=>$type,'value'=>$value);
    }

    protected function modeRecord($tag,$value)
    {
        $encoded=$this->modeEncode($value);$this->modeEvidence[$tag]=$encoded;
        $this->modeComparable[$tag]=strpos($tag,'error:')===0
            ?array('reported'=>true,'category'=>isset($value['category'])?$value['category']:'other')
            :$this->modeNormalize($encoded);
        $this->log('OBSERVATION',array('tag'=>$tag,'value'=>$encoded));
        return $value;
    }

    private function modeNormalize($encoded)
    {
        if (is_array($encoded)) {
            foreach ($encoded as $key=>$value) $encoded[$key]=$this->modeNormalize($value);
            if (isset($encoded['php_type']) && $encoded['php_type']==='string') {
                $encoded['length']=strlen($encoded['value']);$encoded['hex']=bin2hex($encoded['value']);
            }
            return $encoded;
        }
        if (is_string($encoded)) foreach ($this->modeTables as $i=>$table) {
            $encoded=str_replace($table,'<table_'.($i+1).'>',$encoded);
        }
        return $encoded;
    }

    protected function modeCall($tag,$operation)
    {
        $this->modeModelNameDiagnostic($tag,'before',$operation);
        try {
            $value=call_user_func($operation);
            $this->modeModelNameDiagnostic($tag,'after',$operation,$value);
            $this->modeRecord('api:'.$tag,$value);
            $this->modeDiagnostics($tag);
            return $value;
        } catch (\Exception $e) {
            $this->modeModelNameDiagnostic($tag,'error',$operation);
            $this->modeRecord('error:'.$tag,array('class'=>get_class($e),'category'=>$this->modeErrorCategory($e),'code'=>$e->getCode(),'message'=>$e->getMessage()));
            $this->modeDiagnostics($tag);throw $e;
        } catch (\Throwable $e) {
            $this->modeModelNameDiagnostic($tag,'error',$operation);
            $this->modeRecord('error:'.$tag,array('class'=>get_class($e),'category'=>$this->modeErrorCategory($e),'code'=>$e->getCode(),'message'=>$e->getMessage()));
            $this->modeDiagnostics($tag);throw $e;
        }
    }

    private function modeModelNameDiagnostic($tag,$phase,$operation,$returned=null)
    {
        if ($this->framework()!=='thinkorm4' || $this->mode()!=='oracle' || !getenv('KS_TEST_ORACLE_PDO_CASE')) return;
        try {
            $objects=array();
            if ($operation instanceof \Closure) $objects=(new \ReflectionFunction($operation))->getStaticVariables();
            if ($returned instanceof \think\Model) $objects['returned_model']=$returned;
            foreach ($objects as $name=>$model) {
                if (!$model instanceof \think\Model) continue;
                $data=$model->getData();$pk=$model->getPk();
                // 不调用getKey/get等getter，避免诊断预热元数据或写入模型取值缓存。
                $hasKey=is_string($pk) && array_key_exists($pk,$data);
                $this->log('MODEL_NAME_POLICY',array('tag'=>$tag,'phase'=>$phase,'variable'=>$name,'class'=>get_class($model),
                    'pk'=>$pk,'has_raw_key'=>$hasKey,'raw_key'=>$hasKey?$data[$pk]:null,'data_keys'=>array_keys($data)));
            }
        } catch (\Throwable $e) { $this->log('MODEL_NAME_DIAGNOSTIC_ERROR',array('tag'=>$tag,'message'=>$e->getMessage())); }
    }

    private function modeErrorCategory($error)
    {
        if ($error instanceof \Error || $error instanceof \BadMethodCallException) return 'programming_error';
        if ($error instanceof \PDOException || strpos(get_class($error),'PDOException')!==false
            || preg_match('/SQLSTATE|ORA-[0-9]+/i',$error->getMessage())) return 'database_error';
        return 'other_error';
    }

    private function modeDiagnostics($tag)
    {
        try {
            $this->log('LAST_SQL',array('tag'=>$tag,'sql'=>$this->context()->getLastSql()));
            $this->log('PDO_ERROR_INFO',$this->context()->rawPDO()->errorInfo());
            $this->context()->releaseStatement();
        } catch (\Exception $e) { $this->log('DIAGNOSTIC_ERROR',$e->getMessage()); }
    }

    protected function modeRows($rows)
    {
        if (is_object($rows) && method_exists($rows,'toArray')) $rows=$rows->toArray();
        if (!is_array($rows)) return $rows;
        $out=array();
        foreach ($rows as $row) {
            if (is_object($row) && method_exists($row,'toArray')) $row=$row->toArray();
            if (!is_array($row)) { $out[]=$row;continue; }
            $next=array();foreach ($row as $key=>$value) {
                if (is_resource($value) && get_resource_type($value)==='stream') {
                    $id=(int)$value;
                    if (isset($this->modeStreamBytes[$id])) $value=$this->modeStreamBytes[$id];
                    else $value=stream_get_contents($value);
                }
                $next[is_string($key)?strtolower($key):$key]=$value;
            }
            $out[]=$next;
        }
        return $out;
    }

    private function modeCanonicalNumber($value)
    {
        $s=(string)$value;
        if (!preg_match('/^[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/D',$s)) return $s;
        $negative=isset($s[0]) && $s[0]==='-';$s=ltrim($s,'+-');
        $parts=explode('.',$s,2);$whole=ltrim($parts[0],'0');if ($whole==='') $whole='0';
        $fraction=isset($parts[1])?rtrim($parts[1],'0'):'';
        $s=$whole.($fraction===''?'':'.'.$fraction);
        return $negative && $s!=='0'?'-'.$s:$s;
    }

    protected function modeStored($table)
    {
        $sql='SELECT * FROM '.$this->context()->quoteIdentifier($table).' ORDER BY '.$this->modeQ('id');
        $rows=$this->modeRows($this->context()->observe($sql));
        foreach ($rows as &$row) foreach ($row as $key=>&$value) {
            if ($value===null) continue;
            if (in_array($key,array('id','age','score','status','group_id','user_id','parent_id','child_id'),true)) $value=$this->modeCanonicalNumber($value);
            elseif (!is_array($value) && !is_object($value)) $value=(string)$value;
        }
        unset($row,$value);
        $this->modeRecord('stored:'.$this->modeTableTag($table),$rows);
        return $rows;
    }

    /** 只用于最后一次写操作后的断言；保留已核对的独立读回结果。 */
    protected function modeVerifyFinalRows($table, callable $verify)
    {
        $verify($this->modeStored($table));
        $this->modeVerifiedFinalTables[$table]=true;
    }

    private function modeTableTag($table)
    {
        $index=array_search($table,$this->modeTables,true);
        return $index===false?'untracked_table':'table_'.($index+1);
    }

    public function modeFinalEvidence()
    {
        // 插入后读取主键抛错时，也要独立观察是否已经落库，不能只看接口异常。
        $errors=array();
        foreach ($this->modeTables as $table) {
            if (isset($this->modeVerifiedFinalTables[$table])) continue;
            try { $this->modeStored($table); }
            catch (\Exception $e) {
                $errors[]=$e->getMessage();
                $this->log('FINAL_OBSERVER_ERROR',array('table'=>$table,'error'=>$e->getMessage()));
            }
        }
        if ($errors) throw new \RuntimeException('独立存值观察未完成：'.implode('; ',$errors));
    }

    public function modeObservations() { return $this->modeEvidence; }
    public function modeComparableObservations() { return $this->modeComparable; }

    public function modeSourceFacts($includeFieldMetadata = true)
    {
        $c=$this->context();$pdo=$c->rawPDO();$facts=array('variant'=>Bootstrap::sourceVariant(),
            'backend'=>$this->backend(),'driver'=>$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME),'classes'=>array());
        $classes=array(get_class($c->driver()),$this->framework()==='thinkphp3.2.5'?'Think\\Model':'think\\Model');
        if ($this->framework()==='thinkorm4') $classes[]='think\\db\\PDOConnection';
        foreach ($classes as $class) {
            $reflection=new \ReflectionClass($class);$file=$reflection->getFileName();
            $facts['classes'][]=array('class'=>$class,'file'=>$file,'sha256'=>hash_file('sha256',$file));
        }
        if (Bootstrap::sourceVariant()==='adapted') {
            $entry=$this->framework()==='thinkphp3.2.5'?'Think\\Db\\Driver\\Kingbase':'think\\db\\connector\\Kingbase';
            $facts['adapter_entry_available']=class_exists($entry);
            if ($facts['adapter_entry_available']) $facts['adapter_entry_file']=(new \ReflectionClass($entry))->getFileName();
        }
        try { $facts['server_version']=$pdo->getAttribute(\PDO::ATTR_SERVER_VERSION); } catch (\Exception $e) {}
        if ($this->framework()==='thinkorm4' && $this->mode()==='oracle' && getenv('KS_TEST_ORACLE_PDO_CASE')) {
            $facts['oracle_name_policy']=array('requested_case'=>getenv('KS_TEST_ORACLE_PDO_CASE'),
                'actual_pdo_case'=>$pdo->getAttribute(\PDO::ATTR_CASE));
            if ($this->backend()==='kingbase') {
                $facts['oracle_name_policy']['requested_upper_colname']=getenv('KS_TEST_ORACLE_UPPER_COLNAME');
                $facts['oracle_name_policy']['actual_upper_colname']=$pdo->query("SELECT current_setting('enable_upper_colname', true)")->fetchColumn();
            }
            if ($includeFieldMetadata && $this->modeTables) {
                try {
                    $fields=$c->getFields($this->modeTables[0]);
                    $facts['oracle_name_policy']['metadata_keys']=array_keys($fields);
                    $facts['oracle_name_policy']['metadata_name_values']=array_map(function($field) { return $field['name']; },array_values($fields));
                } catch (\Throwable $e) { $facts['oracle_name_policy']['metadata_diagnostic_error']=$e->getMessage(); }
            }
        }
        $this->log('SOURCE_AND_CONNECTION',$facts);
        return $facts;
    }
}
