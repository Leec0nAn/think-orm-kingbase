<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MySqlPolymorphicAssociationTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testMorphTypeLiteral()
    {
        $context = $this->context();
        $ownerTable = $context->uniqueName('morph_owner');
        $commentTable = $context->uniqueName('morph_comment');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($ownerTable) . ' (`id` INT PRIMARY KEY, `title` VARCHAR(30))');
        $context->trackObject('TABLE', $ownerTable);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($commentTable) . ' (`id` INT PRIMARY KEY, `morphable_id` INT, `morphable_type` VARCHAR(255), `content` VARCHAR(30))');
        $context->trackObject('TABLE', $commentTable);
        $prototype = $context->makeModel($ownerTable, array('pk' => 'id', 'autoWriteTimestamp' => false));
        $baseOptions = array('db' => $prototype->getOption('db'), 'connection' => $prototype->getOption('connection'), 'pk' => 'id', 'autoWriteTimestamp' => false);
        \think\Model::maker(function ($model) use ($ownerTable, $commentTable, $baseOptions) {
            if ($model instanceof MysqlAssociationOwnerModel) $model->setOptions(array_merge($baseOptions, array('table' => $ownerTable)));
            if ($model instanceof MysqlAssociationCommentModel) $model->setOptions(array_merge($baseOptions, array('table' => $commentTable)));
        });
        $type = __NAMESPACE__ . '\\MysqlAssociationOwnerModel';
        $context->tableQuery($ownerTable)->insert(array('id' => 1, 'title' => 'owner'));
        $context->tableQuery($commentTable)->insert(array('id' => 1, 'morphable_id' => 1, 'morphable_type' => $type, 'content' => 'first'));
        $context->tableQuery($commentTable)->insert(array('id' => 2, 'morphable_id' => 1, 'morphable_type' => $type, 'content' => 'second'));
        $context->tableQuery($commentTable)->insert(array('id' => 3, 'morphable_id' => 1, 'morphable_type' => 'Other\\Model', 'content' => 'not-associated'));
        $owner = MysqlAssociationOwnerModel::withCount('comments')->find(1);
        $this->assertTrue($owner instanceof MysqlAssociationOwnerModel);
        $this->assertEquals(2, $owner->comments_count, 'withCount must match the exact class name including its backslashes');
        $stored = $context->observe('SELECT `morphable_type` FROM ' . $context->quoteIdentifier($commentTable) . ' WHERE `id`=1');
        $this->assertSame($type, $stored[0]['morphable_type']);
        $this->log('morph_class_literal', array('type' => $type, 'count' => $owner->comments_count, 'sql' => $context->getLastSql()));
    }
}

class MysqlAssociationOwnerModel extends \think\Model
{
    public function comments()
    {
        return $this->morphMany(MysqlAssociationCommentModel::class, 'morphable');
    }
}

class MysqlAssociationCommentModel extends \think\Model
{
}
