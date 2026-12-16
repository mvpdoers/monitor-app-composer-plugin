<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor;

/**
 * Zmienne środowiskowe wtyczki: najpierw środowisko procesu, potem pliki .env.local i .env projektu
 * (tylko proste linie KLUCZ=wartość; wtyczka nie wykonuje niczego z tych plików).
 */
final class Environment
{
    /**
     * @param array<string, string> $values
     */
    public function __construct(
        private readonly array $values,
    ) {
    }

    /**
     * @param array<string, string|false> $process zwykle getenv()
     */
    public static function load(string $projectDir, array $process): self
    {
        $values = [];
        foreach (['.env', '.env.local'] as $file) {
            $values = array_replace($values, self::parseFile($projectDir . '/' . $file));
        }
        foreach ($process as $key => $value) {
            if (\is_string($value)) {
                $values[$key] = $value;
            }
        }

        return new self($values);
    }

    public function get(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        return null === $value || '' === trim($value) ? null : trim($value);
    }

    public function flag(string $key, bool $default): bool
    {
        $value = $this->get($key);

        return null === $value ? $default : !\in_array(strtolower($value), ['0', 'false', 'no', 'off'], true);
    }

    /**
     * @return array<string, string>
     */
    public static function parse(string $content): array
    {
        $values = [];
        foreach (preg_split('/\R/', $content) ?: [] as $line) {
            if (1 !== preg_match('/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/', $line, $matches)) {
                continue;
            }
            $value = $matches[2];
            if (1 === preg_match('/^"(.*)"$|^\'(.*)\'$/', $value, $quoted)) {
                $value = '' !== ($quoted[1] ?? '') ? $quoted[1] : ($quoted[2] ?? '');
            } else {
                $value = trim((string) preg_replace('/\s+#.*$/', '', $value));
            }
            $values[$matches[1]] = $value;
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private static function parseFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        return self::parse((string) file_get_contents($path));
    }
}
