# Docker

[← README](../README.md) · Wymagania, szybki start, usługi, porty i przydatne polecenia opisuje sekcja [Uruchomienie przez Docker](../README.md#uruchomienie-przez-docker) w README.

- [Sieć kontenerów](#sieć-kontenerów)
- [Wolumeny i trwałość danych](#wolumeny-i-trwałość-danych)
- [Inicjalizacja bazy danych](#inicjalizacja-bazy-danych)
- [Połączenie pgAdmin z bazą](#połączenie-pgadmin-z-bazą)
- [Rozwiązywanie problemów](#rozwiązywanie-problemów)

## Sieć kontenerów

Wszystkie usługi należą do sieci `pg-network` i łączą się po nazwach usług, a nie przez `localhost`:

```mermaid
flowchart LR
    browser([Przeglądarka]) -->|"https://localhost:8443"| server
    subgraph pg-network
        server["server<br/>nginx"] -->|"php:9000 (FastCGI)"| php["php<br/>PHP-FPM 8.3"]
        php -->|"db:5432"| db[("db<br/>PostgreSQL 16")]
        php -->|"mailpit:1025 (SMTP)"| mailpit["mailpit"]
        scheduler["scheduler<br/>crond"] -->|"db:5432"| db
        pgadmin["pgadmin-wdpai"] -->|"db:5432"| db
    end
```

Kod aplikacji jest podmontowany z katalogu projektu (`.:/app`), więc zmiany w plikach PHP, widokach, CSS i JS widać od razu, bez przebudowy obrazu.

## Wolumeny i trwałość danych

| Wolumen | Gdzie jest montowany | Zawartość |
|---|---|---|
| `pg-data` | `db:/var/lib/postgresql/data` | Dane PostgreSQL |
| `uploads` | `php:/app/public/uploads` i `scheduler:/app/public/uploads` (zapis), `server:/app/public/uploads` (odczyt) | Zdjęcia spotów (`spots/`) i awatary (`avatars/`) |
| `php-vendor` | `php:/app/vendor`, `scheduler:/app/vendor` | Pakiety z `composer.lock` (PHPMailer, PHPUnit) i autoloader Composera |
| `tls-certs` | `server:/etc/nginx/certs` | Certyfikat HTTPS i jego klucz, utworzone przy pierwszym starcie (nie ma ich w repozytorium) |

Przy każdym starcie kontener `php` tworzy katalogi `uploads/spots` i `uploads/avatars` i ustawia ich właściciela na `www-data`. Dzięki temu upload działa także na Linuksie, gdzie podmontowane pliki projektu należą do użytkownika hosta.

- `docker compose down` zatrzymuje i usuwa kontenery, ale **dane zostają** w wolumenach.
- `docker compose down -v` usuwa także wolumeny, czyli **bazę i wszystkie przesłane zdjęcia**. Używaj go tylko wtedy, gdy chcesz zacząć od zera.

## Inicjalizacja bazy danych

Przy pierwszym uruchomieniu, gdy wolumen `pg-data` jest pusty, PostgreSQL wykonuje w kolejności alfabetycznej pliki z katalogu [database/](../database):

- migracje `01-…` – `27-…`, które tworzą schemat (migracja 23 dodaje [widok i wyzwalacz](baza-danych.md#widoki-wyzwalacze-funkcje-i-transakcje), 24 zmienia [akcje kluczy obcych zgłoszeń](baza-danych.md#akcje-na-referencjach), 25 dodaje tabelę [limitu prób logowania](bezpieczenstwo.md#limit-prób-logowania-i-dziennik), 26 zapisuje [powiadomienia jako klucz tłumaczenia](tlumaczenia.md#powiadomienia-w-języku-czytającego), a 27 dodaje historię [zadania cyklicznego](../README.md#zadanie-cykliczne-cron));
- `demo-data.sql`, który dodaje [dane demonstracyjne](../README.md#import-bazy-i-dane-demonstracyjne): konta wszystkich ról, spoty, zgłoszenia i powiadomienia.

Przy kolejnych startach skrypty nie są wykonywane ponownie. Aby odtworzyć bazę od zera, uruchom `docker compose down -v`, a potem `docker compose up -d`.

Po pobraniu nowych migracji zaktualizujesz istniejącą bazę bez utraty danych. Uruchom w kolejności numerów te migracje, których baza jeszcze nie ma. Przykład dla bazy, która ma migracje do 16 włącznie (polecenie działa w PowerShell i w bashu):

```bash
docker compose exec db sh -c 'cd /docker-entrypoint-initdb.d && for f in 17-*.sql 18-*.sql 19-*.sql 20-*.sql 21-*.sql 22-*.sql 23-*.sql 24-*.sql 25-*.sql 26-*.sql 27-*.sql; do psql -v ON_ERROR_STOP=1 -q -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f "$f" || exit 1; done'
```

Każda migracja jest idempotentna, więc przypadkowe ponowne uruchomienie już wykonanej niczego nie psuje. Nie uruchamiaj natomiast od nowa wszystkich migracji od 01 na bazie, która nie ma jeszcze migracji 17. Migracja 16 skopiowałaby wtedy ponownie kategorie ze starej kolumny `spots.category` i przywróciła kategorie usunięte później ze spotów.

Pojedynczą migrację uruchomisz tak (przykład dla migracji 25):

```bash
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/25-login-attempts.sql'
```

Migracja 19 sprawdza przed zmianą, czy w bazie nie ma nazw użytkowników różniących się tylko wielkością liter. Jeśli są, zatrzymuje się z komunikatem i zapytaniem, które je wyświetla.

## Połączenie pgAdmin z bazą

1. Otwórz http://localhost:5050 i zaloguj się danymi z `PGADMIN_DEFAULT_EMAIL` i `PGADMIN_DEFAULT_PASSWORD`.
2. Dodaj serwer (*Register → Server*). Na karcie *Connection* wpisz host `db`, port `5432`, a jako bazę, użytkownika i hasło wartości `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD`.

pgAdmin działa wewnątrz sieci Dockera, dlatego łączy się z `db:5432`, a nie z `localhost:5433`.

## Rozwiązywanie problemów

- **`port is already allocated`.** Port jest zajęty przez inny program. Zmień `APP_PORT`, `APP_HTTPS_PORT`, `POSTGRES_PORT`, `MAILPIT_PORT` lub `PGADMIN_PORT` w `.env` i uruchom ponownie `docker compose up -d`.
- **Przeglądarka ostrzega o certyfikacie.** To oczekiwane przy certyfikacie self-signed. Zaakceptuj wyjątek albo użyj zaufanego certyfikatu (patrz [HTTPS w środowisku lokalnym](bezpieczenstwo.md#https-w-środowisku-lokalnym)).
- **Po aktualizacji projektu `http://localhost:8080` nie przekierowuje na HTTPS.** Konfiguracja nginx jest w obrazie, więc trzeba go przebudować: `docker compose up --build -d`.
- **Brakuje pakietu z `composer.json`** (np. `vendor/bin/phpunit` albo `Class "PHPMailer\PHPMailer\PHPMailer" not found` w logu przy rejestracji). Katalog `vendor` leży w wolumenie `php-vendor`, który nie odświeża się przy przebudowie obrazu. Uruchom `docker compose exec php composer install`.
- **Strona 500 po pobraniu zmian, a w logu `Brak zmiennej środowiskowej …`.** Kontener działa ze starym zestawem zmiennych. Uruchom `docker compose up --build -d`.
- **`required variable POSTGRES_PASSWORD is missing a value`.** Brakuje pliku `.env` albo hasła w nim. Skopiuj `.env.example` do `.env` i ustaw hasła. Jeśli baza powstała wcześniej bez `.env`, ma dawne hasło domyślne `wdpai_password`: wpisz je w `.env`, uruchom projekt i od razu je [zmień](konfiguracja.md#zmiana-hasła-bazy).
- **Strona 500, a w logu `password authentication failed`.** Hasło w `.env` różni się od hasła, z którym powstała baza. Przywróć poprzednie albo wykonaj kroki z sekcji [Zmiana hasła bazy](konfiguracja.md#zmiana-hasła-bazy).
- **E-mail nie przychodzi.** Przyczynę podaje `docker compose logs php` (wpis „Wiadomość po rejestracji nie została wysłana”). Typowe błędy opisuje [Obsługa błędów wysyłki](poczta.md#obsługa-błędów-wysyłki).
- **pgAdmin nie odpowiada zaraz po starcie.** Przy pierwszym uruchomieniu inicjalizuje się 1–2 minuty, mimo że kontener ma już stan `running`.
- **Kontener pgAdmin kończy pracę z błędem `does not appear to be a valid email address`.** Ustaw w `PGADMIN_DEFAULT_EMAIL` zwykły adres, np. `admin@example.com`.
- **Zmiany w `database/` nie są widoczne.** Skrypty inicjalizacyjne działają tylko na pustej bazie (patrz [Inicjalizacja bazy danych](#inicjalizacja-bazy-danych)).
