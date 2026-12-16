<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor\Tests;

use Mvpdoers\ComposerMonitor\DatabaseProbe;
use Mvpdoers\ComposerMonitor\Environment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatabaseProbeTest extends TestCase
{
    public function test_no_database_url_means_no_database(): void
    {
        self::assertNull(DatabaseProbe::detect(new Environment([])));
    }

    public function test_unsupported_scheme_is_ignored(): void
    {
        self::assertNull(DatabaseProbe::detect(new Environment(['DATABASE_URL' => 'redis://localhost'])));
    }

    public function test_reads_type_and_declared_version_without_connecting(): void
    {
        $env = new Environment(['DATABASE_URL' => 'mysql://app:tajne@baza.wewnetrzna:3306/sklep?serverVersion=8.4&charset=utf8mb4', 'MVPDOERS_MONITOR_DB_CONNECT' => '0']);

        $database = DatabaseProbe::detect($env);

        self::assertSame(['type' => 'mysql', 'version' => '8.4'], $database);
        self::assertStringNotContainsString('tajne', json_encode($database, \JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('baza.wewnetrzna', json_encode($database, \JSON_THROW_ON_ERROR));
    }

    public function test_unreachable_database_falls_back_to_declared_version(): void
    {
        $env = new Environment(['DATABASE_URL' => 'postgresql://u:p@127.0.0.1:1/app?serverVersion=16']);

        self::assertSame(['type' => 'postgresql', 'version' => '16'], DatabaseProbe::detect($env));
    }

    public function test_unreachable_database_without_declared_version_has_null_version(): void
    {
        $env = new Environment(['DATABASE_URL' => 'mysql://u:p@127.0.0.1:1/app']);

        self::assertSame(['type' => 'mysql', 'version' => null], DatabaseProbe::detect($env));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function versions(): iterable
    {
        yield 'mysql' => ['8.4.2', '8.4.2'];
        yield 'mariadb z prefiksem replikacji' => ['5.5.5-10.11.6-MariaDB-1:10.11.6+maria~deb12', '10.11.6'];
        yield 'postgres' => ['16.4 (Debian 16.4-1.pgdg120+1)', '16.4'];
        yield 'śmieci' => ['brak', null];
    }

    #[DataProvider('versions')]
    public function test_cleans_server_version(string $raw, ?string $expected): void
    {
        self::assertSame($expected, DatabaseProbe::cleanVersion($raw));
    }

    #[DataProvider('schemes')]
    public function test_maps_schemes(string $scheme, ?string $type): void
    {
        self::assertSame($type, DatabaseProbe::type($scheme));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function schemes(): iterable
    {
        yield 'mysql' => ['mysql', 'mysql'];
        yield 'doctrine pdo-mysql' => ['pdo-mysql', 'mysql'];
        yield 'mariadb' => ['mariadb', 'mariadb'];
        yield 'postgres' => ['postgres', 'postgresql'];
        yield 'sqlite' => ['sqlite', 'sqlite'];
        yield 'nieznany' => ['mongodb', null];
    }
}
