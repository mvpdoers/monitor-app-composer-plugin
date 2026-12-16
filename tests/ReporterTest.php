<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor\Tests;

use Mvpdoers\ComposerMonitor\Reporter;
use PHPUnit\Framework\TestCase;

final class ReporterTest extends TestCase
{
    public function test_refuses_non_http_urls(): void
    {
        $result = Reporter::send('ftp://monitor.test/api', 'mon_x', []);

        self::assertFalse($result['ok']);
    }

    public function test_refuses_plain_http_for_remote_hosts(): void
    {
        $result = Reporter::send('http://monitor.firma.pl/monitor/api/reports', 'mon_x', []);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('HTTPS', $result['message']);
    }

    public function test_reports_connection_failure_without_throwing(): void
    {
        $result = Reporter::send('http://127.0.0.1:1/monitor/api/reports', 'mon_x', ['schema' => 1]);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('połączyć', $result['message']);
    }
}
