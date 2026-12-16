<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor;

/**
 * Wykrywa bazę danych aplikacji z DATABASE_URL (format Doctrine: mysql://użytkownik:hasło@host:3306/baza?serverVersion=8.4).
 * Do raportu trafia tylko rodzaj bazy i wersja serwera: nigdy host, nazwa bazy, użytkownik ani hasło.
 * Wersję odczytujemy, jeśli da się połączyć (limit 2 s), a w przeciwnym razie z parametru serverVersion adresu.
 * Brak bazy albo błąd połączenia to puste pole, nigdy wyjątek.
 */
final class DatabaseProbe
{
    private const int CONNECT_TIMEOUT = 2;

    /**
     * @return array{type: string|null, version: string|null}|null
     */
    public static function detect(Environment $env): ?array
    {
        $url = $env->get('DATABASE_URL');
        if (null === $url) {
            return null;
        }

        $parts = parse_url($url);
        if (false === $parts || !isset($parts['scheme'])) {
            return null;
        }

        $type = self::type($parts['scheme']);
        if (null === $type) {
            return null;
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $declared = isset($query['serverVersion']) && \is_string($query['serverVersion']) ? self::cleanVersion($query['serverVersion']) : null;

        $version = null;
        if ($env->flag('MVPDOERS_MONITOR_DB_CONNECT', true)) {
            try {
                $version = self::serverVersion($type, $parts);
            } catch (\Throwable) {
                $version = null;
            }
        }

        return ['type' => $type, 'version' => $version ?? $declared];
    }

    public static function type(string $scheme): ?string
    {
        return match (strtolower(explode('+', $scheme)[0])) {
            'mysql', 'mysqli', 'pdo-mysql' => 'mysql',
            'mariadb' => 'mariadb',
            'postgres', 'postgresql', 'pgsql', 'pdo-pgsql' => 'postgresql',
            'sqlite', 'sqlite3', 'pdo-sqlite' => 'sqlite',
            'sqlsrv', 'mssql' => 'sqlserver',
            default => null,
        };
    }

    /**
     * Serwer MySQL/MariaDB zgłasza np. „5.5.5-10.11.6-MariaDB-1:10.11.6+maria~deb12”: bierzemy numer wersji
     * i rozpoznajemy MariaDB.
     */
    public static function cleanVersion(string $raw): ?string
    {
        $raw = trim($raw);
        if (1 === preg_match('/^5\.5\.5-(\d+\.\d+(?:\.\d+)?)/', $raw, $matches)) {
            return $matches[1];
        }

        return 1 === preg_match('/\d+(?:\.\d+){0,2}/', $raw, $matches) ? $matches[0] : null;
    }

    /**
     * @param array<string, mixed> $parts wynik parse_url()
     */
    private static function serverVersion(string $type, array $parts): ?string
    {
        if (!class_exists(\PDO::class)) {
            return null;
        }
        $drivers = \PDO::getAvailableDrivers();
        $user = isset($parts['user']) ? urldecode((string) $parts['user']) : null;
        $password = isset($parts['pass']) ? urldecode((string) $parts['pass']) : null;
        $options = [\PDO::ATTR_TIMEOUT => self::CONNECT_TIMEOUT, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION];
        $database = ltrim((string) ($parts['path'] ?? ''), '/');

        if (\in_array($type, ['mysql', 'mariadb'], true) && \in_array('mysql', $drivers, true)) {
            $dsn = \sprintf('mysql:host=%s;port=%d;dbname=%s', $parts['host'] ?? 'localhost', $parts['port'] ?? 3306, $database);
        } elseif ('postgresql' === $type && \in_array('pgsql', $drivers, true)) {
            $dsn = \sprintf('pgsql:host=%s;port=%d;dbname=%s;connect_timeout=%d', $parts['host'] ?? 'localhost', $parts['port'] ?? 5432, $database, self::CONNECT_TIMEOUT);
        } else {
            return null;
        }

        $pdo = new \PDO($dsn, $user, $password, $options);
        $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);

        return \is_string($version) ? self::cleanVersion($version) : null;
    }
}
