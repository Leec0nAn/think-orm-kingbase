<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer;
\KingbaseTestSuite\Support\Bootstrap::loadFramework('thinkorm4');

/** 模型配置从当前被测连接取得，不固定为原生或金仓。 */
class EventModel extends \think\Model
{
    public static array $caseOptions=[];
    public static array $events=[];
    protected function getOptions(): array { return self::$caseOptions; }
    public function onBeforeInsert($model) { self::$events[]='before_insert'; $model->name='before_'.$model->name; }
    public function onAfterInsert($model) { self::$events[]='after_insert'; }
    public function onBeforeUpdate($model) { self::$events[]='before_update'; $model->name='before_'.$model->name; }
    public function onAfterUpdate($model) { self::$events[]='after_update'; }
}

class RelationModel extends \think\Model
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
    public function profile() { return $this->hasOne(ProfileModel::class,'group_id','id'); }
}

class ProfileModel extends \think\Model
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
}

