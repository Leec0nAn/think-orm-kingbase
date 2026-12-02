<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use think\Model;
use think\model\Pivot;

/** 交付用例复现两个官方业务场景，未声明排序时按结果内容断言。 */
class MysqlUnorderedResultsTest extends ThinkORM4TestCase
{
    protected function setUp(): void
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本组用例在金仓 MySQL 兼容模式验证。');
        }
    }

    public function testAggregate(): void
    {
        $context = $this->context();
        $table = $this->createTable('aggregate', '`id` INT PRIMARY KEY, `type` TINYINT(4) NOT NULL');
        $context->tableQuery($table)->insertAll([
            ['id' => 1, 'type' => 3],
            ['id' => 2, 'type' => 2],
            ['id' => 3, 'type' => 1],
            ['id' => 5, 'type' => 2],
            ['id' => 7, 'type' => 2],
        ]);

        $this->assertEquals(5, $context->tableQuery($table)->count());
        $this->assertEquals(3, $context->tableQuery($table)->max('type'));
        $this->assertEquals(1, $context->tableQuery($table)->min('type'));
        $this->assertEquals(2, $context->tableQuery($table)->avg('type'));
        $this->assertEquals(10, $context->tableQuery($table)->sum('type'));
        $this->assertEquals(4, $context->tableQuery($table)->where('type', '>', 1)->count());
        $this->assertEquals(6, $context->tableQuery($table)->where('type', '=', 2)->sum('type'));

        $this->assertGroups([
            ['type' => 1, 'count' => 1],
            ['type' => 2, 'count' => 3],
            ['type' => 3, 'count' => 1],
        ], $context->tableQuery($table)->group('type')->column('type,COUNT(*) as count'));
        $this->assertGroups([
            ['type' => 2, 'count' => 3],
        ], $context->tableQuery($table)->group('type')->having('COUNT(*) > 1')->column('type,COUNT(*) as count'));
        $this->assertGroups([
            ['type' => 2, 'count' => 3, 'max_id' => 7],
            ['type' => 3, 'count' => 1, 'max_id' => 1],
        ], $context->tableQuery($table)->where('type', '>', 1)->group('type')->having('COUNT(*) >= 1')
            ->column('type,COUNT(*) as count,MAX(id) as max_id'));
    }

    public function testHasAndHasWhere(): void
    {
        $context = $this->context();
        $studentTable = $this->createTable('student', '`id` INT AUTO_INCREMENT PRIMARY KEY, '
            . '`name` VARCHAR(30) NOT NULL, `email` VARCHAR(60) NOT NULL, `create_time` DATETIME NULL');
        $courseTable = $this->createTable('course', '`id` INT AUTO_INCREMENT PRIMARY KEY, '
            . '`title` VARCHAR(40) NOT NULL, `credit` INT NOT NULL, `create_time` DATETIME NULL');
        $pivotTable = $this->createTable('student_course', '`id` INT AUTO_INCREMENT PRIMARY KEY, '
            . '`student_id` INT NOT NULL, `course_id` INT NOT NULL, `score` DECIMAL(5,2) NULL, `create_time` DATETIME NULL');
        UnorderedStudent::$fixtureOptions = $context->modelOptions($studentTable, ['pk' => 'id', 'autoWriteTimestamp' => true]);
        UnorderedCourse::$fixtureOptions = $context->modelOptions($courseTable, ['pk' => 'id', 'autoWriteTimestamp' => true]);
        UnorderedStudentCourse::$fixtureOptions = $context->modelOptions($pivotTable, ['pk' => 'id']);

        $student1 = UnorderedStudent::create(['name' => 'student1', 'email' => 'student1@example.com']);
        $student2 = UnorderedStudent::create(['name' => 'student2', 'email' => 'student2@example.com']);
        $course1 = UnorderedCourse::create(['title' => 'Math', 'credit' => 3]);
        $course2 = UnorderedCourse::create(['title' => 'English', 'credit' => 2]);
        $course3 = UnorderedCourse::create(['title' => 'Physics', 'credit' => 4]);
        $student1->courses()->attach($course1->id, ['score' => 85.5]);
        $student1->courses()->attach($course2->id, ['score' => 92.0]);
        $student2->courses()->attach($course2->id, ['score' => 88.5]);
        $student2->courses()->attach($course3->id, ['score' => 90.0]);

        $this->assertStudents(['student1', 'student2'], UnorderedStudent::has('courses')->select());

        $student = UnorderedStudent::find($student1->id);
        $student->courses()->attach([$course3->id], ['score' => 98.0]);
        $this->assertStudents(['student1'], UnorderedStudent::has('courses', '>=', 3)->select());
        $this->assertStudents(['student1', 'student2'], UnorderedStudent::hasWhere('courses', ['title' => 'English'])->select());
        $this->assertStudents(['student1'], UnorderedStudent::hasWhere('courses', ['pivot.score' => 92.0])->select());
        $this->assertStudents(['student1'], UnorderedStudent::hasWhere('courses', function ($query) {
            $query->where('credit', '>', 2)->where('pivot.score', '>=', 95);
        })->select());
        $this->assertStudents(['student1'], UnorderedStudent::hasWhere('courses', ['credit' => 2])
            ->where('name', 'like', '%1%')->select());
    }

    private function createTable(string $suffix, string $columns): string
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    private function assertGroups(array $expected, array $rows): void
    {
        $this->assertCount(count($expected), $rows, '分组行数');
        foreach ($rows as $row) {
            $this->assertEquals([], array_diff_key($row, $expected[0]), '分组不应包含额外列');
            $this->assertEquals([], array_diff_key($expected[0], $row), '分组不应缺列');
        }
        // 排序整个结果而非以 type 覆盖同名组，重复、丢行或值变化仍会失败。
        usort($rows, static function (array $left, array $right): int {
            return $left['type'] <=> $right['type'];
        });
        $this->assertEquals($expected, $rows, '各组聚合值（不要求返回顺序）');
    }

    private function assertStudents(array $expectedNames, $students): void
    {
        $this->assertCount(count($expectedNames), $students, '学生数量');
        $names = $students->column('name');
        sort($names, SORT_STRING);
        $this->assertSame($expectedNames, $names, '命中的学生（不要求返回顺序）');
    }
}

class UnorderedStudent extends Model
{
    public static array $fixtureOptions = [];

    protected function getOptions(): array
    {
        return self::$fixtureOptions;
    }

    public function courses()
    {
        return $this->belongsToMany(UnorderedCourse::class, UnorderedStudentCourse::class, 'course_id', 'student_id');
    }
}

class UnorderedCourse extends Model
{
    public static array $fixtureOptions = [];

    protected function getOptions(): array
    {
        return self::$fixtureOptions;
    }
}

class UnorderedStudentCourse extends Pivot
{
    public static array $fixtureOptions = [];

    protected function getOptions(): array
    {
        return self::$fixtureOptions;
    }
}
