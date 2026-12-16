<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor;

/**
 * Wysyła raport do aplikacji Monitor: POST JSON z nagłówkiem Authorization: Bearer <token>. Samodzielne, bez
 * zależności (strumienie PHP, weryfikacja certyfikatu włączona), z krótkim limitem czasu.
 */
final class Reporter
{
    private const int TIMEOUT = 8;

    /**
     * @param array<string, mixed> $report
     *
     * @return array{ok: bool, message: string}
     */
    public static function send(string $url, string $token, array $report): array
    {
        if (1 !== preg_match('#^https?://#i', $url)) {
            return ['ok' => false, 'message' => 'MVPDOERS_MONITOR_REPORT_URL musi być adresem http(s).'];
        }
        if (str_starts_with(strtolower($url), 'http://') && !self::isLocal($url)) {
            return ['ok' => false, 'message' => 'Raport zawiera listę paczek, więc wysyłamy go tylko przez HTTPS (http jest dozwolone tylko dla localhost).'];
        }

        $body = json_encode($report, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PARTIAL_OUTPUT_ON_ERROR);
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $token,
                'User-Agent: mvpdoers-composer-monitor/1',
            ]),
            'content' => $body,
            'timeout' => self::TIMEOUT,
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);

        $headers = [];
        set_error_handler(static fn (): bool => true);
        try {
            $response = file_get_contents($url, false, $context);
            $headers = $http_response_header ?? [];
        } finally {
            restore_error_handler();
        }

        $status = self::status($headers);
        if (false === $response || null === $status) {
            return ['ok' => false, 'message' => 'Nie udało się połączyć z aplikacją Monitor.'];
        }

        return match (true) {
            $status >= 200 && $status < 300 => ['ok' => true, 'message' => 'Raport wysłany do Monitora.'],
            401 === $status => ['ok' => false, 'message' => 'Monitor odrzucił token (HTTP 401): sprawdź MVPDOERS_MONITOR_TOKEN.'],
            403 === $status => ['ok' => false, 'message' => 'Monitor nie przyjmuje raportów dla tego projektu (HTTP 403, projekt zarchiwizowany?).'],
            default => ['ok' => false, 'message' => \sprintf('Monitor odpowiedział błędem HTTP %d.', $status)],
        };
    }

    /**
     * @param list<string> $headers
     */
    private static function status(array $headers): ?int
    {
        foreach (array_reverse($headers) as $header) {
            if (1 === preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches)) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    private static function isLocal(string $url): bool
    {
        $host = strtolower((string) parse_url($url, \PHP_URL_HOST));

        return \in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.test');
    }
}
