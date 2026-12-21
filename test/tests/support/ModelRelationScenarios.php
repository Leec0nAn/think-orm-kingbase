<?php
namespace KingbaseTestSuite\Support;

/** Oracle 和 SQL Server 原框架关联场景共用测试数据和核对步骤；各模式仍各自定义模型及查询。 */
trait ModelRelationScenarios
{
    protected function createRelationPivotFixture($suffix, $columns)
    {
        $table = $this->modeCreateTable($suffix, $columns);
        $this->modeSeed($table, array(
            array('id' => 1, 'parent_id' => 1, 'role_id' => 10, 'active' => 1),
            array('id' => 2, 'parent_id' => 1, 'role_id' => 12, 'active' => 0),
            array('id' => 3, 'parent_id' => 2, 'role_id' => 11, 'active' => 1),
        ));
        return $table;
    }

    protected function createRelationTreeFixture($suffix, $columns = null)
    {
        $table = $this->modeCreateTable($suffix, $columns);
        $this->modeSeed($table, array(
            array('id' => 1, 'name' => 'root', 'group_id' => 0),
            array('id' => 2, 'name' => 'branch-a', 'group_id' => 1),
            array('id' => 3, 'name' => 'branch-b', 'group_id' => 1),
            array('id' => 4, 'name' => 'leaf-a', 'group_id' => 2),
            array('id' => 5, 'name' => 'leaf-b', 'group_id' => 2),
        ));
        return $table;
    }

    protected function verifyRolesByParent(callable $readRoles, array $firstNames = array(), $sortIds = false)
    {
        foreach (array(1 => array(10, 12), 2 => array(11)) as $parentId => $expectedIds) {
            $firstName = isset($firstNames[$parentId]) ? $firstNames[$parentId] : null;
            $this->assertSelectedRoles($readRoles($parentId), $expectedIds, $firstName, $sortIds);
        }
    }

    protected function assertSelectedRoles($rows, array $expectedIds, $firstName = null, $sortIds = false)
    {
        $ids = $this->ids($rows);
        if ($sortIds) {
            sort($ids);
        }
        $this->assertSame($expectedIds, $ids);
        if ($firstName !== null) {
            $this->assertSame($firstName, $rows[0]['name']);
        }
    }

    protected function assertFirstLevelProfiles(array $rows, callable $readProfile = null)
    {
        $this->assertSame(array(1, 2, 3), $this->ids($rows));
        $first = $readProfile === null ? $rows[0]['profile'] : $readProfile($rows[0]['profile']);
        $second = $readProfile === null ? $rows[1]['profile'] : $readProfile($rows[1]['profile']);
        $this->assertSame('profile-a', $first['name']);
        $this->assertSame('profile-b', $second['name']);
        $this->assertTrue(empty($rows[2]['profile']));
    }
}
