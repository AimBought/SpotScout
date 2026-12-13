# AGENTS.md

## Cel projektu
SpotScout – platforma dla fotografów i filmowców do odkrywania lokacji. Prosta aplikacja oparta na wzorcu MVC w PHP 8.3 uruchamiana przez Docker Compose.

## Struktura
- `public/index.php` – Front Controller, punkt wejścia aplikacji i rejestracja tras.
- `public/views/` – responsywne szablony widoków HTML (Mobile-First), części wspólne w `public/views/partials/`,
  szablon e-maili w `public/views/emails/` (style w atrybutach, bo programy pocztowe pomijają arkusze).
- `public/css/` – arkusze stylów oparte na zmiennych CSS (`tokens.css`), Flexbox i Grid.
- `public/js/` – skrypty stron (moduły ES), części wspólne w `public/js/modules/`.
- `src/Routing.php` – dopasowanie tras i uruchamianie kontrolerów.
- `config.php` i `src/Environment.php` – konfiguracja ze zmiennych środowiskowych i plików z hasłami.
- `docker-compose.yaml` – usługi wspólne. `docker-compose.override.yaml` – środowisko lokalne (dołączane automatycznie),
  `docker-compose.prod.yaml` – produkcja.
- `src/` – kod PHP według PSR-4: katalog odpowiada przestrzeni nazw (`src/Controller/` to `App\Controller`).
  - `src/Controller/` – kontrolery dziedziczące po `AppController`.
  - `src/Service/` – logika aplikacji (sesja, moderacja, zapis plików, poczta).
  - `src/Repository/` – dostęp do bazy danych (interfejs i implementacja PDO).
  - `src/I18n/` – tłumaczenia: wybór języka (`Locale`), teksty z katalogu (`Translator`) i komunikaty do przetłumaczenia (`Message`).
  - `src/Model/`, `src/DTO/`, `src/Exception/`, `src/View/` – modele, obiekty danych, wyjątki i pomocnicy widoków.
- `translations/` – katalogi tekstów interfejsu: `pl.php` (język domyślny) i `en.php`, te same klucze w obu.
- `tests/` – testy jednostkowe PHPUnit (`App\Tests`): `tests/Unit/` odpowiada katalogom w `src/`, pomocnicy w `tests/Support/`.
- `bin/` – skrypty CLI, w tym kontrola jakości kodu i zadanie cykliczne `cleanup.php`.
- `docker/cron/` – start usługi `scheduler` (crond uruchamia `bin/cleanup.php` według `CLEANUP_SCHEDULE`).
- `docs/` – dokumentacja szczegółowa w plikach Markdown, do których odsyła README, oraz zrzuty ekranu.

## Zasady pracy
- Zachowuj `declare(strict_types=1)` we wszystkich nowych plikach PHP.
- Używaj czystego PHP. Nie dodawaj zewnętrznych frameworków ani zależności bez wyraźnej zgody.
  Jedyna biblioteka w kodzie aplikacji to PHPMailer, używany tylko w `src/Service/SmtpMailTransport.php`.
- E-mail dodawaj jako metodę `MailerInterface` i `MailService`. Błąd wysyłki (`RuntimeException`) nie może przerwać
  zapisu, po którym wiadomość jest wysyłana: zapisz go w logu i pokaż użytkownikowi komunikat.
- Kontroler pobiera i przygotowuje dane, a widok odpowiada wyłącznie za warstwę prezentacji (HTML/CSS).
- Zmienne wyświetlane w szablonach HTML zawsze zabezpieczaj przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Nie wpisuj tekstów interfejsu w kontrolerach, widokach ani skryptach. Dodaj klucz do obu katalogów w `translations/`
  i pobierz tekst przez `Lang::text()` (widok), `$this->text()` (kontroler) albo `t()` z `public/js/modules/i18n.js`.
- Wprowadzaj małe, iteracyjne zmiany. Nie modyfikuj plików niezwiązanych z bieżącym zadaniem.
- Zmiana logiki backendu wymaga testu jednostkowego z przypadkiem poprawnym i błędnym. Testy nie łączą się z bazą
  ani siecią: zależności zastępują atrapy interfejsów (`createStub`, `createMock`).

## Uruchamianie i weryfikacja
- Start środowiska: `docker compose up --build -d` (wymaga pliku `.env`, wzór: `.env.example`)
- Aplikacja dostępna pod adresem: `http://localhost:8080`
- Aktualizacja mapy klas: `docker compose exec php composer dump-autoload`
- Instalacja pakietów (PHPMailer, PHPUnit) po pobraniu zmian: `docker compose exec php composer install`
- E-maile z lokalnej aplikacji trafiają do Mailpit: `http://localhost:8025`. Serwer pocztowy ustawiają zmienne `MAIL_*`.
- Testy jednostkowe: `docker compose exec php composer test`
- Zadanie cykliczne (czyszczenie): podgląd bez zmian `docker compose exec php php bin/cleanup.php --dry-run`,
  uruchomienie `docker compose exec -u www-data php php bin/cleanup.php`, log `docker compose logs scheduler`.
  Nie uruchamiaj czyszczenia bez `--dry-run` na danych użytkownika bez jego zgody.
- Po dodaniu nowej trasy sprawdź poprawny adres docelowy oraz odpowiedź 404 dla nieistniejącego adresu.
- Formatowanie PHP (PSR-12): `docker run --rm -v "${PWD}:/code" -w /code ghcr.io/php-cs-fixer/php-cs-fixer:3.95-php8.3 check`
- Czytelność kodu (długość linii i funkcji, białe znaki): `docker compose exec php php bin/check-code-style.php`
- Powtórzenia kodu: `docker compose exec php php bin/check-duplicates.php`
- Tłumaczenia (kompletność katalogów, użycie kluczy, brak tekstów na sztywno): `docker compose exec php php bin/check-translations.php`
- Przed zakończeniem pracy pokaż `git diff` i podsumuj zmienione pliki.

## Bezpieczeństwo
- Nie odczytuj ani nie commituj plików `.env` zawierających sekrety.
- Nie wpisuj haseł, tokenów ani kluczy w kodzie ani plikach Compose, także jako wartości domyślnych. Hasło w Compose
  zapisuj jako `${NAZWA:?komunikat}`, a w `config.php` czytaj przez `Environment::secret()` (obsługuje też `NAZWA_FILE`).
- Nową zmienną dodaj do `.env.example` (hasło jako `zmien_to_haslo`), plików Compose i tabeli zmiennych w README.
- Plik od użytkownika zapisuj tylko przez `ImageStorageInterface`: reguły (rozmiar, typ MIME, rozszerzenie, wymiary)
  są w `src/Service/ImageFileValidator.php`, plik trafia do `public/uploads/`, a do bazy wyłącznie jego ścieżka.
- Nie wykonuj destrukcyjnych poleceń w terminalu bez potwierdzenia przez użytkownika.
- Nie zmieniaj automatycznie wygenerowanych plików w katalogu `vendor/`.