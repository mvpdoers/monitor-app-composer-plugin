<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor\Tests;

use Mvpdoers\ComposerMonitor\ReportBuilder;
use PHPUnit\Framework\TestCase;

final class ReportBuilderTest extends TestCase
{
    public function test_builds_report_of_schema_1_with_sorted_extensions_and_packages(): void
    {
        $report = ReportBuilder::build(
            'post-install-cmd',
            new \DateTimeImmutable('2026-12-16T08:00:00+00:00'),
            '2.8.4',
            '8.4.1',
            'cli',
            'Linux',
            ['mbstring' => '8.4.1', 'curl' => '8.4.1'],
            ['type' => 'mysql', 'version' => '8.4.2'],
            'firma/sklep',
            'dev-main',
            [
                ['name' => 'symfony/console', 'version' => 'v7.2.0', 'dev' => false],
                ['name' => 'doctrine/orm', 'version' => '3.3.1', 'dev' => false],
            ],
        );

        self::assertSame(1, $report['schema']);
        self::assertSame('2026-12-16T08:00:00+00:00', $report['generated_at']);
        self::assertSame(['curl', 'mbstring'], array_keys($report['php']['extensions']));
        self::assertSame(['doctrine/orm', 'symfony/console'], array_column($report['packages'], 'name'));
        self::assertSame(['type' => 'mysql', 'version' => '8.4.2'], $report['database']);
    }

    public function test_database_is_null_when_not_detected(): void
    {
        $report = ReportBuilder::build('manual', new \DateTimeImmutable(), null, '8.4.1', 'cli', 'Linux', [], null, null, null, []);

        self::assertNull($report['database']);
        self::assertSame([], $report['packages']);
    }

    public function test_report_is_valid_json_without_secrets_keys(): void
    {
        $json = json_encode(ReportBuilder::build('manual', new \DateTimeImmutable(), null, '8.4.1', 'cli', 'Linux', [], null, null, null, []), \JSON_THROW_ON_ERROR);

        self::assertStringNotContainsString('password', $json);
        self::assertStringNotContainsString('token', $json);
    }
}
