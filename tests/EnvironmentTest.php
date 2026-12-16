<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor\Tests;

use Mvpdoers\ComposerMonitor\Environment;
use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function test_parses_simple_env_files(): void
    {
        $values = Environment::parse(<<<'ENV'
            # komentarz
            APP_ENV=prod
            DATABASE_URL="mysql://u:p@db:3306/app?serverVersion=8.4"
            export MVPDOERS_MONITOR_TOKEN='mon_abc'
            WITH_COMMENT=wartość # po spacji
            BROKEN LINE
            ENV);

        self::assertSame('prod', $values['APP_ENV']);
        self::assertSame('mysql://u:p@db:3306/app?serverVersion=8.4', $values['DATABASE_URL']);
        self::assertSame('mon_abc', $values['MVPDOERS_MONITOR_TOKEN']);
        self::assertSame('wartość', $values['WITH_COMMENT']);
        self::assertArrayNotHasKey('BROKEN LINE', $values);
    }

    public function test_process_environment_wins_over_files(): void
    {
        $dir = sys_get_temp_dir() . '/composer-monitor-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/.env', "MVPDOERS_MONITOR_TOKEN=z_pliku\nOTHER=1\n");
        file_put_contents($dir . '/.env.local', "OTHER=2\n");

        $env = Environment::load($dir, ['MVPDOERS_MONITOR_TOKEN' => 'z_procesu']);

        self::assertSame('z_procesu', $env->get('MVPDOERS_MONITOR_TOKEN'));
        self::assertSame('2', $env->get('OTHER'));

        unlink($dir . '/.env');
        unlink($dir . '/.env.local');
        rmdir($dir);
    }

    public function test_flag_defaults_and_false_values(): void
    {
        $env = new Environment(['A' => '0', 'B' => 'off', 'C' => '1', 'D' => '']);

        self::assertFalse($env->flag('A', true));
        self::assertFalse($env->flag('B', true));
        self::assertTrue($env->flag('C', false));
        self::assertTrue($env->flag('D', true));
        self::assertFalse($env->flag('MISSING', false));
    }
}
