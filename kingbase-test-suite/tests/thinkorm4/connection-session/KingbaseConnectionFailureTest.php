<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDOException;

class KingbaseConnectionFailureTest extends ThinkORM4TestCase
{
    public function testConnectorReportsUnreachableEndpoint(): void
    {
        $types = ['mysql' => 'kingbaseMysql', 'oracle' => 'kingbaseOracle', 'sqlserver' => 'kingbaseSqlsrv'];
        $this->assertEndpointFailure($types[$this->mode()], 'KES connection failed');
    }

    public function testProbeReportsUnreachableEndpoint(): void
    {
        $this->assertEndpointFailure('kingbase', 'KES mode detection failed');
    }

    private function assertEndpointFailure(string $type, string $phase): void
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 PDO_KDB 物理连接失败。');
        }

        // 占住环回端口但不监听：测试不依赖外部服务或固定端口。
        $bound = stream_socket_server('tcp://127.0.0.1:0', $number, $message, STREAM_SERVER_BIND);
        $this->assertTrue(is_resource($bound), '无法预留本地测试端口。');
        try {
            $address = stream_socket_get_name($bound, false);
            $this->assertTrue(is_string($address) && preg_match('/^127\.0\.0\.1:(\d+)$/D', $address, $parts) === 1);
            $port = $parts[1];
            $context = $this->context()->newContext([
                'type' => $type,
                'kingbase_mode' => $this->mode(),
                'hostname' => '127.0.0.1',
                'hostport' => $port,
                'database' => 'ks_unreachable',
                'username' => 'ks_probe',
                'password' => 'ks_probe_unused',
                'dsn' => '',
            ]);
            try {
                $exception = $this->assertThrows(PDOException::class, function () use ($context): void {
                    $context->rawPDO();
                }, '必须报告 PDO 连接失败，不能返回正常连接。');
                $expected = $phase . ' (host=127.0.0.1, port=' . $port . ', database=ks_unreachable):';
                $this->assertTrue(strpos($exception->getMessage(), $expected) === 0,
                    '连接失败应指出当前连接阶段及发生失败的目标端点。');
            } finally {
                $context->close();
            }
        } finally {
            fclose($bound);
        }
    }
}
