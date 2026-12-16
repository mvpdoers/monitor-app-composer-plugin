# mvpdoers/monitor-app-composer-plugin

Repozytorium: https://github.com/mvpdoers/monitor-app-composer-plugin

Wtyczka Composera, która po `composer install` i `composer update` wysyła do aplikacji **Monitor** (MVPdoers) raport o aplikacji PHP:

- wersja PHP, SAPI i system, wersja Composera,
- lista rozszerzeń PHP z wersjami,
- wykryta baza danych (rodzaj i wersja serwera),
- zainstalowane paczki Composera (nazwa, wersja, czy z `require-dev`),
- nazwa i wersja aplikacji (pakiet główny).

W raporcie **nie ma** haseł, zmiennych środowiskowych, hosta ani nazwy bazy, ścieżek ani kodu aplikacji.

## Instalacja

1. W aplikacji w Monitorze: projekt → „Dodaj aplikację PHP”. Po zapisaniu zobaczysz **token** (tylko raz) i gotową instrukcję.
2. W projekcie aplikacji zainstaluj wtyczkę jako **zwykłą zależność**, nie `--dev`. Wdrożenie z `composer install --no-dev` pominęłoby wtyczkę dev i raport by nie wyszedł.

   Pakiet nie jest na Packagist, więc najpierw dodaj repozytorium z GitHuba:

   ```bash
   composer config repositories.mvpdoers-monitor vcs https://github.com/mvpdoers/monitor-app-composer-plugin
   composer config allow-plugins.mvpdoers/monitor-app-composer-plugin true
   composer require mvpdoers/monitor-app-composer-plugin
   ```

3. Ustaw zmienne środowiskowe tam, gdzie działa Composer (CI, build obrazu, serwer):

   ```bash
   MVPDOERS_MONITOR_REPORT_URL=https://apps.mvpdoers.com/monitor/api/reports
   MVPDOERS_MONITOR_TOKEN=mon_...
   ```

   Adres można też dać w `composer.json` (token **nigdy** nie powinien tam trafić, bo repozytorium jest współdzielone):

   ```json
   { "extra": { "mvpdoers-monitor": { "url": "https://apps.mvpdoers.com/monitor/api/reports" } } }
   ```

Zmienne są czytane ze środowiska procesu, a w razie braku z plików `.env.local` i `.env` w katalogu, w którym uruchomiono Composera.

## Zachowanie

- Hooki `post-install-cmd` i `post-update-cmd` **nigdy nie przerywają instalacji**: brak konfiguracji, błąd sieci, odrzucony token albo awaria zbierania danych to co najwyżej ostrzeżenie.
- Bez `MVPDOERS_MONITOR_REPORT_URL` i `MVPDOERS_MONITOR_TOKEN` wtyczka milczy (komunikat widać z `-v`), więc na komputerze programisty niczego nie zmienia.
- `composer monitor:report` wysyła raport ręcznie (np. z crona na serwerze, gdzie widać prawdziwe PHP i bazę) i kończy się kodem błędu, gdy wysyłka się nie uda.
- Raport idzie tylko przez HTTPS (http tylko dla `localhost`, `*.local`, `*.test`), z limitem 8 s.

## Baza danych

Rodzaj bazy bierzemy ze schematu `DATABASE_URL` (mysql, mariadb, postgresql, sqlite). Jeśli się da, wtyczka łączy się z bazą (limit 2 s) tylko po to, żeby odczytać wersję serwera. Bez połączenia używa `serverVersion` z adresu, a bez niego wersja zostaje pusta. `MVPDOERS_MONITOR_DB_CONNECT=0` wyłącza łączenie.

**Uwaga:** `composer install` często działa w CI albo w buildzie obrazu, gdzie PHP, rozszerzenia i baza różnią się od produkcji. Raport opisuje środowisko, w którym uruchomiono Composera. Jeśli chcesz mieć dane z produkcji, uruchom `composer monitor:report` na serwerze produkcyjnym (np. po wdrożeniu albo z crona).

## Zmienne

| Zmienna | Znaczenie |
|---|---|
| `MVPDOERS_MONITOR_REPORT_URL` | adres endpointu (`…/monitor/api/reports`) |
| `MVPDOERS_MONITOR_TOKEN` | token strony z Monitora (`mon_…`) |
| `MVPDOERS_MONITOR_ENABLED=0` | wyłącza wtyczkę |
| `MVPDOERS_MONITOR_DB_CONNECT=0` | nie łącz się z bazą, tylko rodzaj (i `serverVersion`) z `DATABASE_URL` |
| `DATABASE_URL` | wykrywanie bazy (format Doctrine) |

## Kontrakt raportu (schemat 1)

`POST {MVPDOERS_MONITOR_REPORT_URL}`, `Authorization: Bearer <token>`, `Content-Type: application/json`:

```json
{
  "schema": 1,
  "generated_at": "2026-12-16T08:00:00+00:00",
  "trigger": "post-install-cmd",
  "composer": {"version": "2.8.4"},
  "php": {"version": "8.4.1", "sapi": "cli", "os": "Linux", "extensions": {"curl": "8.4.1"}},
  "database": {"type": "mysql", "version": "8.4.2"},
  "root": {"name": "firma/sklep", "version": "dev-main"},
  "packages": [{"name": "symfony/console", "version": "v7.2.0", "dev": false}]
}
```

Odpowiedzi: `200` przyjęto, `400` zły JSON, `401` brak lub zły token, `403` projekt zarchiwizowany, `413` ponad 2 MB, `422` raport bez wersji PHP lub listy paczek, `429` ponad 60 żądań na minutę z jednego adresu.

## Rozwój

```bash
composer install
vendor/bin/phpunit
```

`ReportBuilder`, `Environment`, `DatabaseProbe` i `Reporter` nie zależą od Composera i mają testy jednostkowe. `Plugin`, `Runner` i `Command\ReportCommand` łączą je z API Composera.
