<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor;

/**
 * Składa treść raportu (kontrakt schematu 1, patrz README). Czysta funkcja bez dostępu do Composera, bazy i sieci,
 * żeby dało się ją testować; dane zbiera Plugin.
 */
final class ReportBuilder
{
    public const int SCHEMA = 1;

    /**
     * @param list<array{name: string, version: string|null, dev: bool}> $packages
     * @param array<string, string|null>                                 $extensions nazwa => wersja
     * @param array{type: string|null, version: string|null}|null        $database
     *
     * @return array<string, mixed>
     */
    public static function build(
        string $trigger,
        \DateTimeImmutable $at,
        ?string $composerVersion,
        string $phpVersion,
        string $sapi,
        string $os,
        array $extensions,
        ?array $database,
        ?string $rootName,
        ?string $rootVersion,
        array $packages,
    ): array {
        ksort($extensions);
        usort($packages, static fn (array $a, array $b): int => $a['name'] <=> $b['name']);

        return [
            'schema' => self::SCHEMA,
            'generated_at' => $at->format(\DATE_ATOM),
            'trigger' => $trigger,
            'composer' => ['version' => $composerVersion],
            'php' => ['version' => $phpVersion, 'sapi' => $sapi, 'os' => $os, 'extensions' => $extensions],
            'database' => null === $database ? null : ['type' => $database['type'], 'version' => $database['version']],
            'root' => ['name' => $rootName, 'version' => $rootVersion],
            'packages' => array_values($packages),
        ];
    }
}
