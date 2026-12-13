# Architektura i kod PHP

[← README](../README.md) · Warstwy, kierunek zależności i przepływ żądania opisuje sekcja [Architektura](../README.md#architektura) w README.

- [Obiektowość i interfejsy](#obiektowość-i-interfejsy)
- [Struktura katalogów](#struktura-katalogów)
- [Szablony widoków i HTML](#szablony-widoków-i-html)
- [PHP w projekcie](#php-w-projekcie)

## Obiektowość i interfejsy

Kontrolery i serwisy współpracują przez interfejsy. Implementację wybiera tylko `public/index.php`, więc zamiana bazy, sposobu wysyłki poczty czy miejsca przechowywania zdjęć (np. chmura przy wdrożeniu) nie wymaga zmian w kontrolerach. W testach można też podstawić implementację bez bazy danych.

| Interfejs | Implementacja | Kto z niego korzysta |
|---|---|---|
| `SpotRepositoryInterface` | `SpotRepository` (PDO) | `SpotService`, `ModerationQueue`, kontrolery spotów, profilu, strony głównej, logowania i moderacji |
| `UserRepositoryInterface` | `UserRepository` (PDO) | `UserSession`, `Authenticator`, `SecurityController`, `ProfileController`, `AdminPanelController` |
| `NotificationRepositoryInterface` | `NotificationRepository` (PDO) | `SpotService`, `NotificationViewDataProvider`, `NotificationController`, `ModerationController` |
| `ReportRepositoryInterface` | `ReportRepository` (PDO) | `SpotService`, `ModerationQueue`, `ModerationController` |
| `LoginAttemptRepositoryInterface` | `LoginAttemptRepository` (PDO) | `LoginThrottle`, `CleanupService` |
| `MaintenanceRepositoryInterface` | `MaintenanceRepository` (PDO) | `CleanupService` ([zadanie cykliczne](../README.md#zadanie-cykliczne-cron)) |
| `MailerInterface` | `MailService` | `SecurityController` |
| `MailTransportInterface` | `SmtpMailTransport` (PHPMailer) | `MailService` ([wysyłka e-maili](../README.md#wysyłka-e-maili-smtp)) |
| `ImageStorageInterface` | `LocalImageStorage` (dysk lokalny) | `SpotService`, `AvatarService`, `CleanupService`, `SpotController`, `ModerationController` |

```mermaid
classDiagram
    direction LR
    class SpotRepositoryInterface {
        <<interface>>
    }
    class NotificationRepositoryInterface {
        <<interface>>
    }
    class ReportRepositoryInterface {
        <<interface>>
    }
    class ImageStorageInterface {
        <<interface>>
    }
    SpotController --> SpotService
    SpotController --> SpotRepositoryInterface
    SpotController --> ImageStorageInterface
    SpotService --> SpotRepositoryInterface
    SpotService --> NotificationRepositoryInterface
    SpotService --> ReportRepositoryInterface
    SpotService --> ImageStorageInterface
    SpotRepository ..|> SpotRepositoryInterface
    NotificationRepository ..|> NotificationRepositoryInterface
    ReportRepository ..|> ReportRepositoryInterface
    LocalImageStorage ..|> ImageStorageInterface
```

Jak backend realizuje zasady obiektowości:

- **Enkapsulacja.**
  - Modele `Spot` i `User` mają prywatne pola `readonly` i nie mają setterów.
  - Formularz edycji z błędami dostaje kopię spotu z `Spot::withMetadata()`, oryginał się nie zmienia.
  - `SpotInputDTO` to `final readonly class`.
  - Stan sesji ukrywa `UserSession`.
- **Zachowanie w obiektach.** Logika należy do obiektów, których dotyczy: `Spot::isApproved()` i `isOwnedBy()`, `User::hasRole()`, `isAdmin()`, `isModerator()` i `isStaff()`, enum `SpotCategory` z `values()` i `fromSlug()`.
- **Typy.**
  - `declare(strict_types=1)` w każdym pliku.
  - Typowane właściwości, parametry i wartości zwracane.
  - `never` dla `abort()` i `redirect()`.
  - Wyjątki domenowe: `EmailAlreadyRegisteredException`, `HttpException`.
- **Dziedziczenie.**
  - Wszystkie kontrolery wywoływane przez router są `final` i dziedziczą po abstrakcyjnym `AppController`. Zapewnia on renderowanie, odpowiedzi JSON, błędy HTTP, obsługę tokenu CSRF oraz odczyt i walidację pól formularza.
  - Panel administratora i panel moderatora dziedziczą po abstrakcyjnym [ModerationPanelController](../src/Controller/ModerationPanelController.php): wspólne akcje zakładek kolejki moderacji, a każdy panel implementuje własne `renderPanel()`.
  - Repozytoria dziedziczą po abstrakcyjnym [Repository](../src/Repository/Repository.php): połączenie PDO, transakcje i odczyt list JSON.
- **Konfiguracja przez konstruktor.** `config.php` zwraca tablicę ustawień, a `index.php` przekazuje je do `Database`, `SmtpSettings` i `MailService`. Żadna klasa nie czyta globalnych stałych ani plików konfiguracyjnych.
- **Kod proceduralny tylko w punktach wejścia i konfiguracji:**
  - `public/index.php` (HTTP);
  - `bin/promote-first-admin.php` i `bin/cleanup.php` (CLI);
  - `config.php`.

  Szablony `.html.php` w `public/views/` zawierają wyłącznie prezentację.

## Struktura katalogów

```text
.
├── bin/                    # skrypty CLI: zadanie cykliczne cleanup.php, nadanie roli pierwszemu administratorowi, sprawdzenie eksportu bazy, kontrola jakości kodu
├── .php-cs-fixer.dist.php  # reguły formatowania PHP (PSR-12)
├── .editorconfig           # wcięcia, końce linii i limity długości linii dla edytora
├── .gitattributes          # końce linii LF w repozytorium i kopii roboczej
├── config.php              # konfiguracja przekazywana do konstruktorów (baza, poczta), czytana ze zmiennych środowiskowych
├── .env.example            # wzór pliku .env z nazwami wszystkich zmiennych, bez prawdziwych haseł
├── database/               # migracje SQL i dane demonstracyjne (demo-data.sql) ładowane przy pierwszym starcie
├── database-export.sql     # eksport schematu i danych demonstracyjnych
├── docker/                 # Dockerfile'e, konfiguracja nginx i start usługi scheduler (cron/)
├── translations/           # katalogi tekstów interfejsu: pl.php (domyślny) i en.php (patrz Tłumaczenia)
├── public/                 # katalog publiczny serwera (document root)
│   ├── index.php           # Front Controller: konfiguracja, obiekty, trasy
│   ├── css/                # arkusze stylów: tokens, base, layout, components, pages (patrz Design)
│   ├── fonts/              # czcionka Inter (woff2) z licencją OFL
│   ├── js/                 # moduły ES: pliki stron, a w modules/ moduły wspólne
│   ├── images/             # grafiki; images/demo/ to ilustracje spotów demonstracyjnych
│   ├── uploads/            # zdjęcia użytkowników (wolumen Dockera)
│   └── views/              # szablony widoków, wspólne fragmenty w partials/, szablon e-maili w emails/
├── src/
│   ├── Routing.php         # router
│   ├── Database.php        # połączenie PDO z PostgreSQL
│   ├── Environment.php     # odczyt zmiennych środowiskowych i plików z hasłami
│   ├── ErrorHandler.php    # obsługa ostrzeżeń, wyjątków i błędów krytycznych PHP
│   ├── RequestGuard.php    # odrzucanie żądań z niepoprawnym UTF-8
│   ├── Controller/         # kontrolery (App\Controller)
│   ├── Service/            # serwisy i ich interfejsy (App\Service)
│   ├── Repository/         # repozytoria z zapytaniami SQL, ich interfejsy i wspólna klasa bazowa Repository (App\Repository)
│   ├── Model/              # modele domeny i enum kategorii (App\Model)
│   ├── DTO/                # obiekty danych: nowy spot, wiadomość e-mail, ustawienia SMTP (App\DTO)
│   ├── Exception/          # wyjątki domenowe (App\Exception)
│   ├── I18n/               # tłumaczenia: wybór języka, teksty z katalogu, komunikaty do przetłumaczenia (App\I18n)
│   └── View/               # pomocnicze klasy widoków: teksty z katalogu, błędy formularzy, ikony, JSON w HTML, formatowanie (App\View)
├── tests/                  # testy jednostkowe PHPUnit (App\Tests): Unit/ i pomocnicy w Support/
├── phpunit.xml.dist        # konfiguracja testów jednostkowych
├── composer.json           # autoloader PSR-4: App\ → src/ (katalog = przestrzeń nazw), PHPMailer, PHPUnit jako zależność deweloperska
├── composer.lock           # dokładne wersje pakietów (te same u każdego)
├── docker-compose.yaml           # usługi wspólne dla wszystkich środowisk
├── docker-compose.override.yaml  # środowisko lokalne, dołączane automatycznie (Mailpit, pgAdmin, porty narzędzi)
└── docker-compose.prod.yaml      # produkcja: hasła z plików, wymagany adres aplikacji i serwer SMTP
```

## Szablony widoków i HTML

Powtarzające się części stron są wydzielone do wspólnych szablonów w [public/views/partials/](../public/views/partials). Widok strony zawiera tylko własną treść (`<main>`). Początek i koniec dokumentu dołącza z dwóch szablonów, które ustawia zmiennymi (np. `$withMap`, `$pageScripts`).

| Szablon | Zawartość | Gdzie |
|---|---|---|
| `document-start.html.php`, `document-end.html.php` | Początek dokumentu: `<html lang>`, `<head>` i nagłówek serwisu. Koniec: dolna nawigacja, stopka, dane dla skryptów (`$pageData` jako `<script type="application/json">`), moduły JS strony (`$pageScripts`) | Wszystkie widoki poza stroną błędu 500 |
| `auth-page-start.html.php`, `auth-page-end.html.php` | Dzielony ekran logowania i rejestracji: formularz po lewej, wyróżniony spot po prawej | Logowanie, rejestracja |
| `head.html.php` | Meta, tytuł, skrypt motywu uruchamiany przed renderem (bez mignięcia jasnego tła), czcionka i 5 arkuszy stylów w stałej kolejności, a na stronach z mapą także Leaflet | Wszystkie widoki (przez `document-start`) |
| `header.html.php` | Logo, wyszukiwarka z filtrami, dzwonek powiadomień (na każdej szerokości), menu konta, przełącznik motywu | Wszystkie widoki poza stroną błędu 500 |
| `mobile-nav.html.php` | Dolna nawigacja na telefonach: Explore, Dodaj i Profil po zalogowaniu, logowanie i rejestracja dla gościa | Strony aplikacji |
| `site-footer.html.php` | Stopka | Strony aplikacji |
| `featured-spot-panel.html.php` | Panel z najwyżej ocenianym spotem | Strona startowa, logowanie, rejestracja |
| `spot-card.html.php` | Kafelek spotu w czterech wariantach: Explore (głos i zakładka), moje spoty (status, powód odrzucenia, usuwanie), zapisane, publiczny profil | Explore, profil, publiczny profil |
| `spot-toggle-form.html.php` | Przycisk upvote albo zakładki z formularzem (bez JavaScriptu zwykły POST), etykiety obu stanów w atrybutach `data-*` | Kafelek spotu, strona spotu |
| `spot-form-fields.html.php`, `location-picker.html.php` | Pola nazwy, opisu i kategorii oraz wybór lokalizacji (mapa i pola współrzędnych) | Dodawanie i edycja spotu, okno zgłoszenia (lokalizacja) |
| `form-error-summary.html.php` | Lista błędów nad formularzem (`role="alert"`) | Logowanie, rejestracja, dodawanie i edycja spotu |
| `panel-tabs.html.php`, `moderation-queue.html.php` | Zakładki panelu z liczbami z kolejki i zawartość zakładki kolejki | Panel administratora i moderatora |
| `pending-spots.html.php`, `pending-image-contributions.html.php`, `reports.html.php`, `spot-mini-map.html.php` | Kolejka moderacji: spoty, zdjęcia, zgłoszenia, mała mapa spotu | Panel administratora i moderatora |

W szablonach pomagają klasy z [src/View/](../src/View): [Lang](../src/View/Lang.php) (teksty z katalogu tłumaczeń, patrz [Tłumaczenia](tlumaczenia.md)), [FormErrors](../src/View/FormErrors.php) (błędy przy polach), [Icon](../src/View/Icon.php) (ikony SVG), [Json](../src/View/Json.php) (JSON bezpieczny w HTML) i [Format](../src/View/Format.php) (współrzędne jako tekst).

**Zasady w widokach:**
- Każda strona ma jeden `h1` i jeden `main`. Do budowy służą elementy semantyczne: `header`, `nav`, `main`, `section`, `article`, `footer`, `dialog`, `time`, `figure`.
- Obrazy mają tekst alternatywny.
- Mapy są regionami z nazwą (`role="region"` i `aria-label`).
- Język dokumentu (`<html lang>`) to język wybrany przełącznikiem ([Lang::locale()](../src/View/Lang.php)), więc zawsze zgadza się z językiem tekstów.

**Formularze:**
- Każde pole ma etykietę `label` i typ odpowiedni do danych: `email`, `password`, `search`, `number` dla współrzędnych, `file` z `accept`.
- Ograniczenia `required`, `minlength` i `maxlength` są sprawdzane w przeglądarce i ponownie na serwerze.
- Po błędzie walidacji formularz pokazuje listę błędów na górze (`role="alert"`) oraz komunikat pod konkretnym polem.
- Pole z błędem dostaje `aria-invalid="true"` i `aria-describedby` wskazujący komunikat, więc czytnik ekranu odczyta błąd przy wejściu w pole. Przygotowuje to klasa [FormErrors](../src/View/FormErrors.php).
- Wpisane wartości zostają w formularzu, poza hasłami i plikami.

**Poprawność HTML.** Sprawdzona oficjalnym walidatorem W3C (Nu HTML Checker 24.10.17, ten sam co na validator.w3.org) uruchomionym lokalnie. Test objął 25 wyrenderowanych stron z danymi przykładowymi, z perspektywy gościa, użytkownika, moderatora i administratora, łącznie ze stronami błędów 401, 403 i 404 oraz formularzami z błędami walidacji.

Wynik z 03.12.2026: **0 błędów, 0 ostrzeżeń**. Przed poprawkami walidator zgłaszał 9 błędów (`<img>` bez `src` w oknach powiększania zdjęć, `role="alert"` na liście `<ul>`) i 229 ostrzeżeń (głównie powiadomienia oznaczone jako `article` bez nagłówka i `aria-label` na elementach bez roli).

Sprawdzenie dowolnej strony lokalnie (zapisz jej HTML, np. przez „Zapisz stronę jako”):

```bash
docker run -d --rm --name vnu -p 8888:8888 ghcr.io/validator/validator:24.10.17
curl -s -H "Content-Type: text/html; charset=utf-8" --data-binary @strona.html "http://localhost:8888/?out=gnu"
```

## PHP w projekcie

### Wersja

Aplikacja działa na **PHP 8.3.37**, obraz `php:8.3.37-fpm-alpine3.24`, czyli najnowszym wydaniu gałęzi 8.3. Gałąź 8.3 dostaje poprawki bezpieczeństwa do 31.12.2027. Kod jest też zgodny z PHP 8.4. Nie używa na przykład parametrów `Type $x = null` bez `?`, które PHP 8.4 oznacza jako przestarzałe.

### Deklaracje typów

- Wszystkie 69 plików PHP (klasy, skrypty CLI, widoki) zaczynają się od `declare(strict_types=1)`. PHP nie zamienia więc po cichu typów, na przykład tekstu `"5"` na liczbę w wywołaniu funkcji.
- Każda funkcja, metoda i domknięcie (400) ma typ zwracany, a każdy z 531 parametrów i 149 właściwości ma typ. Sprawdzono to skanerem tokenów PHP.
- Typy w kodzie: `int`, `float`, `string`, `bool`, `array`, `?Type` (wartość albo `null`), klasy i interfejsy, `void` oraz `never` dla metody, która zawsze kończy się wyjątkiem. Struktury tablic opisują komentarze PHPDoc, np. `@return array<int, Spot>`.

### Mechanizmy języka używane w kodzie

| Mechanizm | Przykład | Do czego |
|---|---|---|
| Enum z wartościami (`enum … : string`) | [SpotCategory](../src/Model/SpotCategory.php#L11) | Zamknięta lista kategorii z metodą [values()](../src/Model/SpotCategory.php#L33) do walidacji formularzy |
| Klasy i właściwości `readonly` | [SpotInputDTO](../src/DTO/SpotInputDTO.php#L11), modele | Obiekty niezmienne po utworzeniu |
| Promocja właściwości w konstruktorze | [Database](../src/Database.php#L12) | Właściwości deklarowane w parametrach konstruktora |
| Argumenty nazwane | [mapRowToSpot()](../src/Repository/SpotRepository.php#L575) | Czytelne tworzenie obiektu z wieloma polami |
| Rozpakowanie tablicy z kluczami (`...$config['database']`) | [index.php](../public/index.php#L82) | Klucze tablicy konfiguracji trafiają do parametrów konstruktora o tych samych nazwach |
| `match` | [SpotService::deletePhoto()](../src/Service/SpotService.php#L159) | Wybór treści powiadomienia bez łańcucha `if` |
| Typ `never` | [AppController::abort()](../src/Controller/AppController.php#L86) | Metoda zawsze rzuca wyjątek, więc kod po niej nie wykona się (np. `find() ?? $this->abort(404)`) |
| Operator `?->` i `??=` | [featured-spot-panel](../public/views/partials/featured-spot-panel.html.php#L10), [AppController](../src/Controller/AppController.php#L263) | Bezpieczny dostęp do obiektu, który może być `null`, i wartość domyślna |
| Interfejs `JsonSerializable` | [SpotImage](../src/Model/SpotImage.php#L13) | Jawnie wybrane pola przekazywane do JavaScriptu |
| Atrybut `#[\SensitiveParameter]` | [Database](../src/Database.php#L17) | Hasło do bazy nie trafia do śladu stosu w logu |
| Funkcje strzałkowe `static fn` | widoki i repozytoria | Krótkie przekształcenia w `array_map` i `array_filter` |

### Obsługa błędów

Każdy rodzaj błędu ma jedno, określone zachowanie:

| Sytuacja | Przykład | Co się dzieje |
|---|---|---|
| Błąd po stronie klienta | nieistniejący adres, brak uprawnień, zły identyfikator | Kontroler albo router rzuca `HttpException`, a [ErrorController::show()](../src/Controller/ErrorController.php#L27) pokazuje stronę błędu 400–409 (dla Fetch API odpowiedź JSON `{"error": "…"}`) |
| Błąd danych w formularzu | zajęty e-mail, za krótkie hasło, zły plik | Kontroler przechwytuje `UserFacingException` (komunikat jako klucz tłumaczenia) i pokazuje komunikat przy polu |
| Niepoprawne UTF-8 w adresie lub formularzu | bajt `%FF` w polu | [RequestGuard](../src/RequestGuard.php#L34) odrzuca żądanie przed routerem: błąd 400 zamiast błędu bazy |
| Podrobione ciasteczko sesji | niedozwolone znaki w `spotscout_session` | [UserSession](../src/Service/UserSession.php#L77) pomija ciasteczko i zakłada nową sesję zamiast ostrzeżenia PHP |
| Ostrzeżenie lub notatka PHP | odwołanie do nieistniejącego klucza tablicy | [ErrorHandler](../src/ErrorHandler.php#L44) zamienia je na `ErrorException`: żądanie się przerywa, wpis trafia do logu, użytkownik widzi stronę 500 zamiast niepełnej strony |
| Nieprzechwycony wyjątek | brak połączenia z bazą | [ErrorHandler](../src/ErrorHandler.php#L28) zapisuje klasę, komunikat i miejsce w logu, potem pokazuje stronę 500 (dla Fetch API odpowiedź JSON `{"error": "…"}`) |
| Błąd krytyczny | brak pamięci | [Funkcja zamykająca](../src/ErrorHandler.php#L33) pokazuje stronę 500 zamiast pustej odpowiedzi; PHP sam zapisuje błąd w logu |
| Spodziewana awaria zewnętrzna | niedostępny serwer SMTP, brak uprawnień do katalogu zdjęć | Kod przechwytuje wyjątek w miejscu awarii ([SmtpMailTransport](../src/Service/SmtpMailTransport.php#L44), [LocalImageStorage](../src/Service/LocalImageStorage.php#L207)): rejestracja kończy się komunikatem, że e-mail nie został wysłany, a formularz pokazuje błąd zapisu |

Operator `@` jest użyty tylko tam, gdzie zaraz potem sprawdzany jest wynik funkcji, np. `@getimagesize()` dla uszkodzonego obrazu. Obsługa błędów działa też w skrypcie CLI [bin/promote-first-admin.php](../bin/promote-first-admin.php).

Ustawienia PHP w obrazie: `error_reporting = E_ALL`, `display_errors = Off` (użytkownik nie widzi szczegółów błędu), `log_errors = On`. Log podejrzysz poleceniem `docker compose logs -f php`.

### Funkcje standardowe

| Funkcja | Gdzie | Dlaczego |
|---|---|---|
| `password_hash()`, `password_verify()`, `password_needs_rehash()` | [Authenticator](../src/Service/Authenticator.php#L29) (rejestracja i logowanie), [UserCredentials](../src/Model/UserCredentials.php#L28) | Hash bcrypt z solą; hasło nigdy nie jest zapisywane ani porównywane jawnie. Hash ze starszymi ustawieniami jest przeliczany po zalogowaniu (patrz [Logowanie i sesja](logowanie-i-role.md#logowanie-i-sesja)) |
| `random_bytes()`, `bin2hex()` | [nazwy plików](../src/Service/LocalImageStorage.php#L169), token CSRF | Kryptograficznie bezpieczne losowanie |
| `finfo`, `getimagesize()` | [upload](../src/Service/ImageFileValidator.php#L32) | Sprawdzenie rzeczywistego typu i treści pliku, a nie tylko rozszerzenia |
| `filter_var()` | e-mail, identyfikatory, współrzędne | Walidacja z gotowymi filtrami `FILTER_VALIDATE_*` |
| `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` | wszystkie widoki | Ochrona przed XSS przy wyświetlaniu danych |
| `mb_strlen()`, `mb_check_encoding()` | [walidacja długości](../src/Controller/SecurityController.php#L214), [RequestGuard](../src/RequestGuard.php#L34) | Długość w znakach, a nie w bajtach, zgodnie z `maxlength` w formularzu |
| `json_encode(…, JSON_THROW_ON_ERROR \| JSON_HEX_*)` | [Json::encode()](../src/View/Json.php#L19) (dane dla JavaScriptu i odpowiedzi API) | Błąd kodowania rzuca wyjątek; znaki `<`, `>`, `&` i cudzysłowy są zakodowane |
| `DateTimeImmutable` | modele | Daty niezmienne po utworzeniu |

### Weryfikacja: brak ostrzeżeń

Pełny zestaw testów to typowy scenariusz i znacznie więcej: rejestracja, logowanie, Explore, upload, moderacja, zgłoszenia, powiadomienia i odpowiedzi błędów 400–409. Testy uruchomiono przy `error_reporting = E_ALL`. Log PHP nie zawierał żadnego ostrzeżenia, notatki ani nieprzechwyconego wyjątku. Dotyczy to bazy z danymi demonstracyjnymi i bez nich. Osobny test obsługi błędów sprawdza wszystkie wiersze tabeli powyżej, także awarię SMTP i brak uprawnień do katalogu zdjęć.
