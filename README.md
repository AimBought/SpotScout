# SpotScout

SpotScout to platforma dla fotografów i filmowców do odkrywania i udostępniania lokacji zdjęciowych. Użytkownicy dodają miejsca na mapie razem ze zdjęciami i kategoriami, a moderatorzy weryfikują je przed publikacją.

## Autorzy i zakres odpowiedzialności

Projekt indywidualny.

| Autor | Zakres odpowiedzialności |
|---|---|
| Filip Tacik | Całość projektu |

## Opis problemu i główne funkcje

**Problem.** Fotografowie i filmowcy ciągle szukają ciekawych miejsc do zdjęć i nagrań: opuszczonych fabryk, punktów widokowych czy miejskich zakamarków. Informacje o takich lokacjach są rozproszone po prywatnych mapach, grupach i forach. Często nie wiadomo, gdzie miejsce dokładnie jest, jak tam dojść i czy w ogóle jeszcze istnieje.

**Rozwiązanie.** SpotScout to wspólna, moderowana baza lokacji. Każdy spot ma pinezkę na mapie, zdjęcia, kategorie i opis praktyczny (dojazd, najlepsza pora, pozwolenia). Nowe spoty i zdjęcia trafiają do publikacji dopiero po zatwierdzeniu przez moderatora. Społeczność ocenia miejsca, zapisuje je i zgłasza nieaktualne informacje.

**Dla kogo:** fotografowie, filmowcy, operatorzy dronów i osoby szukające lokacji do sesji (location scouting).

### Funkcje według ról

| Rola | Co może zrobić |
|---|---|
| Gość | Strona startowa z najwyżej ocenianym spotem, szczegóły zatwierdzonych spotów, profile publiczne autorów, rejestracja (z e-mailem powitalnym) i logowanie |
| Użytkownik | **Explore:** lista spotów i mapa (Leaflet + OpenStreetMap), wyszukiwanie, filtry kategorii, minimalnej liczby głosów i promienia od wskazanego punktu, sortowanie, paginacja, link do wyników |
| | **Dodawanie spotu:** od 1 do 5 zdjęć, opis, kategorie i pinezka na mapie. Spot trafia do moderacji. Autor może później edytować i usuwać własne spoty. |
| | **Społeczność:** głosy (Fetch API bez przeładowania strony), zakładki, dodawanie zdjęć do cudzych spotów (po moderacji), zgłoszenia błędnej kategorii, lokalizacji lub zdjęć oraz wnioski o usunięcie spotu |
| | **Konto:** profil z awatarem (kadrowanie w przeglądarce), opisem, własnymi i zapisanymi spotami, powiadomienia w nagłówku, motyw jasny lub ciemny |
| Moderator | Panel moderatora: zatwierdzanie i odrzucanie spotów oraz zdjęć (odrzucenie wymaga podania powodu), rozpatrywanie zgłoszeń, edycja i usuwanie zdjęć w cudzych spotach z podaniem powodu, przekazywanie wniosków o usunięcie spotu administratorowi. Nie może zatwierdzać własnych treści. |
| Administrator | Wszystko, co moderator, a także zarządzanie rolami użytkowników, usuwanie spotów z powodem przekazywanym autorowi i decyzje w zgłoszeniach eskalowanych. Spoty i zdjęcia administratora są publikowane od razu. |

Każda decyzja moderacji trafia do autora jako powiadomienie w aplikacji, razem z powodem. Jak role są zapisane i jak pokazać je na osobnych kontach, opisuje sekcja [Role użytkowników](#role-użytkowników).

### Główny proces: cykl życia spotu

```mermaid
stateDiagram-v2
    state "Oczekujący (pending)" as pending
    state "Zatwierdzony (approved)" as approved
    state "Odrzucony (rejected)" as rejected
    state "Zgłoszony przez użytkownika" as reported
    state "Wniosek o usunięcie u administratora" as escalated
    state "Usunięty" as deleted
    [*] --> pending : użytkownik dodaje spot
    [*] --> approved : administrator dodaje spot
    pending --> approved : moderator zatwierdza
    pending --> rejected : moderator odrzuca z powodem
    pending --> deleted : autor wycofuje spot
    rejected --> deleted : autor usuwa spot
    approved --> reported : użytkownik zgłasza problem
    reported --> approved : moderacja poprawia spot albo odrzuca zgłoszenie
    reported --> escalated : moderator przekazuje wniosek o usunięcie
    approved --> escalated : moderator zgłasza spot do usunięcia
    escalated --> deleted : administrator usuwa spot z powodem
    escalated --> approved : administrator odrzuca wniosek
    approved --> deleted : autor albo administrator usuwa spot
    deleted --> [*]
```

W bazie status spotu to `pending`, `approved` albo `rejected`. Stany „zgłoszony” i „wniosek o usunięcie” są zapisywane w tabeli `reports` (statusy `pending` i `escalated`). Spot pozostaje w tym czasie widoczny w Explore.

### Scenariusz demo

Scenariusz przechodzi cały główny proces na gotowych kontach demonstracyjnych. Najpierw uruchom aplikację według [Uruchomienie przez Docker](#uruchomienie-przez-docker). Przy pierwszym starcie baza dostaje [dane demonstracyjne](#import-bazy-i-dane-demonstracyjne): konta wszystkich ról, 15 spotów, zgłoszenia i powiadomienia. Wszystkie konta mają hasło `Demo1234!`. Jeśli w trakcie scenariusza chcesz pokazywać zapytania SQL wykonywane przez aplikację, przed startem przygotuj podgląd logu według [Podgląd zapytań na żywo](#podgląd-zapytań-na-żywo). W krokach 1–4 log pokaże kolejno logowanie, dodanie spotu, akceptację i upvote.

1. **Logowanie.** Zaloguj się jako `ola` (użytkownik). Explore pokazuje mapę, wyszukiwarkę, filtry i paginację, a dzwonek w nagłówku informuje o odrzuconym spocie.
2. **Autor dodaje spot.** Przez „+ Nowy spot” dodaj zdjęcia, opis, kategorie i pinezkę. Po zapisie profil pokazuje komunikat, że spot czeka na moderację.
3. **Moderator zatwierdza.** Zaloguj się jako `moderator`. W panelu moderatora oprócz nowego spotu czekają już spoty „Połonina Wetlińska jesienią” i „Elektrownia Szombierki”. Zatwierdź spot dodany przez `ola`. Autorka dostaje powiadomienie, a spot pojawia się w Explore i na mapie.
4. **Społeczność.** Jako `marek` oddaj głos (licznik zmienia się bez przeładowania strony), zapisz spot w zakładkach i dodaj do niego zdjęcie. Zdjęcie trafia do zakładki „Oczekujące zdjęcia” moderatora, gdzie czeka już zdjęcie bramy zamku Ogrodzieniec.
5. **Zgłoszenia.** W zakładce „Zgłoszenia” moderatora czekają trzy zgłoszenia: zmiana kategorii, poprawka lokalizacji z proponowaną pinezką i zdjęcie do usunięcia. Rozwiąż zgłoszenie kategorii. Właściciel spotu dostaje powiadomienie z powodem zmiany.
6. **Usunięcie z eskalacją.** Moderator na stronie cudzego spotu używa ikony kosza, w oknie „Oznacz spot do usunięcia” podaje powód i zatwierdza. Wniosek trafia do administratora (konto `admin`), który usuwa spot w zakładce „Zgłoszenia”. Autor dostaje powiadomienie, a zdjęcia przesłane przez użytkowników znikają z dysku. Ilustracje demonstracyjne z repozytorium zostają.
7. **Bezpieczeństwo.**
   - `/admin` otwarty jako `ola` zwraca 403, a `/spot/details/0` zwraca 400.
   - Po wylogowaniu przycisk Wstecz nie pokazuje chronionej strony.
   - Adres `http://localhost:8080` przekierowuje na `https://localhost:8443`.
   - Po pięciu błędnych hasłach logowanie na to konto z tego samego adresu jest blokowane na 15 minut (429), a log PHP ma wpis o każdej próbie. Pełna lista zabezpieczeń: [Security Bingo](#security-bingo).
8. **Baza danych.** Widok `spot_overview`, wyzwalacz `spots_set_updated_at` i transakcje pokazuje [Pokaz podczas demo](#pokaz-podczas-demo): log zapytań przy Explore, konsola SQL i edycja spotu. Akcje kluczy obcych (`CASCADE`, `SET NULL`, `RESTRICT`) pokazuje [pokaz w sekcji Akcje na referencjach](#pokaz-akcji-na-referencjach).

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (PHP-FPM), bez frameworka, autoloader Composera (PSR-4) |
| Baza danych | PostgreSQL 16 |
| Frontend | HTML, CSS (tokeny w zmiennych CSS, Flexbox, Grid, czcionka Inter), JavaScript (moduły ES, Fetch API, Constraint Validation API), Leaflet 1.9.4 z mapami OpenStreetMap |
| Serwer HTTP | Nginx |
| Poczta | PHPMailer 7.5 (SMTP), lokalnie ze skrzynką testową Mailpit |
| Konteneryzacja | Docker Compose |

## Architektura

SpotScout to aplikacja w czystym PHP 8.3, bez frameworka, zbudowana według wzorca MVC. Każde żądanie HTTP trafia przez nginx do jednego punktu wejścia, `public/index.php` (wzorzec Front Controller). Ten plik tworzy obiekty, rejestruje trasy i przekazuje żądanie do routera.

### Warstwy

| Warstwa | Katalog | Odpowiedzialność | Zależy od |
|---|---|---|---|
| Front Controller | `public/index.php`, `config.php` | Konfiguracja (obsługa błędów, start sesji), tworzenie obiektów i wstrzykiwanie zależności, rejestracja tras | Wszystkich warstw, bo tylko tu powstają obiekty |
| Routing | `src/Routing.php` | Dopasowanie metody HTTP i ścieżki (wzorzec `{id}` zamieniany na wyrażenie regularne), walidacja parametrów, wywołanie akcji kontrolera | Kontrolerów |
| Kontrolery | `src/Controller/` | Obsługa żądania: odczyt i walidacja danych wejściowych, sprawdzenie uprawnień, wywołanie serwisów i repozytoriów, wybór odpowiedzi (widok, JSON albo przekierowanie) | Serwisów i interfejsów repozytoriów, modeli, widoków |
| Serwisy | `src/Service/` | Reguły biznesowe i logika spoza pojedynczego żądania: `SpotService` (publikacja, moderacja, usuwanie i zgłoszenia spotów, powiadomienia), `ModerationQueue` (kolejka moderacji dla paneli), `UserSession` (sesja, tożsamość, CSRF, komunikaty flash), `Authenticator` (sprawdzanie haseł i ich hashe), `LoginRedirect` (bezpieczny adres powrotu po zalogowaniu), `LocalImageStorage` (zapis i usuwanie zdjęć), `ImageFileValidator` (reguły dla przesłanego zdjęcia), `AvatarService` (zmiana awatara), `MailService` (treść e-maili), `SmtpMailTransport` (wysyłka przez PHPMailer), `NotificationViewDataProvider` (powiadomienia w nagłówku) | Interfejsów repozytoriów i serwisów, modeli |
| Repozytoria | `src/Repository/` | Jedyne miejsce z SQL: parametryzowane zapytania PDO, transakcje, mapowanie wierszy na modele, zamiana błędów bazy na wyjątki domenowe. Każde implementuje swój interfejs (szczegóły: [Baza danych PostgreSQL](#baza-danych-postgresql)). | Modeli, DTO, połączenia PDO (`src/Database.php`) |
| Modele, DTO i wyjątki | `src/Model/`, `src/DTO/`, `src/Exception/` | Niemutowalne obiekty domeny z zachowaniem (`Spot`, `User`, `Report`, `Notification`, enum `SpotCategory`), obiekty danych `readonly` (`SpotInputDTO`, `MailMessage`, `SmtpSettings`) i wyjątki domenowe | Niczego |
| Widoki | `public/views/`, `src/View/` | Wyłącznie prezentacja: szablony `.html.php` ze wspólnymi fragmentami w `partials/` (patrz [Szablony widoków i HTML](#szablony-widoków-i-html)), każda wypisywana wartość zabezpieczona `htmlspecialchars` | Danych przekazanych przez kontroler |
| Frontend | `public/js/`, `public/css/` | Zachowanie interfejsu (walidacja, filtrowanie, mapa, Fetch API) i style | Endpointów HTTP aplikacji |

### Kierunek zależności

```mermaid
flowchart TD
    browser([Przeglądarka]) -->|"HTTP"| nginx["nginx"]
    nginx --> fc["public/index.php<br/>Front Controller"]
    fc --> router["Routing"]
    router --> controllers["Kontrolery<br/>src/Controller"]
    controllers --> services["Serwisy<br/>src/Service"]
    controllers --> repositories["Repozytoria<br/>src/Repository"]
    controllers --> views["Widoki<br/>public/views"]
    services --> repositories
    controllers --> models["Modele, DTO, wyjątki<br/>src/Model, src/DTO, src/Exception"]
    repositories --> models
    repositories --> db[("PostgreSQL")]
```

Zasady obowiązujące w kodzie:

- **Zależności biegną w jedną stronę.** Warstwa niższa nie zna wyższej: repozytorium nie wie nic o kontrolerach ani widokach, a widok nie wykonuje zapytań.
- **SQL tylko w repozytoriach, HTML tylko w widokach, reguły biznesowe w serwisach.** Kontrolery nie zawierają ani SQL, ani HTML. Decyzje typu „kto publikuje od razu”, „kogo powiadomić” czy „kiedy usunąć pliki” podejmuje `SpotService`.
- **Widoki nie czytają `$_GET`, `$_POST` ani `$_SESSION`.** Wszystkie dane dostają od kontrolera przez `AppController::render()`, który dokłada też dane wspólne: zalogowanego użytkownika, powiadomienia i parametry wyszukiwania.
- **Stan sesji jest w jednej klasie.** `$_SESSION` czyta i zapisuje wyłącznie `UserSession`. Kontrolery dostają obiekt `User` z `requireLogin()` albo `currentUser()`.
- **Obiekty powstają w jednym miejscu.** `public/index.php` tworzy repozytoria i serwisy, a potem przekazuje je przez konstruktory (wstrzykiwanie zależności). Kontrolery i serwisy znają tylko interfejsy.
- **Tożsamość pochodzi z bazy.** W sesji zapisany jest tylko identyfikator użytkownika. `UserSession` przy każdym żądaniu wczytuje z bazy jego dane i rolę, więc zmiana roli działa od razu, a sesja usuniętego konta wygasa.

### Obiektowość i interfejsy

Kontrolery i serwisy współpracują przez interfejsy. Implementację wybiera tylko `public/index.php`, więc zamiana bazy, sposobu wysyłki poczty czy miejsca przechowywania zdjęć (np. chmura przy wdrożeniu) nie wymaga zmian w kontrolerach. W testach można też podstawić implementację bez bazy danych.

| Interfejs | Implementacja | Kto z niego korzysta |
|---|---|---|
| `SpotRepositoryInterface` | `SpotRepository` (PDO) | `SpotService`, `ModerationQueue`, kontrolery spotów, profilu, strony głównej, logowania i moderacji |
| `UserRepositoryInterface` | `UserRepository` (PDO) | `UserSession`, `Authenticator`, `SecurityController`, `ProfileController`, `AdminPanelController` |
| `NotificationRepositoryInterface` | `NotificationRepository` (PDO) | `SpotService`, `NotificationViewDataProvider`, `NotificationController`, `ModerationController` |
| `ReportRepositoryInterface` | `ReportRepository` (PDO) | `SpotService`, `ModerationQueue`, `ModerationController` |
| `LoginAttemptRepositoryInterface` | `LoginAttemptRepository` (PDO) | `LoginThrottle`, `CleanupService` |
| `MaintenanceRepositoryInterface` | `MaintenanceRepository` (PDO) | `CleanupService` ([zadanie cykliczne](#zadanie-cykliczne-cron)) |
| `MailerInterface` | `MailService` | `SecurityController` |
| `MailTransportInterface` | `SmtpMailTransport` (PHPMailer) | `MailService` ([wysyłka e-maili](#wysyłka-e-maili-smtp)) |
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
  - Panel administratora i panel moderatora dziedziczą po abstrakcyjnym [ModerationPanelController](src/Controller/ModerationPanelController.php): wspólne akcje zakładek kolejki moderacji, a każdy panel implementuje własne `renderPanel()`.
  - Repozytoria dziedziczą po abstrakcyjnym [Repository](src/Repository/Repository.php): połączenie PDO, transakcje i odczyt list JSON.
- **Konfiguracja przez konstruktor.** `config.php` zwraca tablicę ustawień, a `index.php` przekazuje je do `Database`, `SmtpSettings` i `MailService`. Żadna klasa nie czyta globalnych stałych ani plików konfiguracyjnych.
- **Kod proceduralny tylko w punktach wejścia i konfiguracji:**
  - `public/index.php` (HTTP);
  - `bin/promote-first-admin.php` i `bin/cleanup.php` (CLI);
  - `config.php`.

  Szablony `.html.php` w `public/views/` zawierają wyłącznie prezentację.

### Przepływ żądania (przykład: upvote przez Fetch API)

```mermaid
sequenceDiagram
    autonumber
    actor user as Użytkownik
    participant js as upvotes.js
    participant fc as public/index.php
    participant session as UserSession
    participant router as Routing
    participant controller as SpotController
    participant repo as SpotRepository
    participant db as PostgreSQL
    user->>js: kliknięcie przycisku Upvote
    js->>fc: POST /spot/upvote/12 (token CSRF, Accept: application/json)
    fc->>session: start() - sesja oraz użytkownik i rola z bazy
    fc->>router: dispatch(POST, /spot/upvote/12)
    router->>router: dopasowanie wzorca /spot/upvote/{id}, walidacja id >= 1
    router->>controller: upvote(12)
    controller->>controller: requireLogin(), weryfikacja tokenu CSRF
    controller->>repo: find(12)
    repo->>db: SELECT spotu po id
    controller->>repo: toggleUpvote(userId, 12)
    repo->>db: transakcja: SELECT FOR UPDATE, potem DELETE albo INSERT
    controller->>repo: countUpvotes(12)
    controller-->>js: 200 JSON z polami upvoted i count
    js->>user: aktualizacja przycisku i licznika bez przeładowania strony
```

Zwykłe strony przechodzą tę samą drogę. Różnica jest na końcu: zamiast zwracać JSON, kontroler wywołuje `render()` i dołącza szablon z `public/views/`.

### Struktura katalogów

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

### Szablony widoków i HTML

Powtarzające się części stron są wydzielone do wspólnych szablonów w [public/views/partials/](public/views/partials). Widok strony zawiera tylko własną treść (`<main>`). Początek i koniec dokumentu dołącza z dwóch szablonów, które ustawia zmiennymi (np. `$withMap`, `$pageScripts`).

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

W szablonach pomagają klasy z [src/View/](src/View): [Lang](src/View/Lang.php) (teksty z katalogu tłumaczeń, patrz [Tłumaczenia](#tłumaczenia)), [FormErrors](src/View/FormErrors.php) (błędy przy polach), [Icon](src/View/Icon.php) (ikony SVG), [Json](src/View/Json.php) (JSON bezpieczny w HTML) i [Format](src/View/Format.php) (współrzędne jako tekst).

**Zasady w widokach:**
- Każda strona ma jeden `h1` i jeden `main`. Do budowy służą elementy semantyczne: `header`, `nav`, `main`, `section`, `article`, `footer`, `dialog`, `time`, `figure`.
- Obrazy mają tekst alternatywny.
- Mapy są regionami z nazwą (`role="region"` i `aria-label`).
- Język dokumentu (`<html lang>`) to język wybrany przełącznikiem ([Lang::locale()](src/View/Lang.php)), więc zawsze zgadza się z językiem tekstów.

**Formularze:**
- Każde pole ma etykietę `label` i typ odpowiedni do danych: `email`, `password`, `search`, `number` dla współrzędnych, `file` z `accept`.
- Ograniczenia `required`, `minlength` i `maxlength` są sprawdzane w przeglądarce i ponownie na serwerze.
- Po błędzie walidacji formularz pokazuje listę błędów na górze (`role="alert"`) oraz komunikat pod konkretnym polem.
- Pole z błędem dostaje `aria-invalid="true"` i `aria-describedby` wskazujący komunikat, więc czytnik ekranu odczyta błąd przy wejściu w pole. Przygotowuje to klasa [FormErrors](src/View/FormErrors.php).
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
| Enum z wartościami (`enum … : string`) | [SpotCategory](src/Model/SpotCategory.php#L11) | Zamknięta lista kategorii z metodą [values()](src/Model/SpotCategory.php#L33) do walidacji formularzy |
| Klasy i właściwości `readonly` | [SpotInputDTO](src/DTO/SpotInputDTO.php#L11), modele | Obiekty niezmienne po utworzeniu |
| Promocja właściwości w konstruktorze | [Database](src/Database.php#L12) | Właściwości deklarowane w parametrach konstruktora |
| Argumenty nazwane | [mapRowToSpot()](src/Repository/SpotRepository.php#L575) | Czytelne tworzenie obiektu z wieloma polami |
| Rozpakowanie tablicy z kluczami (`...$config['database']`) | [index.php](public/index.php#L82) | Klucze tablicy konfiguracji trafiają do parametrów konstruktora o tych samych nazwach |
| `match` | [SpotService::deletePhoto()](src/Service/SpotService.php#L159) | Wybór treści powiadomienia bez łańcucha `if` |
| Typ `never` | [AppController::abort()](src/Controller/AppController.php#L86) | Metoda zawsze rzuca wyjątek, więc kod po niej nie wykona się (np. `find() ?? $this->abort(404)`) |
| Operator `?->` i `??=` | [featured-spot-panel](public/views/partials/featured-spot-panel.html.php#L10), [AppController](src/Controller/AppController.php#L263) | Bezpieczny dostęp do obiektu, który może być `null`, i wartość domyślna |
| Interfejs `JsonSerializable` | [SpotImage](src/Model/SpotImage.php#L13) | Jawnie wybrane pola przekazywane do JavaScriptu |
| Atrybut `#[\SensitiveParameter]` | [Database](src/Database.php#L17) | Hasło do bazy nie trafia do śladu stosu w logu |
| Funkcje strzałkowe `static fn` | widoki i repozytoria | Krótkie przekształcenia w `array_map` i `array_filter` |

### Obsługa błędów

Każdy rodzaj błędu ma jedno, określone zachowanie:

| Sytuacja | Przykład | Co się dzieje |
|---|---|---|
| Błąd po stronie klienta | nieistniejący adres, brak uprawnień, zły identyfikator | Kontroler albo router rzuca `HttpException`, a [ErrorController::show()](src/Controller/ErrorController.php#L27) pokazuje stronę błędu 400–409 (dla Fetch API odpowiedź JSON `{"error": "…"}`) |
| Błąd danych w formularzu | zajęty e-mail, za krótkie hasło, zły plik | Kontroler przechwytuje `UserFacingException` (komunikat jako klucz tłumaczenia) i pokazuje komunikat przy polu |
| Niepoprawne UTF-8 w adresie lub formularzu | bajt `%FF` w polu | [RequestGuard](src/RequestGuard.php#L34) odrzuca żądanie przed routerem: błąd 400 zamiast błędu bazy |
| Podrobione ciasteczko sesji | niedozwolone znaki w `spotscout_session` | [UserSession](src/Service/UserSession.php#L77) pomija ciasteczko i zakłada nową sesję zamiast ostrzeżenia PHP |
| Ostrzeżenie lub notatka PHP | odwołanie do nieistniejącego klucza tablicy | [ErrorHandler](src/ErrorHandler.php#L44) zamienia je na `ErrorException`: żądanie się przerywa, wpis trafia do logu, użytkownik widzi stronę 500 zamiast niepełnej strony |
| Nieprzechwycony wyjątek | brak połączenia z bazą | [ErrorHandler](src/ErrorHandler.php#L28) zapisuje klasę, komunikat i miejsce w logu, potem pokazuje stronę 500 (dla Fetch API odpowiedź JSON `{"error": "…"}`) |
| Błąd krytyczny | brak pamięci | [Funkcja zamykająca](src/ErrorHandler.php#L33) pokazuje stronę 500 zamiast pustej odpowiedzi; PHP sam zapisuje błąd w logu |
| Spodziewana awaria zewnętrzna | niedostępny serwer SMTP, brak uprawnień do katalogu zdjęć | Kod przechwytuje wyjątek w miejscu awarii ([SmtpMailTransport](src/Service/SmtpMailTransport.php#L44), [LocalImageStorage](src/Service/LocalImageStorage.php#L207)): rejestracja kończy się komunikatem, że e-mail nie został wysłany, a formularz pokazuje błąd zapisu |

Operator `@` jest użyty tylko tam, gdzie zaraz potem sprawdzany jest wynik funkcji, np. `@getimagesize()` dla uszkodzonego obrazu. Obsługa błędów działa też w skrypcie CLI [bin/promote-first-admin.php](bin/promote-first-admin.php).

Ustawienia PHP w obrazie: `error_reporting = E_ALL`, `display_errors = Off` (użytkownik nie widzi szczegółów błędu), `log_errors = On`. Log podejrzysz poleceniem `docker compose logs -f php`.

### Funkcje standardowe

| Funkcja | Gdzie | Dlaczego |
|---|---|---|
| `password_hash()`, `password_verify()`, `password_needs_rehash()` | [Authenticator](src/Service/Authenticator.php#L29) (rejestracja i logowanie), [UserCredentials](src/Model/UserCredentials.php#L28) | Hash bcrypt z solą; hasło nigdy nie jest zapisywane ani porównywane jawnie. Hash ze starszymi ustawieniami jest przeliczany po zalogowaniu (patrz [Logowanie i sesja](#logowanie-i-sesja)) |
| `random_bytes()`, `bin2hex()` | [nazwy plików](src/Service/LocalImageStorage.php#L169), token CSRF | Kryptograficznie bezpieczne losowanie |
| `finfo`, `getimagesize()` | [upload](src/Service/ImageFileValidator.php#L32) | Sprawdzenie rzeczywistego typu i treści pliku, a nie tylko rozszerzenia |
| `filter_var()` | e-mail, identyfikatory, współrzędne | Walidacja z gotowymi filtrami `FILTER_VALIDATE_*` |
| `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` | wszystkie widoki | Ochrona przed XSS przy wyświetlaniu danych |
| `mb_strlen()`, `mb_check_encoding()` | [walidacja długości](src/Controller/SecurityController.php#L214), [RequestGuard](src/RequestGuard.php#L34) | Długość w znakach, a nie w bajtach, zgodnie z `maxlength` w formularzu |
| `json_encode(…, JSON_THROW_ON_ERROR \| JSON_HEX_*)` | [Json::encode()](src/View/Json.php#L19) (dane dla JavaScriptu i odpowiedzi API) | Błąd kodowania rzuca wyjątek; znaki `<`, `>`, `&` i cudzysłowy są zakodowane |
| `DateTimeImmutable` | modele | Daty niezmienne po utworzeniu |

### Weryfikacja: brak ostrzeżeń

Pełny zestaw testów to typowy scenariusz i znacznie więcej: rejestracja, logowanie, Explore, upload, moderacja, zgłoszenia, powiadomienia i odpowiedzi błędów 400–409. Testy uruchomiono przy `error_reporting = E_ALL`. Log PHP nie zawierał żadnego ostrzeżenia, notatki ani nieprzechwyconego wyjątku. Dotyczy to bazy z danymi demonstracyjnymi i bez nich. Osobny test obsługi błędów sprawdza wszystkie wiersze tabeli powyżej, także awarię SMTP i brak uprawnień do katalogu zdjęć.

## JavaScript w projekcie

JavaScript w przeglądarce odpowiada za:

- walidację formularzy;
- filtrowanie i paginację listy spotów;
- mapy, galerie i okna dialogowe;
- kadrowanie awatara;
- komunikację z serwerem przez Fetch API.

Nie ma bundlera ani zależności z npm. Jedyna biblioteka to Leaflet z CDN, używany do map.

### Moduły

Kod jest podzielony na moduły ES (`<script type="module">`), które przeglądarka obsługuje natywnie. Każda strona ładuje jeden plik wejściowy. Plik wejściowy importuje potrzebne moduły wspólne z [public/js/modules/](public/js/modules) i łączy je z elementami strony. Moduły nie tworzą zmiennych globalnych i zawsze działają w trybie strict. Dane z PHP trafiają do skryptu przez `<script type="application/json">` i [readPageData()](public/js/modules/page-data.js#L6).

| Moduł wspólny | Odpowiada za | Używają |
|---|---|---|
| [form-validation.js](public/js/modules/form-validation.js) | walidacja formularzy, wspólny wygląd komunikatów, liczenie znaków jak `mb_strlen`, reguła długości z limitem z atrybutu `maxlength` (`maxLengthRule()`), sprawdzanie zdjęć | wszystkie formularze |
| [map.js](public/js/modules/map.js) | mapa z kafelkami OpenStreetMap, wybór lokalizacji kliknięciem, klawiszem Enter (środek widoku) albo wpisanymi współrzędnymi, pinezka z fokusem nad innymi, odczyt i sprawdzenie współrzędnych | dodawanie i edycja spotu, szczegóły, zgłoszenie, Explore, panel moderacji |
| [dialog.js](public/js/modules/dialog.js) | otwieranie i zamykanie okien `<dialog>`, potwierdzenie przed usunięciem | szczegóły spotu, profil, edycja, panel moderacji |
| [carousel.js](public/js/modules/carousel.js) | przewijanie zdjęć w kółko | galeria spotu, galerie i podgląd w panelu moderacji |
| [spot-form.js](public/js/modules/spot-form.js) | formularz spotu (`initSpotForm()`: licznik znaków, mapa zsynchronizowana z polami współrzędnych, walidacja) i reguły nazwy, opisu, kategorii, lokalizacji oraz powodu od moderacji | dodawanie i edycja spotu, szczegóły spotu, rozwiązywanie zgłoszeń kategorii |
| [char-counter.js](public/js/modules/char-counter.js) | licznik znaków pól z `maxlength` | dodawanie i edycja spotu, opis profilu |
| [page-data.js](public/js/modules/page-data.js) | odczyt danych przekazanych przez widok PHP | Explore, szczegóły spotu, profil, panel moderacji |
| [http.js](public/js/modules/http.js) | żądania Fetch API z odpowiedzią JSON: limit czasu, anulowanie, komunikaty dla statusów HTTP | upvote, zakładki, powiadomienia |
| [action-feedback.js](public/js/modules/action-feedback.js) | stan ładowania przycisku i komunikat o wyniku żądania | upvote, zakładki, powiadomienia |
| [toggle-button.js](public/js/modules/toggle-button.js) | przełącznik spotu przez Fetch API: jedna obsługa formularza (delegacja zdarzeń, stan ładowania, komunikaty) i stan przycisku z etykiet `data-*` | upvote, zakładki |

| Plik strony | Strona | Zachowanie |
|---|---|---|
| [register.js](public/js/register.js), [login.js](public/js/login.js) | rejestracja, logowanie | walidacja formularza |
| [explore.js](public/js/explore.js) | Explore | łączy [explore-map.js](public/js/explore-map.js) (pinezki), [explore-filters.js](public/js/explore-filters.js) (wyszukiwanie, kategorie, minimalna liczba głosów, sortowanie, promień od punktu na mapie) i [explore-pagination.js](public/js/explore-pagination.js) (strony kart) |
| [add-spot.js](public/js/add-spot.js), [edit-spot.js](public/js/edit-spot.js) | dodawanie i edycja spotu | wspólny `initSpotForm()`: wybór lokalizacji na mapie albo przez wpisanie współrzędnych (pinezka podąża za polami), licznik znaków, walidacja; dodawanie sprawdza też zdjęcia, edycja powód zmian i usuwanie zdjęć |
| [spot-details.js](public/js/spot-details.js) | szczegóły spotu | galeria i podgląd, zgłoszenie z mapą proponowanej lokalizacji, usuwanie zdjęć, dodawanie zdjęć z limitem 5 własnych |
| [profile.js](public/js/profile.js) | profil | edycja opisu, kadrowanie awatara na `<canvas>` (przeciąganie i powiększenie), potwierdzenie usunięcia spotu |
| [admin-moderation.js](public/js/admin-moderation.js) | panele administratora i moderatora | mapy oczekujących spotów i zgłoszeń, galerie z podglądem, walidacja powodów i wiadomości |
| [upvotes.js](public/js/upvotes.js), [bookmarks.js](public/js/bookmarks.js), [site-header.js](public/js/site-header.js), [theme.js](public/js/theme.js) | wiele stron | upvote, zakładki i powiadomienia przez Fetch API, wysokość nagłówka, ponowne wczytanie strony przywróconej przyciskiem Wstecz, przełącznik motywu |

Jedynym zwykłym skryptem jest krótki skrypt motywu wpisany w `<head>` ([head.html.php](public/views/partials/head.html.php#L23)). Musi ustawić motyw przed pierwszym wyświetleniem strony, a moduły uruchamiają się dopiero po wczytaniu dokumentu (szczegóły w sekcji [Motyw jasny i ciemny](#motyw-jasny-i-ciemny)). Leaflet ładuje się z `defer`, więc nie blokuje wyświetlania strony. Mimo to wykonuje się przed modułami, które korzystają z obiektu `L`.

```mermaid
flowchart LR
    explore[explore.js] --> exploreMap[explore-map.js]
    explore --> filters[explore-filters.js]
    explore --> pagination[explore-pagination.js]
    pages[add-spot.js / edit-spot.js] --> spotForm[spot-form.js]
    spotForm --> map[map.js]
    details[spot-details.js] --> map
    details --> spotForm
    details --> dialog[dialog.js]
    details --> carousel[carousel.js]
    moderation[admin-moderation.js] --> carousel
    moderation --> spotForm
    exploreMap --> map
    spotForm --> validation[form-validation.js]
    pages --> validation
    details --> validation
    moderation --> validation
    auth[register.js / login.js] --> validation
    profile[profile.js] --> validation
    profile --> dialog
    toggles[upvotes.js / bookmarks.js] --> toggle[toggle-button.js]
    toggle --> feedback[action-feedback.js]
    toggles --> http[http.js]
    header[site-header.js] --> feedback
    header --> http
    feedback --> http
```

### Obsługa zdarzeń

| Zdarzenie | Gdzie | Do czego |
|---|---|---|
| `submit` | [walidacja](public/js/modules/form-validation.js#L135), [upvote i zakładki](public/js/modules/toggle-button.js#L36), [oznaczanie powiadomień](public/js/site-header.js#L176), [potwierdzenia](public/js/modules/dialog.js#L35) | zatrzymanie formularza z błędami albo wysłanie go przez Fetch API. Upvote i zakładki obsługuje jeden nasłuchiwacz na dokumencie dla wszystkich kart (delegacja zdarzeń) |
| `input`, `change` | [walidacja](public/js/modules/form-validation.js#L153), [filtry Explore](public/js/explore-filters.js#L112), licznik znaków | komunikat znika w trakcie poprawiania pola; wyniki filtrują się podczas pisania |
| `click` | mapy Leaflet, galerie, okna `<dialog>`, paginacja | wybór lokalizacji, przewijanie zdjęć, zamknięcie podglądu kliknięciem w tło |
| `toggle` | [powiadomienia](public/js/site-header.js#L82), panel filtrów | pobranie powiadomień przy otwarciu `<details>`, anulowanie żądania przy zamknięciu |
| `visibilitychange` | [powiadomienia](public/js/site-header.js#L88) | odświeżenie licznika na dzwonku po powrocie do karty przeglądarki |
| `keydown` | [panel moderacji](public/js/admin-moderation.js#L80), [mapy](public/js/modules/map.js#L78), [kadr awatara](public/js/profile.js#L96), [menu nagłówka](public/js/site-header.js#L209) | podgląd zdjęcia klawiszem Enter lub spacją, wybór punktu na mapie klawiszem Enter, przesuwanie kadru strzałkami, zamknięcie menu klawiszem Escape |
| `focusin`, `focusout` | [pinezki](public/js/modules/map.js#L51) | pinezka z fokusem wysuwa się nad sąsiednie |
| `pointerdown`, `pointermove`, `pointerup`, `pointercancel` | [kadrowanie awatara](public/js/profile.js#L92) | przeciąganie kadru myszą, palcem lub rysikiem |
| `resize`, `scroll` (`passive`) | [panel filtrów](public/js/explore-filters.js#L99) | pozycja panelu pod przyciskiem |
| `change` na `matchMedia` | [motyw](public/js/theme.js#L56) | motyw systemowy zmieniony przy otwartej stronie |
| `storage` | [motyw](public/js/theme.js#L62) | motyw zmieniony w innej karcie tej samej witryny |
| `pageshow` (`persisted`) | [nagłówek](public/js/site-header.js#L227) | strona zalogowanego użytkownika przywrócona przyciskiem Wstecz z bfcache wczytuje się ponownie (patrz [Wylogowanie](#wylogowanie)) |
| własne zdarzenie `spot-upvote-updated` | [wysyłane](public/js/upvotes.js#L37), [odbierane](public/js/explore-filters.js#L88) | po głosie filtry i sortowanie uwzględniają nową liczbę głosów, bez wiązania modułów ze sobą |
| własne zdarzenie `spot-bookmark-updated` | [wysyłane](public/js/bookmarks.js#L30), [odbierane](public/js/profile.js#L250) | licznik w nagłówku „Zapisane spoty” na profilu |

### Manipulacja DOM

- Treść od użytkowników trafia do strony wyłącznie przez `textContent` i `document.createElement()`. W kodzie nie ma `innerHTML`, więc tytuł spotu ani treść powiadomienia nie mogą wstrzyknąć HTML.
- Skrypty budują z elementów DOM:
  - listę powiadomień z ukrytymi polami formularza „oznacz jako przeczytane” ([site-header.js](public/js/site-header.js#L95));
  - przyciski paginacji z `aria-current` ([explore-pagination.js](public/js/explore-pagination.js#L67));
  - komunikaty błędów pól;
  - podpis autora zdjęcia z linkiem do profilu;
  - dymki na mapie.
- Sortowanie przestawia istniejące karty przez `appendChild()` ([explore-filters.js](public/js/explore-filters.js#L246)), bez ponownego tworzenia HTML. Filtry i paginacja ukrywają karty atrybutem `hidden`.
- Stan interfejsu jest widoczny dla czytników ekranu dzięki atrybutom:
  - `aria-invalid` i `aria-describedby` przy błędach;
  - `aria-pressed` na przyciskach upvote i zakładki oraz na przełączniku motywu;
  - `aria-busy` podczas żądania Fetch.
- Fraza i kategorie trafiają do adresu przez `history.replaceState()`, bez przeładowania strony.
- Wysokość nagłówka trafia do zmiennej CSS `--site-header-height` przez `ResizeObserver`.

### Walidacja po stronie klienta

[enableValidation()](public/js/modules/form-validation.js#L124) przyjmuje formularz i listę reguł. Komunikat błędu jest tym samym elementem, który renderuje serwer ([FormErrors](src/View/FormErrors.php)):

- `<p class="field-error" id="{pole}-error">` pod polem;
- `aria-invalid="true"` na polu;
- identyfikator komunikatu na początku `aria-describedby`.

Błąd z JavaScriptu i błąd z serwera wyglądają więc tak samo, a czytnik ekranu odczyta każdy z nich przy wejściu w pole.

- **Kiedy pojawia się błąd:**
  - przy wysłaniu formularza sprawdzane są wszystkie pola, a fokus trafia do pierwszego błędnego;
  - po opuszczeniu zmienionego pola sprawdzane jest to pole;
  - podczas pisania błąd znika, gdy wartość stanie się poprawna.

  Komunikat z serwera, którego przeglądarka nie może sprawdzić (np. „Ta nazwa użytkownika jest już zajęta”), znika dopiero po zmianie pola.
- **Te same reguły co na serwerze:**
  - długość liczona w znakach przez [charLength()](public/js/modules/form-validation.js#L24), czyli `[...value].length` zamiast `length`. Emoji to 1 znak, jak w `mb_strlen()`;
  - tekst przycinany tymi samymi znakami co `trim()` w PHP ([fieldText()](public/js/modules/form-validation.js#L32));
  - te same komunikaty co w kontrolerach;
  - limity długości reguły czytają z atrybutu `maxlength` ([maxLengthRule()](public/js/modules/form-validation.js#L53)), który widok ustawia ze stałej kontrolera. Limit jest więc zapisany tylko w PHP.
- **Działanie bez JavaScriptu:** skrypt sam dodaje `novalidate`. Bez JavaScriptu działają więc atrybuty HTML (`required`, `maxlength`, `type="email"`) i walidacja na serwerze. Serwer zawsze sprawdza wszystkie dane, a walidacja w przeglądarce tylko pokazuje błąd przed wysłaniem.

| Formularz | Reguły w przeglądarce | Odpowiednik na serwerze |
|---|---|---|
| Rejestracja | nazwa 1–100 znaków; e-mail ≤ 100 znaków w poprawnym formacie (Constraint Validation API, a wzorzec dodatkowo odrzuca np. `a@localhost`, jak `FILTER_VALIDATE_EMAIL`); hasło od 8 znaków do 72 bajtów (`TextEncoder`); zgodne hasła; akceptacja regulaminu | [SecurityController::register()](src/Controller/SecurityController.php#L99) |
| Logowanie | login i hasło niepuste; `maxlength` 255 i 4096 | [SecurityController::login()](src/Controller/SecurityController.php#L60) (dane sprawdza tylko serwer) |
| Dodanie spotu | nazwa 1–150 znaków, opis ≤ 2000, co najmniej jedna kategoria, 1–5 zdjęć JPEG/PNG po ≤ 5 MB, lokalizacja na mapie | [readSpotForm()](src/Controller/SpotController.php#L564), [LocalImageStorage](src/Service/LocalImageStorage.php#L50), [ImageFileValidator](src/Service/ImageFileValidator.php#L32) |
| Edycja spotu | jak wyżej (bez zdjęć) oraz szerokość −90…90 i długość −180…180; powód zmian, gdy edytuje moderacja | [SpotController::edit()](src/Controller/SpotController.php#L135) |
| Zgłoszenie spotu | typ; pinezka dla typu „Lokalizacja”; co najmniej jedno zdjęcie dla typu „Zdjęcie”; opis 1–2000 znaków | [SpotController::report()](src/Controller/SpotController.php#L183) |
| Dodawanie zdjęć do spotu | jak przy dodaniu spotu oraz limit 5 własnych zdjęć przy spocie (liczba wolnych miejsc w `data-remaining-slots`) | [contribute()](src/Controller/SpotController.php#L202) |
| Opis profilu, awatar | opis ≤ 500 znaków; awatar to JPEG/PNG, który przeglądarka potrafi wyświetlić | [ProfileController](src/Controller/ProfileController.php#L58) |
| Usunięcie spotu lub zdjęcia, moderacja, zgłoszenia | powód lub wiadomość 1–1000 znaków; co najmniej jedna kategoria przy zmianie kategorii | [deletePhoto()](src/Controller/SpotController.php#L160), [ModerationController](src/Controller/ModerationController.php#L58) |

Przy błędzie zdjęcia komunikat serwera jest poprzedzony nazwą pliku, np. `duze.png: Zdjęcie musi mieć maksymalnie 5 MB.` Przeglądarka sprawdza rozmiar, rozszerzenie i typ pliku. To, czy plik jest naprawdę obrazem i czy nie ma za dużych wymiarów, sprawdza serwer (patrz [Przesyłanie zdjęć](#przesyłanie-zdjęć)). Akceptację regulaminu przy rejestracji sprawdza teraz także serwer, bo atrybut `required` da się obejść.

### Fetch API

Upvote, zakładki i powiadomienia komunikują się z serwerem bez przeładowania strony. Opis endpointów, statusów HTTP i stanów interfejsu jest w sekcji [Fetch API (AJAX)](#fetch-api-ajax).

### Pamięć podręczna przeglądarki

Moduły importują inne pliki bez parametru wersji (`?v=…`). Dlatego nginx wysyła dla plików `.js` i `.css` nagłówek `Cache-Control: no-cache` ([spotscout-app.conf](docker/nginx/snippets/spotscout-app.conf)). Przeglądarka przy każdym wczytaniu sprawdza, czy plik się zmienił (odpowiedź `304`, gdy nie), więc po zmianie kodu nie zostaje stara wersja modułu. W istniejącym środowisku nową konfigurację włącza `docker compose up -d --build server` (usługa z nginx nazywa się `server`).

### Weryfikacja

Zachowanie sprawdzono w Chrome bez interfejsu (Playwright) na bazie z danymi demonstracyjnymi:

- 21 stron otwartych jako gość, użytkownik, moderator i administrator, bez błędów w konsoli;
- każdy formularz z tabeli wysłany z błędnymi danymi, potem poprawiony i wysłany poprawnie;
- filtry, sortowanie i paginacja Explore;
- upvote i powiadomienia przez Fetch API;
- galerie, okna dialogowe i kadrowanie awatara;
- przełącznik motywu;
- strona z wyłączonym JavaScriptem.

## Fetch API (AJAX)

Cztery częste i drobne akcje wysyłają żądanie przez Fetch API, a interfejs aktualizuje się danymi z odpowiedzi JSON, bez przeładowania strony. Użytkownik zostaje w tym samym miejscu:

- przy przewiniętej liście spotów;
- z otwartym menu powiadomień;
- z ustawionymi filtrami.

Formularze z plikami i dłuższe procesy (dodanie spotu, edycja, moderacja) wysyłają się zwykłym POST-em z przekierowaniem (wzorzec Post/Redirect/Get).

### Endpointy

| Akcja | Żądanie | Dane wysyłane | Odpowiedź 200 (JSON) | Co się zmienia w interfejsie |
|---|---|---|---|---|
| Lista powiadomień | `GET /notifications/unread` | brak | `{"count": 2, "notifications": [{"id": 7, "message": "…", "createdAt": "2026-12-04T10:00:00+00:00", "createdAtLabel": "04.12.2026 10:00"}]}` | lista w menu i licznik na dzwonku ([site-header.js](public/js/site-header.js#L149)) |
| Oznaczenie jako przeczytane | `POST /notifications/read` | `_csrf_token`, `notification_ids[]` | `{"marked": 2, "count": 0}` | pusta lista i ukryty licznik ([site-header.js](public/js/site-header.js#L176)). Gdy `count > 0` (w międzyczasie przyszło nowe powiadomienie), menu od razu je pobiera |
| Upvote | `POST /spot/upvote/{id}` | `_csrf_token` | `{"upvoted": true, "count": 4}` | przycisk, licznik głosów, filtr i sortowanie Explore ([upvotes.js](public/js/upvotes.js#L41)) |
| Zakładka | `POST /spot/bookmark/{id}` | `_csrf_token` | `{"bookmarked": true}` | przycisk i licznik „Zapisane spoty” na profilu ([bookmarks.js](public/js/bookmarks.js#L17)) |

Serwer odpowiada JSON-em, gdy żądanie ma nagłówek `Accept: application/json` ([AppController::wantsJson()](src/Controller/AppController.php#L99)). Te same adresy obsługują zwykłe formularze. Bez JavaScriptu akcje działają przez POST z przekierowaniem, a lista powiadomień jest renderowana w nagłówku przez serwer.

### Statusy HTTP i to, co widzi użytkownik

| Status | Kiedy | Odpowiedź serwera | Komunikat w interfejsie |
|---|---|---|---|
| 200 | sukces | dane z tabeli powyżej | np. „Dodano upvote.”, „Zapisano spot.”; znika po 4 s |
| 401 | sesja wygasła albo wylogowanie w innej karcie | `{"error": "Ta funkcja jest dostępna po zalogowaniu."}` | „Sesja wygasła. Zaloguj się ponownie.” z linkiem do logowania |
| 403 | zły albo wygasły token CSRF | `{"error": "Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. …"}` | komunikat z serwera |
| 404 | spot nie istnieje albo użytkownik nie może go zobaczyć | `{"error": "Spot o tym identyfikatorze nie istnieje."}` | komunikat z serwera |
| 405 | zła metoda HTTP | `{"error": "…"}` i nagłówek `Allow` | interfejs zawsze używa właściwej metody |
| 409 | głos na spot oczekujący na weryfikację | `{"error": "Spot oczekuje na weryfikację i nie można go jeszcze oceniać."}` | komunikat z serwera |
| 500 | błąd serwera, np. brak połączenia z bazą | `{"error": "Wystąpił nieoczekiwany błąd serwera. …"}` ([index.php](public/index.php#L60)) | „Błąd serwera (HTTP 500). Spróbuj ponownie za chwilę.” |
| brak odpowiedzi | brak sieci albo wyłączony serwer | brak | „Brak połączenia z serwerem. Sprawdź internet i spróbuj ponownie.” |
| brak odpowiedzi | serwer nie odpowiada przez 10 s | brak | „Serwer nie odpowiada. Spróbuj ponownie za chwilę.” |
| 200 bez poprawnego JSON | np. strona błędu serwera pośredniczącego | brak | „Serwer zwrócił nieprawidłową odpowiedź.” |

### Jak działa żądanie

- **Wspólna funkcja:** wszystkie żądania przechodzą przez [requestJson()](public/js/modules/http.js#L40), która:
  - ustawia `Accept: application/json`, `credentials: 'same-origin'` i `cache: 'no-store'`;
  - odczytuje JSON i przy statusie spoza 2xx rzuca `HttpError` ze statusem i komunikatem z powyższej tabeli ([errorMessage()](public/js/modules/http.js#L95)).

  Każdy plik sprawdza jeszcze strukturę danych przed użyciem, np. czy `upvoted` to wartość logiczna, a `count` liczba całkowita.
- **Stan ładowania:**
  - przycisk zablokowany (bez podwójnego wysłania), z atrybutem `aria-busy` i animowaną ikoną;
  - komunikat „Zapisywanie głosu…” albo „Zapisywanie…”;
  - w menu napis „Ładowanie powiadomień…”;
  - przycisk „Oznacz jako przeczytane” zablokowany do czasu odpowiedzi.
- **Sukces i błąd:**
  - komunikat sukcesu ma `role="status"` i znika po 4 s ([action-feedback.js](public/js/modules/action-feedback.js));
  - błąd ma `role="alert"` i zostaje do następnej próby;
  - błąd w menu powiadomień ma przycisk „Spróbuj ponownie”, a przy wygasłej sesji link do logowania;
  - stan przycisku i liczniki zmieniają się dopiero po udanej odpowiedzi, więc błąd nie zostawia fałszywego stanu.
- **Limit czasu i anulowanie:**
  - żądanie przerywa się po 10 s (`AbortController`);
  - ponowne otwarcie menu anuluje poprzednie pobieranie, więc starsza odpowiedź nie nadpisze nowszej;
  - zamknięcie menu i oznaczanie jako przeczytane też anulują trwające pobieranie listy.
- **Odświeżenie w tle:** po powrocie do karty przeglądarki (`visibilitychange`, najwyżej raz na 30 s) licznik na dzwonku pobiera się ponownie, bez komunikatu ładowania.
- **Bezpieczeństwo:**
  - żądania POST wysyłają token CSRF z formularza (`FormData`);
  - dane z odpowiedzi trafiają do strony przez `textContent`;
  - zakładki sprawdzają teraz, czy użytkownik może zobaczyć spot. Wcześniej dało się zapisać cudzy spot oczekujący na weryfikację, podając jego identyfikator. Teraz serwer zwraca 404, tak jak przy upvote.

Przykłady do sprawdzenia (ciasteczko sesji z przeglądarki, token CSRF z formularza na stronie):

```bash
curl -ik -H "Accept: application/json" https://localhost:8443/notifications/unread           # 401 jako JSON bez sesji
curl -ik -H "Accept: application/json" -b "__Host-spotscout_session=…" -d "_csrf_token=…" https://localhost:8443/spot/bookmark/4
curl -ik -H "Accept: application/json" -b "__Host-spotscout_session=…" -d "_csrf_token=zly" https://localhost:8443/spot/upvote/4  # 403 jako JSON
```

### Weryfikacja Fetch API

- **W przeglądarce** (Chrome, Playwright). Odpowiedzi serwera podmieniano, żeby wywołać każdy wiersz tabeli statusów:
  - widoczny stan ładowania przy wstrzymanej odpowiedzi;
  - błąd 500 jako strona HTML i błąd 502;
  - brak sieci i przekroczenie limitu 10 s;
  - niepoprawny JSON;
  - prawdziwe 401, 403, 404 i 409 z serwera;
  - wyścig dwóch żądań listy;
  - ponowienie po błędzie;
  - oznaczenie powiadomień, gdy w trakcie przychodzi nowe;
  - odświeżenie licznika po powrocie do karty.
- **`curl`:** każdy endpoint z każdym statusem, odpowiedź JSON przy wyłączonej bazie (500) oraz przekierowanie dla formularza bez JavaScriptu.

## Design

Interfejs ma jeden spójny język wizualny, dopasowany do tematyki. Lokacje pokazują zdjęcia na kafelkach i w nagłówku spotu, mapa jest w centrum Explore, a akcje są w okrągłych przyciskach na zdjęciu. Całość opiera się na:

- niebieskim kolorze marki;
- pigułkowych przyciskach i etykietach;
- białych kartach z zaokrągleniem 1 rem na jasnoszarym tle (w ciemnym motywie granatowe karty na prawie czarnym tle).

Wszystkie wartości wyglądu są tokenami (zmiennymi CSS) w jednym pliku. Pozostałe arkusze używają wyłącznie tokenów.

### Arkusze CSS

| Plik | Zawartość |
|---|---|
| [tokens.css](public/css/tokens.css) | tokeny: kolory (jasny i ciemny motyw), czcionka i skala rozmiarów, odstępy, rozmiary elementów, promienie, cienie, czas animacji, warstwy (`z-index`) |
| [base.css](public/css/base.css) | czcionka Inter (`@font-face`), elementy HTML, nagłówki, linki, fokus, klasy pomocnicze |
| [layout.css](public/css/layout.css) | kontener strony, nagłówek z wyszukiwarką, panelem filtrów i powiadomieniami, dolna nawigacja, stopka, strony powitania i logowania |
| [components.css](public/css/components.css) | komponenty wielokrotnego użytku (tabela niżej) |
| [pages.css](public/css/pages.css) | style poszczególnych widoków: Explore, szczegóły spotu, formularze spotu, profil, powiadomienia, panele moderacji, strona błędu |

[head.html.php](public/views/partials/head.html.php) ładuje je w tej kolejności, więc każdy kolejny arkusz korzysta z poprzednich. Każdy selektor jest zdefiniowany w jednym pliku, a ta sama właściwość tego samego selektora nie powtarza się. W CSS nie ma `!important`.

### Paleta

| Token | Jasny motyw | Ciemny motyw | Zastosowanie |
|---|---|---|---|
| `--color-brand` | `#2563eb` | `#60a5fa` | linki, ikony, obramowania i tekst aktywnych elementów, fokus |
| `--color-brand-fill` | `#2563eb` | `#2563eb` | tło pod białym tekstem: przyciski główne, zaznaczone pigułki, aktywna strona paginacji, przycisk „Dodaj” |
| `--color-text` | `#182230` | `#f7f9fc` | tekst |
| `--color-muted` | `#667085` | `#94a3b8` | tekst pomocniczy, metadane |
| `--color-surface` | `#ffffff` | `#1e293b` | karty, nagłówek, okna |
| `--color-background` | `#f4f7fb` | `#0f172a` | tło strony i pól formularzy |
| `--color-border` | `#e2e8f0` | `#334155` | obramowania |
| `--color-danger` | `#b42318` | `#fda29b` | błędy, usuwanie |
| `--color-success` | `#067647` | `#75e0a7` | potwierdzenia, status „Zatwierdzony” |
| `--color-warning` | `#805b00` | `#fedf89` | status „Oczekuje na weryfikację” |
| `--color-on-image`, `--color-chip` | biały, jasny chip | bez zmian | tekst i etykiety na zdjęciach |

Każdy kolor statusu ma też tło (`-surface`) i obramowanie (`-border`). W ciemnym motywie są wyliczane przez `color-mix()`, więc pozostają czytelne na ciemnym tle. Kolor marki ma dwa tokeny, bo w ciemnym motywie jeden odcień nie wystarcza do tekstu i do tła przycisków (patrz [Kontrast w obu motywach](#kontrast-w-obu-motywach)).

### Typografia

- **Czcionka:** Inter, zmienna (grubości 400–800), dostarczana z aplikacją ([public/fonts/inter/](public/fonts/inter), licencja SIL OFL):
  - dwa pliki `woff2`: znaki łacińskie i łacińskie rozszerzone z polskimi literami, łącznie 133 KB;
  - `font-display: swap` i wstępne wczytanie (`preload`), więc tekst jest widoczny od razu;
  - tekst wygląda tak samo na każdym systemie, a nie raz jak Segoe UI, a raz jak San Francisco.
- **Skala rozmiarów:**

| Token | Rozmiar | Zastosowanie |
|---|---|---|
| `--font-size-2xs` | 11 px | liczniki na ikonach, podpisy dolnej nawigacji |
| `--font-size-xs` | 12 px | etykiety nad tytułami, nagłówki tabel, statusy |
| `--font-size-sm` | 14 px | przyciski, metadane, podpowiedzi, komunikaty |
| `--font-size-base` | 16 px | tekst i pola formularzy (na iPhonie pole poniżej 16 px powiększa stronę) |
| `--font-size-lg` | 18 px | nagłówki sekcji i tytuły kafelków |
| `--font-size-xl` | 20 px | tytuły okien, logo |
| `--font-size-2xl` | 24 px | tytuł wyróżnionego spotu |
| `--font-size-3xl` | 24–36 px (płynnie) | tytuł strony (`h1`) |
| `--font-size-4xl` | 32–48 px | logowanie i rejestracja |
| `--font-size-display` | 30–56 px | strona powitalna |

Grubości (`--font-weight-*`: 400, 500, 600, 700, 800), interlinie (1,2 / 1,4 / 1,6) i odstępy między literami też są tokenami.

### Odstępy, rozmiary i kształty

- **Odstępy:** skala co 4 px, `--space-1` (4 px), `--space-2` (8 px), `--space-3` (12 px), `--space-4` (16 px), `--space-5` (20 px), `--space-6` (24 px), `--space-8` (32 px), `--space-12` (48 px), `--space-16` (64 px), `--space-20` (80 px). `padding`, `margin` i `gap` używają tylko tej skali.
- **Margines i rytm strony:**
  - treść ma 16 px marginesu od krawędzi ekranu, tak samo jak nagłówek;
  - zawartość ma najwyżej 76 rem szerokości;
  - pierwszy element każdej strony jest 24 px pod nagłówkiem.
- **Wysokość elementów sterujących:** przyciski, pola i okrągłe ikony mają 44 px (`--size-control`), czyli minimalny rozmiar celu dotykowego. Zwarte pola w panelu filtrów i paginacji mają 40 px.
- **Promienie:**
  - `--radius-sm` (8 px): pola, miniatury;
  - `--radius-md` (16 px): karty i okna;
  - `--radius-lg` (20 px): wyróżniony spot, dolna nawigacja;
  - `--radius-pill`: przyciski i etykiety;
  - `--radius-round`: awatary i okrągłe przyciski.
- **Cienie i warstwy:** cienie mają role (karta, przycisk na zdjęciu, okno, pływający przycisk). Warstwy `z-index` mają nazwy (`--z-header`, `--z-filter-panel`…), więc kolejność nakładania jest opisana w jednym miejscu.

### Punkty łamania

| Szerokość | Co się zmienia |
|---|---|
| poniżej 30rem (480 px) | wąskie telefony: 2 kolumny kategorii w filtrach, węższe marginesy kafelków, nagłówek publicznego profilu w jednej kolumnie |
| poniżej 48rem (768 px) | telefony: dolna nawigacja zamiast menu w nagłówku (dzwonek powiadomień zostaje w nagłówku), tabela użytkowników jako karty, zakładki paneli w dwóch kolumnach, wyszukiwarka w drugim wierszu, zdjęcie wyróżnionego spotu nad formularzem logowania, jednokolumnowe akcje moderacji |
| 48–70rem | węższy komputer: nawigacja w drugim wierszu nagłówka |
| od 70rem (1120 px) | cały nagłówek w jednym wierszu |
| wysokość poniżej 30rem (np. telefon w poziomie) | nagłówek przewija się ze stroną, a dolna nawigacja pokazuje same ikony (patrz [Responsywność](#responsywność)) |

### Komponenty

| Komponent | Klasy | Gdzie |
|---|---|---|
| Przycisk | `.btn` z wariantami `.btn-primary`, `.btn-outline`, `.btn-danger`, `.btn-block` | wszystkie widoki |
| Okrągły przycisk akcji | `.spot-upvote-button`, `.spot-bookmark-button`, `.spot-delete-icon`, `.spot-gallery-delete` (wspólny kształt, kolory marki albo „danger”) | kafelki, nagłówek spotu, galeria, profil |
| Kafelek spotu | [partials/spot-card.html.php](public/views/partials/spot-card.html.php): zdjęcie z kategoriami, tytuł, współrzędne, stopka z liczbą głosów (ikona SVG) i „Zobacz spot”, warianty dla Explore, moich spotów (status i powód odrzucenia), zapisanych i publicznego profilu | Explore, profil, publiczny profil |
| Karta | `.content-card`, karty profilu, zgłoszeń i moderacji | wszystkie widoki |
| Etykiety | `.badge` (kategoria na zdjęciu), `.spot-status-badge` z `.status-pending/-rejected/-approved`, `.role-badge`, `.radar-status` (napis nad tytułem), `.eyebrow-label` | kafelki, szczegóły, profil, panele |
| Statystyka w pigułce | `.profile-stat`, `.public-profile-stat`, `.spot-hero-upvote-stat` | profil, publiczny profil, nagłówek spotu |
| Komunikat | `.form-success`, `.form-warning`, `.form-error`/`.form-errors`, `.profile-alert` (kolory statusów) | logowanie, rejestracja, formularze spotu, profil, szczegóły |
| Pole formularza | jedna reguła dla pól tekstowych, list i obszarów tekstu, `.field-error`, `.char-counter`, `.upload-dropzone`, pigułki kategorii | wszystkie formularze |
| Okno dialogowe | `.spot-dialog`, `.gallery-delete-dialog`, `.avatar-dialog` (wspólne tło, cień, zaokrąglenie, tytuł) | szczegóły spotu, profil |
| Podgląd zdjęcia | `.spot-lightbox`, `.pending-image-lightbox`, `.pending-contribution-lightbox` | galeria, panele moderacji |
| Zakładki, tabela, paginacja | `.panel-tabs`, `.admin-table`, `.explore-pagination` | panele, Explore |

### Style inline

Widoki nie mają bloków `<style>` ani atrybutów `style` z wyglądem. Jedyny wyjątek to adres zdjęcia z bazy, przekazywany jako zmienna CSS, np. `style="--spot-card-image: url('…')"`. Wygląd (rozmiar, kadrowanie, tło zastępcze) i tak definiuje arkusz.

JavaScript zmienia styl tylko w dwóch miejscach:

- pozycja panelu filtrów pod przyciskiem, liczona w chwili otwarcia;
- zmienna `--site-header-height` z wysokością nagłówka.

Pozostałe zmiany wyglądu z JavaScriptu to klasy, np. `.is-picking-location` dla kursora wyboru punktu na mapie.

### Weryfikacja designu

- **Skrypt kontrolny** sprawdza 25 reguł. Wynik: wszystkie spełnione.
  - Kolory występują tylko w `tokens.css`.
  - Nie ma `!important`.
  - Rozmiary i grubości czcionki, odstępy, promienie, cienie i warstwy pochodzą z tokenów.
  - Są tylko trzy punkty łamania.
  - Nie ma zdublowanych reguł.
  - Każda klasa z CSS jest używana w widokach albo w JS.
  - Atrybuty `style` są użyte tylko w opisanym wyjątku.
  - Nie ma emoji zamiast ikon.
- **Regresja wizualna.** Porównano zrzuty przed zmianą i po niej:
  - 19 stron w 4 wariantach (komputer i telefon, jasny i ciemny motyw);
  - 7 stanów interfejsu: panel filtrów, menu powiadomień, okno zgłoszenia, edycja opisu, podgląd zdjęcia, formularze z błędami.

  Każdą różnicę obejrzano: zostały tylko zamierzone zmiany z listy niżej.
- **Walidator W3C** (CSS i HTML) nie zgłasza błędów.

Zmiany widoczne po ujednoliceniu:

- czcionka Inter na każdym systemie;
- przyciski i pola o jednej wysokości 44 px;
- margines 16 px na telefonie zamiast 6 px;
- jeden wygląd kafelka na wszystkich listach;
- status spotu wewnątrz kafelka i pełny powód odrzucenia (wcześniej był ucięty);
- ikona SVG zamiast emoji 👍;
- jednakowy odstęp tytułu strony od nagłówka;
- komunikaty w kolorach statusów;
- ciemniejsze tła przycisków usuwania w ciemnym motywie;
- strona powitalna mieści się na ekranie bez przewijania.

## Responsywność

Style są pisane od telefonu w górę (mobile first). Bazowe reguły opisują wąski ekran, a media queries dokładają zmiany dla szerszych ekranów. Układy rozciągają się płynnie między punktami łamania, więc nie są dopasowane do kilku konkretnych urządzeń.

### Widoki na telefonie, tablecie i komputerze

| Widok | Telefon (poniżej 768 px) | Tablet (768–1119 px) | Komputer (od 1120 px) |
|---|---|---|---|
| Explore | wyszukiwarka w drugim wierszu nagłówka, mapa na całą szerokość, kafelki w jednej kolumnie, dolna nawigacja z przyciskiem „Dodaj” | 2–3 kolumny kafelków (zależnie od szerokości), menu konta w drugim wierszu nagłówka, pływający przycisk „Dodaj spot” | 3 kolumny kafelków, cały nagłówek w jednym wierszu, wyższa mapa |
| Szczegóły spotu | przyciski akcji nad tytułem, galeria z wąskimi strzałkami, kafelki informacji jeden pod drugim, formularz zdjęć na całą szerokość | kafelki informacji w 3 kolumnach, przyciski akcji w rogu zdjęcia | jak na tablecie, większa galeria |
| Dodawanie i edycja spotu | pola i mapa na całą szerokość, pigułki kategorii zawijają się | formularz o stałej szerokości na środku | jak na tablecie |
| Profil | awatar nad danymi, przycisk wylogowania w karcie profilu, kafelki w jednej kolumnie | 2–3 kolumny kafelków | 3 kolumny kafelków |
| Panel administratora i moderatora | zakładki w dwóch kolumnach, użytkownicy jako karty z podpisanymi polami, akcje moderacji jedna pod drugą | tabela użytkowników, mapa obok zdjęć oczekującego spotu | jak na tablecie |
| Logowanie, rejestracja, strona główna | zdjęcie wyróżnionego spotu jako pasek nad formularzem | dwie kolumny: formularz i zdjęcie | jak na tablecie |

Na każdej szerokości dostępne są wszystkie funkcje. Na telefonie dzwonek powiadomień jest w nagłówku obok przełącznika motywu, a lista powiadomień otwiera się na całą szerokość pod nagłówkiem. Wylogowanie i przejście do panelu są w karcie profilu.

### Zrzuty ekranu

| Widok | Telefon (390 px) | Tablet (820 px) | Komputer (1440 px) |
|---|---|---|---|
| Explore | <img src="docs/screenshots/explore-phone.jpg" alt="Explore na telefonie" width="160"> | <img src="docs/screenshots/explore-tablet.jpg" alt="Explore na tablecie" width="220"> | <img src="docs/screenshots/explore-desktop.jpg" alt="Explore na komputerze" width="320"> |
| Szczegóły spotu | <img src="docs/screenshots/spot-details-phone.jpg" alt="Szczegóły spotu na telefonie" width="160"> | <img src="docs/screenshots/spot-details-tablet.jpg" alt="Szczegóły spotu na tablecie" width="220"> | <img src="docs/screenshots/spot-details-desktop.jpg" alt="Szczegóły spotu na komputerze" width="320"> |
| Dodawanie spotu | <img src="docs/screenshots/add-spot-phone.jpg" alt="Dodawanie spotu na telefonie" width="160"> | <img src="docs/screenshots/add-spot-tablet.jpg" alt="Dodawanie spotu na tablecie" width="220"> | <img src="docs/screenshots/add-spot-desktop.jpg" alt="Dodawanie spotu na komputerze" width="320"> |
| Profil | <img src="docs/screenshots/profile-phone.jpg" alt="Profil na telefonie" width="160"> | <img src="docs/screenshots/profile-tablet.jpg" alt="Profil na tablecie" width="220"> | <img src="docs/screenshots/profile-desktop.jpg" alt="Profil na komputerze" width="320"> |
| Panel moderatora | <img src="docs/screenshots/moderation-phone.jpg" alt="Panel moderatora na telefonie" width="160"> | <img src="docs/screenshots/moderation-tablet.jpg" alt="Panel moderatora na tablecie" width="220"> | <img src="docs/screenshots/moderation-desktop.jpg" alt="Panel moderatora na komputerze" width="320"> |

Pliki są w [docs/screenshots/](docs/screenshots): sam widok bez przewijania, dane demonstracyjne, jasny motyw.

### Elastyczne układy

- **Siatki dopasowujące liczbę kolumn do szerokości** (`grid-template-columns: repeat(auto-fill, minmax(min(100%, 18rem), 1fr))`). Liczba kolumn wynika z miejsca, bez media query:
  - kafelki spotów ([components.css](public/css/components.css#L381));
  - kafelki informacji o spocie ([pages.css](public/css/pages.css#L323));
  - zdjęcia do moderacji ([pages.css](public/css/pages.css#L996)).

  `min(100%, …)` sprawia, że na wąskim ekranie kolumna nigdy nie jest szersza od kontenera.
- **Flexbox z zawijaniem** (`flex-wrap`): nagłówek ([layout.css](public/css/layout.css#L71)), akcje, pigułki kategorii, paginacja, statystyki profilu.
- **Kontener strony:** `width: calc(100% - 2rem)` i `max-width: 76rem` ([layout.css](public/css/layout.css#L8)), czyli 16 px marginesu na telefonie i ograniczona szerokość tekstu na dużym ekranie.
- **Płynne rozmiary `clamp()`:**
  - tytuły ([tokens.css](public/css/tokens.css#L78));
  - wewnętrzne marginesy kart i okien;
  - wysokość mapy (`min(52vh, 520px)`) i galerii (`min(62vh, 40rem)`).
- **Proporcje i kadrowanie:**
  - `aspect-ratio: 1` dla kadrowania awatara ([pages.css](public/css/pages.css#L731));
  - `object-fit: cover`/`contain` dla zdjęć;
  - `minmax(0, 1fr)` w siatkach, żeby długi tekst (np. adres e-mail) nie rozpychał kolumny.
- **Mapy w osobnym kontekście nakładania** (`isolation: isolate`, [components.css](public/css/components.css#L1068)): pinezki nie przykrywają pływającego przycisku ani nagłówka.

### Media queries i ich uzasadnienie

| Zapytanie | Gdzie | Co zmienia i dlaczego |
|---|---|---|
| `width < 48rem` | [layout.css](public/css/layout.css#L829), [components.css](public/css/components.css#L1121), [pages.css](public/css/pages.css#L1171) | Telefon. Menu w nagłówku nie zmieściłoby się obok wyszukiwarki, więc zastępuje je dolna nawigacja w zasięgu kciuka. Tabela i zakładki paneli zamieniają się w karty i dwie kolumny, bo w bok nic się nie przewija. Akcje w kolumnie |
| `width >= 48rem` | [layout.css](public/css/layout.css#L772), [pages.css](public/css/pages.css#L1158) | Tablet i komputer: menu konta w nagłówku, wyższa mapa, dwie kolumny w karcie oczekującego spotu |
| `48rem <= width < 70rem` | [layout.css](public/css/layout.css#L802) | Węższy komputer i tablet poziomo: logo, wyszukiwarka, dzwonek i menu konta nie mieszczą się w jednym wierszu, więc menu przechodzi do drugiego |
| `width < 30rem` | [layout.css](public/css/layout.css#L1070), [components.css](public/css/components.css#L1220), [pages.css](public/css/pages.css#L1315) | Wąskie telefony (np. 320–360 px): mniejsze marginesy kafelków, 2 kolumny kategorii w filtrach, nagłówek publicznego profilu w jednej kolumnie |
| `height < 30rem` | [layout.css](public/css/layout.css#L1121) | Niski ekran (telefon w poziomie, 375–390 px wysokości): przypięty nagłówek i dolna nawigacja zajmowałyby ponad 40% ekranu. Nagłówek przewija się więc ze stroną, a nawigacja pokazuje same ikony (podpisy zostają dla czytników ekranu) |

### Weryfikacja responsywności

Automatyczny audyt w Chrome przechodzi:

- 18 stron jako gość, użytkownik, moderator i administrator;
- 13 szerokości (320, 360, 390, 414, 480, 600, 768, 820, 1024, 1180, 1280, 1440 i 1920 px);
- 2 telefony w poziomie (667×375 i 844×390).

Na każdej stronie sprawdza:

- czy strona przewija się w bok;
- czy któryś element wystaje poza ekran;
- czy teksty, przyciski i pola na siebie nachodzą (z wyjątkiem licznika na ikonie dzwonka);
- czy tekst jest ucięty;
- czy wewnątrz strony są paski przewijane w bok;
- czy dolna nawigacja zasłania stopkę;
- czy lista powiadomień mieści się na ekranie;
- czy pływający przycisk „Dodaj spot” jest zawsze na wierzchu;
- czy na niskim ekranie nagłówek nie jest przypięty.

Wynik: 270 kombinacji, 0 problemów. Przed poprawkami było ich 5:

1. `/admin` przewijał się w bok przy 320–480 px, bo ukryte etykiety list ról w tabeli wychodziły poza jej przewijany kontener.
2. Zakładki paneli i tabela użytkowników przewijały się w bok.
3. Przy 320 px długa etykieta kategorii nachodziła na przycisk upvote.
4. Na telefonie nie było dostępu do powiadomień.
5. Na tablecie pinezki mapy przykrywały przycisk „Dodaj spot”.

## Motyw jasny i ciemny

Motyw to atrybut `data-theme="light"` albo `data-theme="dark"` na elemencie `<html>`. Wybór użytkownika zapisuje się w `localStorage` pod kluczem `theme`. Bez zapisanego wyboru obowiązuje motyw systemu (`prefers-color-scheme`).

### Jak to działa

1. **Skrypt w `<head>`** ([head.html.php](public/views/partials/head.html.php#L23)) stoi przed arkuszami stylów. Czyta zapisany wybór, a gdy go nie ma, pyta system przez `matchMedia('(prefers-color-scheme: dark)')`. Potem ustawia `data-theme`.
2. **Tokeny CSS.** Blok `[data-theme="dark"]` w [tokens.css](public/css/tokens.css#L150) nadpisuje kolory, cienie i filtr mapy. Arkusze komponentów używają tylko tokenów, więc nie mają osobnych reguł dla motywów. Wyjątek to przełącznik, który w ciemnym motywie przesuwa kółko ([layout.css](public/css/layout.css#L586)). `color-scheme: dark` sprawia, że ciemne są także elementy rysowane przez przeglądarkę: paski przewijania, rozwijane listy i pola wyboru.
3. **[theme.js](public/js/theme.js)** (moduł, po wczytaniu strony) obsługuje:
   - przełącznik: zmienia motyw, zapisuje wybór, ustawia `aria-pressed` i opis „Włącz jasny motyw” / „Włącz ciemny motyw”;
   - zmianę motywu systemu przy otwartej stronie, jeśli użytkownik niczego nie wybrał;
   - zdarzenie `storage`: zmiana motywu w jednej karcie od razu obowiązuje w pozostałych kartach tej samej witryny.

### Który motyw zostanie wybrany

| Zapisany wybór (`localStorage.theme`) | Motyw systemu | Wynik |
|---|---|---|
| `dark` | dowolny | ciemny |
| `light` | dowolny | jasny |
| brak albo inna wartość (np. `blue`) | ciemny | ciemny |
| brak albo inna wartość | jasny | jasny |
| `localStorage` niedostępny (zablokowane dane witryny) | dowolny | jak system. Przełącznik działa na bieżącej stronie, ale po przejściu na inną wybór się nie zachowuje |
| wyłączony JavaScript | dowolny | jasny: bez `data-theme` obowiązują tokeny z `:root`, strona działa w pełni |

Bez JavaScriptu motyw jest zawsze jasny i to świadoma decyzja. Ciemny motyw bez skryptu wymagałby powtórzenia wszystkich ciemnych tokenów w bloku `@media (prefers-color-scheme: dark)`, czyli dwóch kopii palety do utrzymania. Po wybraniu motywu przełącznikiem strona przestaje śledzić system. Powrót do motywu systemu wymaga wyczyszczenia danych witryny.

### Dlaczego nie ma mignięcia jasnego tła (FOUC)

- **Skrypt jest synchroniczny i stoi przed `<link rel="stylesheet">`.** Parser wykonuje go, zanim dotrze do arkuszy i do `<body>`. Pierwsza klatka strony ma więc już właściwe kolory.
- **Skrypt jest wpisany w HTML, a nie ładowany z pliku.** Wcześniej był to osobny plik `theme-init.js`, czyli dodatkowe żądanie, na które przeglądarka czekała przed wyświetleniem strony. Skrypt ma 12 linii, więc w HTML nie przeszkadza.
- **Moduł by nie wystarczył.** `theme.js` jest modułem ES, a moduły wykonują się po wczytaniu całego dokumentu. Przeglądarka mogłaby wtedy pokazać już jasną stronę i dopiero potem ją przemalować.
- **Próba kontrolna:** test usuwa skrypt z `<head>` i zostawia samo `theme.js`. Ten sam test łapie wtedy jasne klatki (opis w [Weryfikacji motywu](#weryfikacja-motywu)).

### Kontrast w obu motywach

W ciemnym motywie jeden odcień niebieskiego nie wystarcza na tekst i na tło przycisków. Jasny niebieski jest czytelny na granatowej karcie, ale biały napis na nim już nie. Ciemny niebieski jest odwrotnie. Dlatego kolor marki ma dwa tokeny:

- `--color-brand`: tekst, ikony, obramowania;
- `--color-brand-fill`: tło pod białym tekstem.

W jasnym motywie oba mają tę samą wartość.

| Para kolorów | Jasny motyw | Ciemny motyw |
|---|---|---|
| tekst na karcie | 16,03:1 | 13,87:1 |
| tekst pomocniczy na karcie / na tle strony | 4,97:1 / 4,63:1 | 5,71:1 / 6,96:1 |
| link (kolor marki) na karcie / na tle strony | 5,17:1 / 4,81:1 | 5,75:1 / 7,02:1 |
| link po najechaniu na przycisku obrysowym | 5,96:1 | 5,74:1 |
| biały tekst na przycisku głównym / po najechaniu | 5,17:1 / 6,70:1 | 5,17:1 / 6,70:1 |
| komunikat błędu / sukcesu / ostrzeżenia na swoim tle | 5,98 / 5,11 / 5,58:1 | 5,70 / 6,49 / 7,81:1 |

Wymagane minimum to 4,5:1 dla zwykłego tekstu (WCAG 2.1 AA). Przed zmianą w ciemnym motywie nie spełniały go:

- biały napis na przycisku głównym `#3b82f6`: 3,68:1;
- linki `#3b82f6` na karcie: 3,98:1;
- tekst po najechaniu na przyciskach obrysowych: 2,82:1;
- biały napis na czerwonym przycisku „Usuń” po najechaniu: 1,94:1. Teraz w ciemnym motywie ten napis jest granatowy (token `--color-on-danger`), 9,2:1.

Audyt (opis niżej) znalazł też problemy w obu motywach:

- **Karta wyróżnionego spotu na telefonie** leży bezpośrednio na zdjęciu.
  - Napis „SPOT OF THE DAY” w kolorze marki na różowym niebie miał 1,3:1. Teraz ma jasną etykietę, jak kategorie na zdjęciach kafelków.
  - W jasnym motywie dolny wiersz tekstu leżał na przejściu zdjęcia w białe tło strony: 2,6:1. Przejście zajmuje teraz tylko dolny margines, więc pod tekstem jest ciemny gradient: 6,6:1.
- **Aktywny link nawigacji** na jasnoniebieskim tle (`--color-brand-soft`) miał 4,49:1. Teraz używa ciemniejszego `--color-brand-hover`: 5,82:1.

### Mapa w ciemnym motywie

- Kafelki OpenStreetMap są jasne. W ciemnym motywie warstwa kafelków (`.leaflet-tile-pane`) dostaje filtr z tokenu `--map-tile-filter` (`brightness(0.8) contrast(1.1) saturate(0.85)`). Pinezki i dymki nie są filtrowane.
- Dymki pinezek mają kolory motywu. Poprawiony został też selektor linku w dymku. Wcześniej `leaflet.css`, wczytywany po naszych arkuszach, nadpisywał go swoim kolorem `#0078a8`. Na ciemnym dymku dawałoby to 2,96:1.

### Content Security Policy

Aplikacja wysyła nagłówek `Content-Security-Policy` (pełna lista dyrektyw w sekcji [Nagłówki bezpieczeństwa i Content-Security-Policy](#nagłówki-bezpieczeństwa-i-content-security-policy)). Skrypt motywu z `<head>` jest dopuszczony atrybutem `nonce`, a nie przez `'unsafe-inline'`:

```html
<script nonce="QLu1hZ7demR/RYrGQtX5jw==">
```

Nonce to losowa wartość, nowa przy każdym żądaniu, ta sama w nagłówku i w atrybucie skryptu ([ContentSecurityPolicy](src/ContentSecurityPolicy.php)). W przeciwieństwie do skrótu SHA-256 nie zależy od treści skryptu, więc działa tak samo przy końcach linii LF (Linux) i CRLF (Windows z `core.autocrlf=true`) i nie trzeba go przeliczać po zmianie skryptu.

### Weryfikacja motywu

- **Test motywu w Chrome:** 65 sprawdzeń, wszystkie spełnione.
  - HTML sześciu stron: jeden skrypt w `<head>` przed pierwszym arkuszem, ten sam skrót SHA-256 na każdej stronie, `theme-init.js` zwraca 404.
  - 8 scenariuszy z tabeli wyżej, także zła wartość i zablokowany `localStorage`. W każdym właściwy motyw i stan przełącznika. `data-theme` jest ustawiany przed pierwszym malowaniem strony, zanim parser doda pierwszy arkusz i `<body>`.
  - Nagranie ekranu przez Chrome DevTools Protocol przy spowolnionej sieci: 150 KB/s, 200 ms opóźnienia, bez pamięci podręcznej. 6 przejść między stronami w obu motywach, każda klatka w kolorach właściwego motywu. W próbie kontrolnej bez skryptu w `<head>` ten sam test znajduje jasne klatki (4 z 9).
  - Przełącznik zapisuje wybór oraz ustawia `aria-pressed` i opis. Motyw zostaje po odświeżeniu, na innej stronie i w nowej karcie.
  - Synchronizacja kart działa w obie strony i po wyczyszczeniu danych witryny.
  - Zmiana motywu systemu przy otwartej stronie: strona ją śledzi, gdy nie ma zapisanego wyboru, i ignoruje po wyborze przełącznikiem.
  - Bez JavaScriptu wyświetla się jasna strona z pełnymi stylami.
  - Sprawdzone są też kolory marki, filtr kafelków mapy (pinezki bez filtra) i dymki pinezek w obu motywach.
- **Audyt kontrastu w Chrome:**
  - 19 adresów jako gość, użytkownik, moderator i administrator;
  - oba motywy, na komputerze (1280 px) i na telefonie (390 px);
  - 4416 tekstów oraz 352 przyciski i linki po najechaniu kursorem (na komputerze);
  - tło liczone z nałożonych na siebie teł elementów, z uwzględnieniem przezroczystości;
  - dla tekstu na zdjęciach pomiar pikseli pod tekstem, liczy się najgorsze 5%.

  Wynik: 0 problemów. Z arkuszami sprzed zmiany audyt znajduje 402 problemy (132 różne): 396 w ciemnym motywie i 6 w jasnym, wszystkie w karcie wyróżnionego spotu na telefonie.
- **Kontrola designu** (25 reguł) i **walidator W3C** dla CSS i 15 stron HTML: bez błędów.
- **Regresja wizualna:** zrzuty 19 stron w 4 wariantach i 7 stanów interfejsu, przed zmianą i po niej.
  - W jasnym motywie zmieniły się tylko etykieta roli w nagłówku (białe tło), kolor aktywnego linku nawigacji i karta wyróżnionego spotu na telefonie.
  - W ciemnym motywie zmieniły się kolory marki zgodnie z tabelą kontrastu.
- **Testy regresyjne** z poprzednich kryteriów na świeżych środowiskach: 12 zestawów (architektura, routing, obiektowość, PostgreSQL, schemat bazy, opisy spotów, formularze, obsługa błędów PHP, dane demonstracyjne, JavaScript, Fetch API w przeglądarce i na serwerze), 684 sprawdzenia, 0 błędów.

## Dostępność (WCAG 2.2 AA)

Celem jest poziom AA wytycznych WCAG 2.2. Raport Lighthouse uzupełniają własne testy klawiatury i kontrastu, bo narzędzie automatyczne wykrywa tylko część problemów.

### Raport Lighthouse

- **Data:** 05.12.2026.
- **Narzędzie:** Lighthouse 12.2.1, kategoria Accessibility, w Chromium 156.
- **Zakres:** 13 stron jako gość, użytkownik, moderator i administrator, na danych demonstracyjnych. Każda strona w 4 wariantach: telefon i komputer, jasny i ciemny motyw. Razem 52 pomiary.

| Strona | Przed zmianami | Po zmianach |
|---|---|---|
| Explore | 96 | 100 |
| Szczegóły spotu | 97 (jasny motyw), 100 (ciemny) | 100 |
| Strona główna, logowanie, rejestracja, dodawanie i edycja spotu, profil, profil publiczny, powiadomienia, panel moderatora i jego zgłoszenia, panel administratora | 100 | 100 |

Wynik 100 przed zmianami nie oznaczał braku uwag. Na każdej stronie po zalogowaniu Lighthouse zgłaszał nazwę dzwonka powiadomień (audyt `label-content-name-mismatch`, który nie wpływa na wynik). Po zmianach żadna z 52 stron nie ma niezaliczonego audytu.

| | Przed | Po |
|---|---|---|
| Explore | <img src="docs/accessibility/lighthouse-explore-before.jpg" alt="Raport Lighthouse dla Explore przed zmianami: 96 punktów, za małe cele dotykowe" width="380"> | <img src="docs/accessibility/lighthouse-explore-after.jpg" alt="Raport Lighthouse dla Explore po zmianach: 100 punktów" width="380"> |
| Szczegóły spotu | <img src="docs/accessibility/lighthouse-spot-details-before.jpg" alt="Raport Lighthouse dla szczegółów spotu przed zmianami: 97 punktów, link odróżniony tylko kolorem" width="380"> | <img src="docs/accessibility/lighthouse-spot-details-after.jpg" alt="Raport Lighthouse dla szczegółów spotu po zmianach: 100 punktów" width="380"> |

Lighthouse wymienia też 10 punktów do ręcznego sprawdzenia, m.in. obsługę klawiaturą, logiczną kolejność fokusu, brak pułapek fokusu i punkty orientacyjne (landmarks). Sprawdzają je własne testy opisane w [Weryfikacji dostępności](#weryfikacja-dostępności). Strona błędu 404 nie ma wyniku, bo Lighthouse nie mierzy stron zwracających kod błędu HTTP. Ją też sprawdzają własne testy.

Pomiar można powtórzyć w Chrome: DevTools → Lighthouse → kategoria Accessibility. Na stronach dostępnych po zalogowaniu trzeba się najpierw zalogować i w ustawieniach Lighthouse odznaczyć „Clear storage”. Inaczej narzędzie usunie sesję i zmierzy stronę logowania.

### Naprawione problemy

| Problem | WCAG | Poprawka |
|---|---|---|
| Lokalizację nowego spotu wskazywało się tylko kliknięciem w mapę (pola współrzędnych były ukryte), więc bez myszy nie dało się dodać spotu | 2.1.1 | Widoczne pola szerokości i długości geograficznej, zsynchronizowane z pinezką. Na mapie z fokusem strzałki przesuwają widok, a Enter stawia pinezkę na środku (zaznaczonym celownikiem) |
| Proponowaną lokalizację w zgłoszeniu i środek promienia w filtrach dało się wskazać tylko myszą | 2.1.1 | Enter na mapie, w zgłoszeniu także pola współrzędnych. Przycisk „Wybierz punkt na mapie” naciśnięty z klawiatury zamyka panel i przenosi fokus na mapę |
| Podgląd zdjęcia na stronie spotu otwierało tylko kliknięcie | 2.1.1 | Zdjęcie jest przyciskiem. Jego opis („Zdjęcie 2 z 5: …”) zmienia się razem ze zdjęciem |
| Kadr awatara przesuwało się tylko przeciąganiem | 2.1.1, 2.5.7 | Strzałki na podglądzie (z Shift szybciej). Kliknięcie bez przeciągania ustawia środek kadru |
| Nie było sposobu na pominięcie nagłówka | 2.4.1 | Link „Przejdź do treści”, widoczny po pierwszym naciśnięciu Tab |
| Obrys fokusu w jasnym motywie miał kontrast 2,38:1 | 1.4.11 | Obrys w kolorze marki (5,17:1 na białym tle). Ten sam styl dostały mapy, pinezki, miniatury w panelu moderacji i podgląd awatara |
| Na telefonie element z fokusem chował się pod dolną nawigacją (54 przypadki na 12 wariantach stron), a pinezka z fokusem pod sąsiednimi | 2.4.11 | `scroll-padding` od przypiętego nagłówka i dolnej nawigacji. Pinezka z fokusem wysuwa się nad inne |
| Wszystkie pinezki miały nazwę „Marker” | 4.1.2 | Nazwa spotu albo opis, np. „Proponowana lokalizacja” |
| Nazwa dzwonka (`aria-label`) nie obejmowała widocznej liczby powiadomień | 2.5.3 | Nazwa z ukrytego tekstu: „Powiadomienia 3 nieprzeczytane” |
| Link do autora zdjęcia różnił się od tekstu tylko kolorem | 1.4.1 | Podkreślenie |
| Etykiety kategorii (linki) miały 15 px wysokości. W Explore nakładające się pinezki były za małymi celami | 2.5.8 | Etykiety mają co najmniej 24 px. Pinezka w Explore prowadzi do tego samego spotu co karta pod mapą (wyjątek „równoważna kontrolka”), więc wypadła z kolejności Tab i nie dubluje kart |
| Menu powiadomień i panel filtrów nie zamykały się klawiszem Escape | dobra praktyka | Escape zamyka menu i oddaje fokus jego przyciskowi |
| Animacje mimo systemowego ograniczenia ruchu | 2.3.3 (AAA) | Przy `prefers-reduced-motion` przejścia stanów i mapa działają bez animacji |

### Jak spełnione są wymagania

- **Obsługa klawiaturą:**
  - każdy element da się osiągnąć klawiszem Tab i nigdzie fokus nie utyka (wyjątek to pinezki w Explore, które dublują karty spotów, patrz tabela wyżej);
  - okna `<dialog>` przenoszą fokus do środka, zamykają się klawiszem Escape i oddają fokus przyciskowi, który je otworzył;
  - mapy przesuwa się strzałkami i przybliża klawiszami + i −, a na mapach wyboru lokalizacji Enter ustawia punkt na środku widoku;
  - miniatury w panelu moderacji otwierają podgląd klawiszem Enter i spacją.
- **Widoczny fokus:** `:focus-visible` rysuje obrys 3 px w kolorze marki, z kontrastem co najmniej 3:1 w obu motywach. `scroll-padding` nie pozwala, żeby element z fokusem schował się pod przypiętym nagłówkiem lub dolną nawigacją.
- **Alternatywy obrazów:**
  - każdy `<img>` ma `alt`;
  - zdjęcia spotu opisuje tytuł i numer zdjęcia;
  - awatar stojący obok nazwy użytkownika ma pusty `alt`, a ikony SVG mają `aria-hidden`;
  - zdjęcia na kafelkach są tłem CSS obok tytułu;
  - mapy są regionami z nazwą, a pokazana na nich lokalizacja jest też tekstem (współrzędne).
- **Etykiety formularzy:** każde pole ma `<label>`, grupy pól `fieldset` z `legend`. Błędy mają `aria-invalid` i `aria-describedby` (patrz [Walidacja po stronie klienta](#walidacja-po-stronie-klienta)). Logowanie i rejestracja mają `autocomplete`.
- **Kontrast:** tekst ma co najmniej 4,5:1 (duży 3:1) w obu motywach (patrz [Kontrast w obu motywach](#kontrast-w-obu-motywach)). Obrys fokusu i elementy interfejsu mają co najmniej 3:1.
- **Pozostałe:**
  - atrybut `lang` i opisowe tytuły stron;
  - jeden `<main>` i nagłówki bez przeskoków poziomów;
  - komunikaty o stanie w `role="status"` i `role="alert"`;
  - strona działa przy szerokości 320 px (patrz [Responsywność](#responsywność)).

### Znane ograniczenia

- Kafelki mapy to obraz bez opisu tekstowego. Mapa uzupełnia listę spotów, która podaje te same informacje (tytuł, współrzędne).
- W oknie `<dialog>` po ostatnim elemencie klawisz Tab przechodzi do paska przeglądarki. To standardowe zachowanie przeglądarki; strona pod oknem pozostaje wtedy nieaktywna.

### Weryfikacja dostępności

- **Lighthouse:** 52 pomiary, wszystkie po 100 punktów, bez niezaliczonych audytów. Przed zmianami: Explore 96, szczegóły spotu 97.
- **Test klawiatury i struktury** (własny skrypt w Chrome), 17 stron na telefonie i komputerze:
  - każdy element jest osiągalny klawiszem Tab, ma widoczny wskaźnik fokusu i nie jest zasłonięty: 0 problemów (przed zmianami 54 zasłonięte elementy);
  - link „Przejdź do treści” jest na każdej stronie z nagłówkiem (przed zmianami nie było go nigdzie);
  - wszystkie obrazy mają `alt`, pola mają etykiety, identyfikatory są unikalne, a odwołania `aria-*` wskazują istniejące elementy;
  - celami mniejszymi niż 24 px zostały tylko linki stojące osobno (np. „Back to SpotScout”, atrybucja Leaflet), objęte wyjątkiem odstępu z WCAG 2.5.8.
- **Test zachowań:** 37 sprawdzeń, wszystkie spełnione. Obejmuje:
  - dodanie spotu w całości bez myszy;
  - zgłoszenie lokalizacji i filtr promienia z klawiatury;
  - podgląd zdjęcia oraz kadr awatara strzałkami i kliknięciem;
  - Escape w menu, kolor fokusu, nazwy pinezek, cele 24 px i ograniczenie ruchu.
- **Test okien dialogowych:** fokus przechodzi do okna, Escape je zamyka, fokus wraca na przycisk.
- **Audyt kontrastu** (opis w sekcji [Motyw jasny i ciemny](#weryfikacja-motywu)): 4508 tekstów oraz 352 przyciski i linki po najechaniu kursorem, w obu motywach, na komputerze i telefonie: 0 problemów.
- **Walidator W3C** (CSS i 15 stron HTML) i **kontrola designu** (25 reguł): bez błędów.
- **Regresja wizualna:** zrzuty 19 stron w 4 wariantach i 7 stanów interfejsu. Zmieniły się tylko opisane miejsca: pola współrzędnych, wyższe etykiety kategorii, zdjęcie galerii w przycisku i kolor obrysu fokusu.
- **Testy regresyjne:** 12 zestawów (architektura, routing, obiektowość, PostgreSQL, schemat bazy, opisy spotów, formularze, obsługa błędów PHP, dane demonstracyjne, JavaScript, Fetch API w przeglądarce i na serwerze), 685 sprawdzeń, 0 błędów.

## Baza danych PostgreSQL

Wszystkie dane aplikacji są w PostgreSQL 16 (usługa `db`). SQL występuje wyłącznie w repozytoriach w [src/Repository/](src/Repository).

### Konfiguracja połączenia

Dane połączenia nie są zapisane w kodzie. Trafiają z pliku `.env` do PDO w czterech krokach:

1. Plik `.env` ustawia `POSTGRES_HOST`, `POSTGRES_INTERNAL_PORT`, `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD`. Wzór jest w [.env.example](.env.example), a sam `.env` nie trafia do repozytorium.
2. Docker Compose przekazuje te wartości kontenerom `db`, `php` i `scheduler`. Na produkcji hasło trafia do nich jako plik (patrz [Konfiguracja i sekrety](#konfiguracja-i-sekrety)).
3. [config.php](config.php) czyta je przez klasę [Environment](src/Environment.php). Nie ma tam wartości domyślnych. Brak zmiennej albo hasła kończy się błędem z jej nazwą, a nieprawidłowy port błędem walidacji.
4. [public/index.php](public/index.php) przekazuje ustawienia do konstruktora [Database](src/Database.php), który otwiera połączenie PDO.

Opcje PDO ustawione w `Database::connect()`:

| Opcja | Wartość | Po co |
|---|---|---|
| `ATTR_ERRMODE` | `ERRMODE_EXCEPTION` | Błąd SQL rzuca `PDOException` zamiast po cichu zwracać `false`. |
| `ATTR_DEFAULT_FETCH_MODE` | `FETCH_ASSOC` | Wiersz przychodzi jako tablica z nazwami kolumn, którą repozytorium mapuje na model. |
| `ATTR_EMULATE_PREPARES` | `false` | Treść zapytania i wartości trafiają do PostgreSQL osobno (prepared statements po stronie serwera). |

### Zapytania parametryzowane

- Każda wartość od użytkownika trafia do zapytania przez nazwany parametr (`:id`, `:email`) przekazany do `execute()`. Repozytoria wywołują `prepare()` 67 razy.
- `query()` i `exec()` (5 wywołań) wykonują tylko stałe zapytania bez danych wejściowych, np. `SELECT COUNT(*) FROM reports WHERE status IN ('pending', 'escalated')`.
- Zapytania budowane dynamicznie (filtry kolejki moderacji i zgłoszeń) doklejają wyłącznie stałe fragmenty SQL z parametrem, np. `' AND si.contributor_user_id <> :exclude_user_id'`. Wartość nigdy nie jest wklejana w treść SQL.
- Wartości z zamkniętego zbioru (statusy, kategorie) PHP dodatkowo sprawdza przed zapisem (`in_array`, enum `SpotCategory`). W bazie pilnują ich ograniczenia `CHECK`.

```php
// UserRepository::findCredentialsByEmailOrName()
$statement = $this->database->prepare(
    'SELECT id, password_hash FROM users '
    . 'WHERE LOWER(email) = LOWER(:email) OR LOWER(name) = LOWER(:name) '
    . 'ORDER BY CASE WHEN LOWER(email) = LOWER(:email_priority) THEN 0 ELSE 1 END LIMIT 1'
);
$statement->execute(['email' => $identifier, 'name' => $identifier, 'email_priority' => $identifier]);
```

### Mapowanie danych

Repozytorium zwraca wyłącznie modele, listy modeli albo wartości skalarne (`int`, `bool`, `string`). Kontrolery, serwisy i widoki nie dostają surowych wierszy z bazy. Mapowanie działa według pięciu zasad:

- Każde pole wiersza jest jawnie rzutowane na typ (`(int)`, `(float)`, `(string)`), a `NULL` jest sprawdzany osobno. Identyfikator jest więc zawsze liczbą, a nie napisem zwróconym przez PDO.
- Mapowanie powtarzające się w kilku zapytaniach jest w jednym miejscu: `mapRowToSpot()`, `mapRowToImageContribution()` i `mapRowToRemovedImage()` w [SpotRepository.php](src/Repository/SpotRepository.php).
- Modele są niemutowalne: pola ustawia konstruktor, a odczyt odbywa się przez gettery.
- Dane nowego spotu trafiają do repozytorium jako [SpotInputDTO](src/DTO/SpotInputDTO.php), a nie jako tablica `$_POST`.
- Do JavaScriptu galerii trafiają tylko pola wybrane w `SpotImage::jsonSerialize()`.

| Model | Źródło w bazie | Metody repozytorium |
|---|---|---|
| `Spot` | widok `spot_overview`: `spots` z autorem (`users`), kategoriami (`json_agg`), liczbą głosów i zdjęciem kafelka | `findAll()`, `find()`, `findByUserId()`, `findPendingSpots()` i inne |
| `User` | `users` bez hasła | `findById()`, `findAll()` |
| `UserCredentials` | `users.id` i `users.password_hash` | `findCredentialsByEmailOrName()`. Służy tylko do logowania; hash nie trafia do widoków ani sesji. |
| `SpotImage` | zdjęcie główne (`spots.image_path`) i zatwierdzone `spot_images` | `findGalleryImages()` |
| `ImageContribution` | `spot_images` z tytułem spotu i autorem zdjęcia | `findPendingImageContribution()`, `findOwnUnpublishedImages()`, `moderateImageContribution()` |
| `ImageContributionGroup` | spot z listą `ImageContribution` | `findPendingImageContributionGroups()` |
| `RemovedImage` | wynik `DELETE` lub `UPDATE … RETURNING` | `deleteOwnImage()`, `deleteOwnCoverImage()`, `deletePublishedPhoto()` |
| `Report` | `reports` ze spotem, właścicielem, zgłaszającym i wskazanymi zdjęciami (`report_photos`) | `find()`, `findPending()`, `findEscalated()` |
| `Notification` | `notifications` | `findUnreadByUserId()`, `findAllByUserId()` |

### Funkcje PostgreSQL używane w zapytaniach

| Funkcja | Gdzie | Do czego |
|---|---|---|
| `RETURNING` | dodanie spotu, zdjęć i konta; usuwanie zdjęć | Identyfikator nowego wiersza albo dane usuniętego zdjęcia bez dodatkowego zapytania |
| `WITH … UPDATE … RETURNING` (CTE) | `moderateImageContribution()` | Zmiana statusu zdjęcia i odczyt modelu z tytułem spotu w jednym zapytaniu |
| `json_agg` | widok `spot_overview`, zdjęcia wskazane w zgłoszeniu | Kategorie spotu w jednej kolumnie zamiast osobnego zapytania dla każdego spotu |
| `json_array_elements_text` | zapis kategorii spotu | Cała lista kategorii jako jeden parametr JSON zamiast zapytania dla każdej kategorii |
| `ON CONFLICT … DO NOTHING` | głosy, zakładki, kategorie | Brak duplikatów przy równoczesnych żądaniach |
| Transakcje i `SELECT … FOR UPDATE` | dodanie i edycja spotu, głos, dodawanie zdjęć, zgłoszenie, zmiana roli | Kilka zapytań wykonuje się w całości albo wcale; blokada spotu przy sprawdzaniu limitu zdjęć |
| Widok, funkcja PL/pgSQL i wyzwalacz | `spot_overview`, `set_updated_at()`, `spots_set_updated_at` | Jedno źródło danych spotu i automatyczna data zmiany (sekcja [Widoki, wyzwalacze, funkcje i transakcje](#widoki-wyzwalacze-funkcje-i-transakcje)) |
| `LOCK TABLE … IN EXCLUSIVE MODE` | `promoteFirstAdminByEmail()` | Pierwszym administratorem może zostać tylko jedno konto |
| `UNIQUE NULLS NOT DISTINCT` | tabela `report_photos` | Zdjęcie główne (`spot_image_id = NULL`) można wskazać w zgłoszeniu tylko raz |
| Indeksy na wyrażeniu `LOWER(…)` | `users.email`, `users.name` | Unikalność loginu bez względu na wielkość liter |

### Zapytania wykonywane podczas demo

| Krok demo | Metoda | Zapytanie |
|---|---|---|
| Logowanie | [UserRepository::findCredentialsByEmailOrName()](src/Repository/UserRepository.php#L21) | `SELECT id, password_hash FROM users WHERE LOWER(email) = LOWER(:email) OR LOWER(name) = LOWER(:name) …` |
| Lista spotów w Explore | [SpotRepository::findAll()](src/Repository/SpotRepository.php#L35) | `SELECT s.* FROM spot_overview s WHERE s.status = 'approved' ORDER BY s.id` (widok dodaje autora, kategorie, liczbę głosów i zdjęcie kafelka) |
| Dodanie spotu | [SpotRepository::save()](src/Repository/SpotRepository.php#L177) | Transakcja: `INSERT INTO spots (…) VALUES (:title, …) RETURNING id`, potem zapis kategorii |
| Upvote | [SpotRepository::toggleUpvote()](src/Repository/SpotRepository.php#L132) | Transakcja: `SELECT … FOR UPDATE`, `DELETE FROM spot_upvotes …`, a gdy głosu nie było: `INSERT … ON CONFLICT DO NOTHING` |
| Akceptacja spotu przez moderatora | [SpotRepository::approve()](src/Repository/SpotRepository.php#L298) | `UPDATE spots SET status = 'approved', rejection_reason = NULL WHERE id = :id AND status = 'pending'` (datę zmiany ustawia wyzwalacz) |
| Akceptacja zdjęcia | [SpotRepository::moderateImageContribution()](src/Repository/SpotRepository.php#L278) | `WITH updated AS (UPDATE spot_images SET status = :status … RETURNING …) SELECT … FROM updated si JOIN spots s …` |

### Podgląd zapytań na żywo

PostgreSQL może zapisywać w logu każde wykonane zapytanie. Dzięki temu podczas demo widać, jakie SQL wykonuje aplikacja po kliknięciu w przeglądarce. Domyślnie ta opcja jest wyłączona (`POSTGRES_LOG_STATEMENT=none`), bo log zawiera wartości parametrów, np. adresy e-mail. Hasła w nim nie ma, bo do bazy trafia tylko jego hash.

#### Przygotowanie przed demo

1. Ustaw w `.env` wartość `POSTGRES_LOG_STATEMENT=all`.
2. Uruchom bazę ponownie poleceniem `docker compose up -d db`. Dane w wolumenie zostają.
3. Sprawdź, czy logowanie działa. Polecenie powinno zwrócić `all`:

   ```bash
   docker compose exec db psql -U wdpai_user -d wdpai_db -c "SHOW log_statement"
   ```

4. Otwórz drugie okno terminala obok przeglądarki i uruchom podgląd logu. `--tail 0` pokazuje tylko nowe wpisy, a filtr zostawia zapytania, ich parametry i granice transakcji.

   PowerShell:

   ```powershell
   docker compose logs -f --tail 0 --no-log-prefix db | Select-String -Pattern "execute|DETAIL|BEGIN|COMMIT"
   ```

   Bash:

   ```bash
   docker compose logs -f --tail 0 --no-log-prefix db | grep -E "execute|DETAIL|BEGIN|COMMIT"
   ```

#### Jak czytać log

- `LOG:  execute pdo_stmt_…:` to treść zapytania. Zamiast wartości ma placeholdery `$1`, `$2`, …
- `DETAIL:  parameters:` to wartości przekazane do bazy osobno, już po przygotowaniu zapytania.
- `BEGIN` i `COMMIT` wyznaczają transakcję: zapytania między nimi wykonują się w całości albo wcale.
- Po zalogowaniu każda strona najpierw wykonuje te same trzy zapytania nagłówka: użytkownika z sesji (`SELECT … FROM users WHERE id = $1`) i nieprzeczytane powiadomienia (dwa zapytania do `notifications`). Zapytania wywołane akcją są pod nimi.

#### Przebieg

Każdy krok to jedna akcja w przeglądarce i fragment, który pojawi się w logu. Kod każdego zapytania wskazuje tabela [Zapytania wykonywane podczas demo](#zapytania-wykonywane-podczas-demo).

1. **Logowanie.** Zaloguj się na `/login`. W logu pojawi się zapytanie o dane logowania, a Twój e-mail tylko w linii `DETAIL`:

   ```text
   LOG:  execute pdo_stmt_00000001: SELECT id, password_hash FROM users WHERE LOWER(email) = LOWER($1) OR LOWER(name) = LOWER($2) ORDER BY CASE WHEN LOWER(email) = LOWER($3) THEN 0 ELSE 1 END LIMIT 1
   DETAIL:  parameters: $1 = 'autor@example.com', $2 = 'autor@example.com', $3 = 'autor@example.com'
   ```

2. **Explore.** Otwórz `/explore`. Pod zapytaniami nagłówka pojawi się `SELECT s.* FROM spot_overview s WHERE s.status = 'approved' ORDER BY s.id`. Autora, kategorie (`json_agg`), liczbę głosów i zdjęcie kafelka dokłada [widok `spot_overview`](#widok-spot_overview).
3. **Upvote.** Na stronie spotu kliknij przycisk głosu. Cała zmiana to jedna transakcja:

   ```text
   LOG:  statement: BEGIN
   LOG:  execute pdo_stmt_00000005: SELECT id FROM spots WHERE id = $1 AND status = 'approved' FOR UPDATE
   DETAIL:  parameters: $1 = '1'
   LOG:  execute pdo_stmt_00000006: DELETE FROM spot_upvotes WHERE user_id = $1 AND spot_id = $2
   DETAIL:  parameters: $1 = '1', $2 = '1'
   LOG:  execute pdo_stmt_00000007: INSERT INTO spot_upvotes (user_id, spot_id) VALUES ($1, $2) ON CONFLICT (user_id, spot_id) DO NOTHING
   DETAIL:  parameters: $1 = '1', $2 = '1'
   LOG:  statement: COMMIT
   ```

   `FOR UPDATE` blokuje spot do końca transakcji. `DELETE` cofa głos, jeśli już był; w przeciwnym razie `INSERT` go dodaje.
4. **Dodanie spotu.** Zapisz formularz „+ Nowy spot”. Między `BEGIN` i `COMMIT` pojawi się `INSERT INTO spots (…) VALUES ($1, $2, $3, $4, $5, $6, $7) RETURNING id`. W `DETAIL` widać tytuł, status `pending`, współrzędne i ścieżkę zdjęcia. Potem następuje zapis kategorii (`INSERT … SELECT json_array_elements_text($1) … ON CONFLICT DO NOTHING`), a po transakcji `INSERT INTO notifications …` z powiadomieniem dla moderatorów.
5. **Akceptacja przez moderatora.** Na koncie moderatora zatwierdź spot w panelu. W logu pojawi się:

   ```text
   LOG:  execute pdo_stmt_00000005: UPDATE spots SET status = 'approved', rejection_reason = NULL WHERE id = $1 AND status = 'pending'
   DETAIL:  parameters: $1 = '51'
   LOG:  execute pdo_stmt_00000006: INSERT INTO notifications (user_id, message_key, message_params) VALUES ($1, $2, CAST($3 AS jsonb)) RETURNING id
   ```

   Warunek `AND status = 'pending'` sprawia, że dwóch moderatorów nie zatwierdzi tego samego spotu dwa razy. Zapytanie nie ustawia `updated_at`: datę zmiany wpisuje [wyzwalacz `spots_set_updated_at`](#wyzwalacz-spots_set_updated_at-i-funkcja-set_updated_at).

Przy każdym kroku warto otworzyć metodę z tabeli [Zapytania wykonywane podczas demo](#zapytania-wykonywane-podczas-demo) i pokazać trzy rzeczy:
- nazwane parametry (`:id`) w `prepare()`, które w logu stają się `$1`;
- ustawienie `ATTR_EMULATE_PREPARES => false` w [Database.php](src/Database.php), dzięki któremu wartości idą do bazy osobno;
- metodę `mapRowTo…()`, która zamienia wiersz z bazy na model.

#### Po demo

Ustaw w `.env` z powrotem `POSTGRES_LOG_STATEMENT=none` i uruchom `docker compose up -d db`. Podgląd logu zamkniesz klawiszami `Ctrl+C`.

#### Gdy podgląd nie działa

- **W logu nie ma zapytań.** Zmiana w `.env` działa dopiero po `docker compose up -d db`. Sprawdź wartość poleceniem `SHOW log_statement` z przygotowania.
- **Kontener `db` nie startuje po zmianie.** Dozwolone wartości to `none`, `ddl`, `mod` i `all`. Przyczynę pokaże `docker compose logs db`.
- **Podgląd pokazuje stare wpisy.** Uruchom go z `--tail 0`, wtedy widać tylko zapytania wykonane od tej chwili.

## Widoki, wyzwalacze, funkcje i transakcje

Baza ma widok, funkcję PL/pgSQL i wyzwalacz utworzone przez migrację [23-spot-overview-and-updated-at-trigger.sql](database/23-spot-overview-and-updated-at-trigger.sql). Te same obiekty są w [database-export.sql](database-export.sql#L219). Repozytoria używają też transakcji. Każdy mechanizm rozwiązuje konkretny problem aplikacji:

| Mechanizm | Obiekt | Problem, który rozwiązuje | Gdzie działa |
|---|---|---|---|
| Widok | `spot_overview` | To samo zapytanie o spot (autor, kategorie, liczba głosów, zdjęcie kafelka) było skopiowane w 8 metodach i kopie się rozjechały: zapisane spoty na profilu pokazywały 0 głosów. | Explore, strona spotu, profil, zapisane spoty, profil publiczny, panel wyróżnionego spotu, kolejka moderacji, zgłoszenia |
| Funkcja PL/pgSQL | `set_updated_at()` | Datę zmiany spotu (`updated_at`) aplikacja wpisywała ręcznie w 7 zapytaniach `UPDATE`. Usunięcie zdjęcia głównego przez moderatora ją zmieniało, a przez autora już nie. | Wywołuje ją wyzwalacz |
| Wyzwalacz | `spots_set_updated_at` | Uruchamia funkcję przy każdej faktycznej zmianie spotu, także zrobionej poza aplikacją (psql, pgAdmin). | Każdy `UPDATE spots` |
| Wyzwalacz i funkcja (migracja 24) | `spots_delete_cover_report_photos`, `delete_cover_report_photos()` | Wskazanie zdjęcia głównego w zgłoszeniu nie ma klucza obcego, więc wyzwalacz usuwa je jak `ON DELETE CASCADE` (sekcja [Akcje na referencjach](#akcje-na-referencjach)). | Usunięcie albo zmiana zdjęcia głównego |
| Transakcje | 8 metod repozytoriów | Operacje złożone z kilku zapytań wykonują się w całości albo wcale. | Głos, dodanie i edycja spotu, dodanie zdjęć, zgłoszenie, role kont |

### Widok `spot_overview`

[Definicja w migracji 23](database/23-spot-overview-and-updated-at-trigger.sql#L8). Widok zwraca kolumny tabeli `spots` i dokłada do nich:

| Kolumna | Skąd |
|---|---|
| `author_name`, `author_avatar_path` | `LEFT JOIN users`: spot może nie mieć autora |
| `categories` | `json_agg` nazw z `spot_categories` i `categories`, alfabetycznie; `[]`, gdy spot nie ma kategorii |
| `upvote_count` | `COUNT(*)` z `spot_upvotes` |
| `preview_image_path` | zdjęcie główne, a gdy go nie ma, najstarsze zatwierdzone zdjęcie z galerii |

Widok nie filtruje statusu, bo ten sam spot widzą różne osoby: Explore pokazuje tylko zatwierdzone, autor na profilu widzi wszystkie swoje, a moderator oczekujące. Warunki widoczności zostają w repozytorium:

| Metoda | Warunek dodany do widoku |
|---|---|
| [SpotRepository::findAll()](src/Repository/SpotRepository.php#L35) | `status = 'approved'` |
| [find()](src/Repository/SpotRepository.php#L40) | `id = :id`. O tym, czy oczekujący spot można pokazać, decyduje kontroler. |
| [findFeaturedSpot()](src/Repository/SpotRepository.php#L45) | `status = 'approved'`, sortowanie po `upvote_count` |
| [findByUserId()](src/Repository/SpotRepository.php#L54), [findApprovedByUserId()](src/Repository/SpotRepository.php#L63) | autor, w drugiej metodzie tylko zatwierdzone |
| [findBookmarkedByUserId()](src/Repository/SpotRepository.php#L73) | złączenie z `spot_bookmarks`, tylko zatwierdzone |
| [findPendingSpots()](src/Repository/SpotRepository.php#L201), [findPendingImageContributionGroups()](src/Repository/SpotRepository.php#L214) | kolejka moderacji: oczekujące spoty albo zdjęcia |
| [ReportRepository::findByStatus()](src/Repository/ReportRepository.php#L102) | złączenie ze zgłoszeniami (tytuł, autor i kategorie spotu) |

PostgreSQL wkleja definicję widoku do zapytania, więc nie liczy go dla wszystkich spotów. Dla `WHERE s.id = 4` plan zawiera `Index Scan using spots_pkey on spots s` z `Index Cond: (id = 4)`, a spoty autora korzystają z indeksu `spots_user_id_idx`.

### Wyzwalacz `spots_set_updated_at` i funkcja `set_updated_at()`

```sql
CREATE OR REPLACE FUNCTION set_updated_at() RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER spots_set_updated_at
    BEFORE UPDATE ON spots
    FOR EACH ROW
    WHEN (OLD.* IS DISTINCT FROM NEW.*)
    EXECUTE FUNCTION set_updated_at();
```

- Wyzwalacz działa przed zapisem wiersza (`BEFORE UPDATE`), więc funkcja zmienia zapisywaną wartość, a nie robi drugiego `UPDATE`.
- Warunek `WHEN` uruchamia funkcję tylko wtedy, gdy wiersz się zmienia. Zapis formularza bez poprawek nie przesuwa daty.
- `CURRENT_TIMESTAMP` to czas rozpoczęcia transakcji, więc wszystkie zmiany w jednej transakcji mają tę samą datę.
- `INSERT` nie uruchamia wyzwalacza. Nowy spot ma `updated_at` równe `created_at` (wartości domyślne kolumn), a dane demo zachowują stałe daty.

| Operacja | `updated_at` |
|---|---|
| Edycja tytułu, opisu albo współrzędnych | nowa data |
| Zmiana samych kategorii | nowa data (opis pod tabelą) |
| Formularz edycji zapisany bez zmian | bez zmian |
| Zatwierdzenie albo odrzucenie przez moderatora | nowa data |
| Usunięcie zdjęcia głównego przez autora albo moderatora | nowa data (wcześniej tylko przez moderatora) |
| Głos, zakładka | bez zmian (osobne tabele) |
| `UPDATE` w psql albo pgAdminie | nowa data, także gdy zapytanie podaje własną wartość `updated_at` |
| Wycofana transakcja (`ROLLBACK`) | bez zmian |

Kategorie są w osobnej tabeli, więc ich zmiana nie zmienia wiersza spotu. [replaceSpotCategories()](src/Repository/SpotRepository.php#L673) usuwa i dodaje tylko różnicę między starym a nowym zestawem kategorii i zwraca informację, czy coś się zmieniło. Tylko wtedy [touchSpot()](src/Repository/SpotRepository.php#L704) zmienia wiersz spotu, a datę ustawia wyzwalacz.

Aplikacja nie wyświetla jeszcze daty zmiany. Wartość jest w bazie i w modelu `Spot` (`getUpdatedAt()`).

### Transakcje w repozytoriach

| Metoda | Zapytania w jednej transakcji | Co by się stało bez transakcji |
|---|---|---|
| [SpotRepository::save()](src/Repository/SpotRepository.php#L177) | `INSERT INTO spots … RETURNING id`, zapis kategorii | Spot bez kategorii, gdy zapis kategorii się nie uda |
| [updateMetadata()](src/Repository/SpotRepository.php#L454) | `UPDATE spots`, zapis kategorii | Nowy tytuł ze starymi kategoriami |
| [updateCategories()](src/Repository/SpotRepository.php#L430) | `SELECT … FOR UPDATE`, zapis kategorii | Dwie równoczesne zmiany kategorii tego samego spotu mieszają się |
| [toggleUpvote()](src/Repository/SpotRepository.php#L132) | `SELECT … FOR UPDATE`, `DELETE` albo `INSERT` w `spot_upvotes` | Podwójne kliknięcie mogłoby dodać i od razu usunąć głos w złej kolejności |
| [addImageContribution()](src/Repository/SpotRepository.php#L246) | `SELECT … FOR UPDATE`, liczenie zdjęć, `INSERT INTO spot_images` | Dwa równoczesne żądania przekroczyłyby limit 5 własnych zdjęć |
| [ReportRepository::create()](src/Repository/ReportRepository.php#L33) | `INSERT INTO reports`, `INSERT INTO report_photos` | Zgłoszenie zdjęcia bez wskazanych zdjęć |
| [UserRepository::promoteFirstAdminByEmail()](src/Repository/UserRepository.php#L50) | `LOCK TABLE users`, liczenie administratorów, `UPDATE users` | Dwa równoczesne wywołania utworzyłyby dwóch „pierwszych” administratorów |
| [UserRepository::changeRoleAsAdmin()](src/Repository/UserRepository.php#L139) | `SELECT … FOR UPDATE` obu kont, `UPDATE users` | Dwóch administratorów odbierających sobie nawzajem role zostawiłoby system bez administratora |

Schemat transakcji jest w jednym miejscu, w [Repository::transaction()](src/Repository/Repository.php#L28): `beginTransaction()`, operacja przekazana jako funkcja, `commit()`, a przy wyjątku `rollBack()` i ponowne zgłoszenie wyjątku. Metody z tabeli przekazują do niej tylko swoje zapytania.

### Pokaz podczas demo

1. **Aplikacja czyta z widoku.** Włącz [podgląd zapytań na żywo](#podgląd-zapytań-na-żywo) i otwórz Explore. W logu pojawi się `SELECT s.* FROM spot_overview s WHERE s.status = 'approved' ORDER BY s.id`.
2. **Widok w konsoli SQL.** Otwórz konsolę poleceniem `docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'` i wpisz:

   ```sql
   \d+ spot_overview
   SELECT id, title, upvote_count, categories FROM spot_overview
   WHERE status = 'approved' ORDER BY upvote_count DESC, id LIMIT 3;
   ```

   `\d+ spot_overview` pokazuje kolumny widoku z komentarzami i jego definicję. Wynik zapytania na danych demo:

   ```text
    id |              title              | upvote_count |            categories
   ----+---------------------------------+--------------+----------------------------------
     4 | Morskie Oko o świcie            |            3 | ["Mountains", "Nature", "Water"]
     1 | Zalany kamieniołom Zakrzówek    |            2 | ["Nature", "Water"]
     2 | Przędzalnia przy Księżym Młynie |            2 | ["Architecture", "Industrial"]
   ```

3. **Wyzwalacz i transakcja.** W tej samej konsoli zmień tytuł w transakcji, a potem ją wycofaj:

   ```sql
   SELECT updated_at FROM spots WHERE id = 4;
   BEGIN;
   UPDATE spots SET title = title WHERE id = 4 RETURNING updated_at;
   UPDATE spots SET title = 'Morskie Oko (test)' WHERE id = 4 RETURNING updated_at;
   ROLLBACK;
   SELECT title, updated_at FROM spots WHERE id = 4;
   ```

   Na danych demo kolejne zapytania zwracają:

   | Zapytanie | `updated_at` | Dlaczego |
   |---|---|---|
   | `SELECT` przed zmianą | `2026-10-11 04:20:00+00` | Stała data z danych demo |
   | `SET title = title` | `2026-10-11 04:20:00+00` | Wiersz się nie zmienił, więc warunek `WHEN` nie uruchomił funkcji |
   | `SET title = 'Morskie Oko (test)'` | czas transakcji, np. `2026-12-06 17:32:27.729625+00` | Wyzwalacz ustawił datę, choć zapytanie jej nie podaje |
   | `SELECT` po `ROLLBACK` | `2026-10-11 04:20:00+00`, stary tytuł | Transakcja wycofała zmianę tytułu i daty |

4. **Zmiana w aplikacji.** Jako `ola` otwórz edycję spotu „Ruchome wydmy w Łebie” i zapisz formularz bez zmian. `SELECT updated_at FROM spots WHERE id = 11;` pokaże tę samą datę. Po zaznaczeniu dodatkowej kategorii i zapisie data będzie nowa.
5. **Transakcja w aplikacji.** Oddaj głos na stronie spotu. W logu zapytań cała zmiana jest między `BEGIN` i `COMMIT`.

### Wdrożenie na istniejącej bazie

Docker wykonuje migracje tylko przy pierwszym starcie, na pustym wolumenie. Na bazie utworzonej wcześniej uruchom migrację 23 ręcznie. Bez niej strony ze spotami zwrócą błąd 500, bo aplikacja czyta z widoku `spot_overview`. Migracja jest idempotentna (`CREATE OR REPLACE`), więc ponowne uruchomienie niczego nie psuje. Polecenie działa w PowerShell i w bashu:

```bash
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/23-spot-overview-and-updated-at-trigger.sql'
```

### Weryfikacja widoków, wyzwalaczy i transakcji

Testy uruchomiono na świeżych środowiskach Docker:

- **Wyniki przed zmianą i po niej.** Każdą metodę zwracającą spoty i zgłoszenia wywołano na starym i nowym kodzie, a modele porównano pole po polu.
  - Na danych testowych (51 spotów) 63 wywołania dały identyczne wyniki.
  - Na danych demo uzupełnionych o przypadki brzegowe różniły się tylko dwie rzeczy:
    - liczba głosów zapisanych spotów: 6 kafelków pokazuje teraz prawdziwą wartość zamiast 0 (to naprawiony błąd);
    - zdjęcie kafelka oczekującego spotu bez zdjęcia głównego. Kolejka moderacji go nie wyświetla, bo pokazuje galerię.
  
  Przypadki brzegowe w danych demo: spot bez autora, spot bez współrzędnych i kategorii, oczekujący spot ze zdjęciem tylko w galerii.
- **Test widoku i wyzwalacza: 62/62.** Obejmuje:
  - obiekty w katalogu bazy i ponowne uruchomienie migracji;
  - zawartość widoku policzoną niezależnie z tabel;
  - plan zapytania i log zapytań aplikacji;
  - strony aplikacji: Explore, profil, strona spotu, panel wyróżnionego spotu, kolejka moderacji, zgłoszenia;
  - wyzwalacz w SQL i formularz edycji w aplikacji;
  - 33 sprawdzenia metod repozytorium.
- **Próba kontrolna na poprzednim kodzie (bez widoku i wyzwalacza):**
  - zapisany spot „Przędzalnia przy Księżym Młynie” pokazuje 0 głosów zamiast 2;
  - 6 sprawdzeń wyzwalacza nie przechodzi: zapis bez zmian przesuwał datę, a usunięcie zdjęcia głównego przez autora jej nie zmieniało.
- **Sprawdzenie eksportu:** `bin/check-database-export.sh` przechodzi. Wykrył każdą z 5 celowych zmian w kopii eksportu: kolejność zdjęć w widoku, ciało funkcji, brak warunku `WHEN`, brak wyzwalacza i inny komentarz funkcji.
- **Testy regresyjne na świeżych środowiskach:** 12 zestawów z poprzednich kryteriów (685 sprawdzeń), testy logowania (58), macierzy uprawnień (154), sesji (38), dostępności (37), ról (54) i wylogowania (43), 0 błędów.

## Akcje na referencjach

Baza ma 14 kluczy obcych. Każdy ma wybrane zachowanie przy usuwaniu wiersza, na który wskazuje (`ON DELETE`), i przy zmianie jego klucza (`ON UPDATE`). Zapytania aplikacji łączą powiązane tabele przez `JOIN`. Tabela `login_attempts` celowo nie ma klucza obcego (opis w [Limicie prób logowania i dzienniku](#limit-prób-logowania-i-dziennik)).

### Reguła wyboru akcji

Akcję wyznacza odpowiedź na pytanie: kto zarządza wierszem po usunięciu wiersza nadrzędnego?

| Akcja | Kiedy | Klucze |
|---|---|---|
| `CASCADE` | Wiersz nie ma sensu bez rodzica albo należy do niego | głosy, zakładki, kategorie spotu, galeria, zgłoszenia spotu, wskazania zdjęć, powiadomienia, spoty autora |
| `RESTRICT` | Rodzic to słownik, którego używają inne wiersze | kategorie |
| `SET NULL` | Wiersz dalej jest przydatny, a rodzic był tylko jego podpisem | zdjęcie w galerii cudzego spotu, zgłoszenie |
| `NO ACTION` (domyślne) | `ON UPDATE` we wszystkich kluczach | identyfikatory się nie zmieniają (opis niżej) |

Spotem zarządza autor: edytuje go, usuwa i dostaje powiadomienia o zgłoszeniach. Dlatego spot znika razem z kontem. Zdjęciem w cudzej galerii zarządza właściciel spotu i moderacja, a zgłoszeniem moderacja. Dlatego zostają, tylko bez podpisu.

### Klucze obce

| Klucz obcy | `ON DELETE` | Uzasadnienie | Kiedy działa w aplikacji |
|---|---|---|---|
| `spots.user_id` → `users.id` | `CASCADE` | Spot to treść autora i ma właściciela, który nim zarządza. Kolumna przyjmuje `NULL` dla treści dodanych bez konta (dawne dane przykładowe); aplikacja pokazuje wtedy autora „Użytkownik”. | Tylko przy ręcznym usunięciu konta |
| `spot_images.spot_id` → `spots.id` | `CASCADE` | Zdjęcie z galerii nie istnieje bez spotu. | Usunięcie spotu |
| `spot_images.contributor_user_id` → `users.id` | `SET NULL` | Zdjęciem zarządza właściciel spotu i moderacja, a autor jest tylko podpisany. Zdjęcie zostaje w galerii bez podpisu. | Tylko przy ręcznym usunięciu konta |
| `spot_categories.spot_id` → `spots.id` | `CASCADE` | Przypisanie kategorii jest częścią spotu. | Usunięcie spotu |
| `spot_categories.category_id` → `categories.id` | `RESTRICT` | Kategoria to słownik. Usunięcie używanej kategorii zmieniłoby opis wielu spotów, więc baza na to nie pozwala. | Aplikacja nie usuwa kategorii; ręczny `DELETE` kończy się błędem |
| `spot_bookmarks.user_id` → `users.id`, `spot_bookmarks.spot_id` → `spots.id` | `CASCADE` | Zakładka łączy konto i spot, bez jednego z nich nie ma sensu. | Usunięcie spotu albo (ręcznie) konta |
| `spot_upvotes.user_id` → `users.id`, `spot_upvotes.spot_id` → `spots.id` | `CASCADE` | Głos łączy konto i spot. Głos usuniętego konta nie powinien dalej podbijać spotu. | Usunięcie spotu albo (ręcznie) konta |
| `notifications.user_id` → `users.id` | `CASCADE` | Powiadomienie ma jednego odbiorcę. | Tylko przy ręcznym usunięciu konta |
| `reports.spot_id` → `spots.id` | `CASCADE` | Zgłoszenie dotyczy konkretnego spotu. Po jego usunięciu nie ma czego poprawiać. | Usunięcie spotu, także przez administratora po zgłoszeniu |
| `reports.reporter_id` → `users.id` | `SET NULL` (od migracji 24) | Zgłoszenie obsługuje moderacja, a zgłaszający jest tylko podpisany. Wcześniej `CASCADE` kasował otwarte zgłoszenia razem z kontem, także wnioski moderatora o usunięcie spotu czekające u administratora. | Tylko przy ręcznym usunięciu konta |
| `report_photos.report_id` → `reports.id` | `CASCADE` | Wskazanie zdjęcia jest częścią zgłoszenia. | Zgłoszenia znikają razem ze spotem (kaskada przez `reports`) |
| `report_photos.spot_image_id` → `spot_images.id` | `CASCADE` | Usunięte zdjęcie nie może być dalej wskazane w zgłoszeniu. | Usunięcie zdjęcia przez autora, moderację albo przy rozwiązaniu zgłoszenia |

**Zdjęcie główne w zgłoszeniu.** Zdjęcie główne nie jest wierszem `spot_images`, więc w `report_photos` wskazuje je `spot_image_id = NULL`. Żaden klucz obcy nie usunie takiego wskazania. Robi to wyzwalacz [spots_delete_cover_report_photos](database/24-report-reference-actions.sql#L37) z funkcją [delete_cover_report_photos()](database/24-report-reference-actions.sql#L21): gdy zdjęcie główne zostaje usunięte albo zmienione, usuwa jego wskazania w zgłoszeniach tego spotu, tak jak `ON DELETE CASCADE` dla zdjęć z galerii. Wcześniej zgłoszenie zdjęcia głównego i zdjęcia z galerii po usunięciu zdjęcia głównego przez autora kończyło się przy rozwiązaniu błędem 409.

### `ON UPDATE`

Wszystkie klucze mają domyślne `ON UPDATE NO ACTION`. Klucze obce wskazują wyłącznie identyfikatory `BIGINT GENERATED ALWAYS AS IDENTITY`, których PostgreSQL nie pozwala zmienić:

```text
UPDATE spots SET id = 100 WHERE id = 1;
ERROR:  column "id" can only be updated to DEFAULT
DETAIL:  Column "id" is an identity column defined as GENERATED ALWAYS.
```

Wartość klucza nigdy się więc nie zmienia i `ON UPDATE CASCADE` nie miałby czego przenosić. Klucze naturalne (e-mail, nazwa użytkownika, nazwa kategorii) mogą się zmieniać, ale żaden klucz obcy na nie nie wskazuje. Zmiana nazwy kategorii nie dotyka więc żadnej referencji.

### `RESTRICT` a `NO ACTION`

Obie akcje blokują usunięcie wiersza, na który coś wskazuje. `RESTRICT` sprawdza referencję od razu, a `NO ACTION` dopiero na końcu polecenia. Przy kluczu z `DEFERRABLE` kontrolę można nawet odłożyć do `COMMIT`. Kategorie mają jawne `RESTRICT`, bo nie ma scenariusza, w którym używaną kategorię usuwa się i podmienia w tym samym poleceniu. Przy `ON UPDATE` różnica nie ma znaczenia, bo identyfikatory się nie zmieniają.

### Co aplikacja robi wokół kaskady

- **Pliki zdjęć.** Kaskada usuwa wiersze, ale nie pliki na dysku. [SpotService::delete()](src/Service/SpotService.php#L223) najpierw zbiera ścieżki zdjęć spotu ([findImagePaths()](src/Repository/SpotRepository.php#L416)), potem usuwa spot (kaskada w bazie), a na końcu pliki. [LocalImageStorage::delete()](src/Service/LocalImageStorage.php#L89) usuwa tylko pliki z katalogu `/uploads/`.
- **Usunięcie zgłoszonego spotu.** [deleteReportedSpot()](src/Controller/ModerationController.php#L130) nie zmienia statusu zgłoszenia, bo zgłoszenie znika razem ze spotem. Wcześniejszy kod oznaczał je jako rozwiązane przed usunięciem. Przy nieudanym usunięciu zostawało „rozwiązane” zgłoszenie przy istniejącym spocie.
- **Zgłoszenie usuniętego konta.** Kolejka moderacji pokazuje je z podpisem „Użytkownik”. [rejectReport()](src/Controller/ModerationController.php#L148) nie wysyła wtedy powiadomienia o odrzuceniu, bo nie ma odbiorcy.
- **Usuwanie konta.** Aplikacja nie ma tej funkcji. Akcje kluczy wskazujących `users` działają tylko przy ręcznym `DELETE FROM users`, np. przez administratora bazy. Takie usunięcie nie kasuje plików zdjęć z dysku. To ograniczenie do rozwiązania razem z funkcją usuwania konta.

### `JOIN` w zapytaniach

Zasada: `INNER JOIN` tam, gdzie klucz obcy z `NOT NULL` gwarantuje dopasowanie. `LEFT JOIN` tam, gdzie kolumna może być pusta (`SET NULL` albo spot bez autora). `INNER JOIN` w tych miejscach zgubiłby wiersze.

| Zapytanie | Złączenie | Dlaczego taki rodzaj |
|---|---|---|
| [Widok `spot_overview`](database/23-spot-overview-and-updated-at-trigger.sql#L8) | `spots LEFT JOIN users`, w podzapytaniu `spot_categories JOIN categories` | Spot może nie mieć autora. Każde przypisanie kategorii ma kategorię (`NOT NULL`). |
| [findBookmarkedByUserId()](src/Repository/SpotRepository.php#L73) | `spot_bookmarks JOIN spot_overview` | Zakładka zawsze wskazuje istniejący spot |
| [findPendingImageContribution()](src/Repository/SpotRepository.php#L233), [moderateImageContribution()](src/Repository/SpotRepository.php#L278), [findOwnUnpublishedImages()](src/Repository/SpotRepository.php#L356) | `spot_images JOIN spots LEFT JOIN users` | Zdjęcie zawsze należy do spotu, ale autor zdjęcia może być pusty (`SET NULL`) |
| [findPendingImageContributionGroups()](src/Repository/SpotRepository.php#L214) | `spot_overview JOIN spot_images LEFT JOIN users` | Jak wyżej, z danymi spotu z widoku |
| [findGalleryImages()](src/Repository/SpotRepository.php#L331) | `spot_images LEFT JOIN users` | Galeria pokazuje też zdjęcia bez autora |
| [ReportRepository::findByStatus()](src/Repository/ReportRepository.php#L102) | `reports JOIN spot_overview LEFT JOIN users` | Zgłoszenie zawsze ma spot. Zgłaszający może być pusty: przy `INNER JOIN` zgłoszenie usuniętego konta zniknęłoby z kolejki. |

### Pokaz akcji na referencjach

W konsoli SQL (`docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'`) każdą akcję można pokazać w transakcji wycofywanej przez `ROLLBACK`, więc dane demo zostają bez zmian.

1. **`CASCADE`: usunięcie spotu.**

   ```sql
   BEGIN;
   SELECT (SELECT count(*) FROM spot_categories WHERE spot_id = 4) AS kategorie,
          (SELECT count(*) FROM spot_images WHERE spot_id = 4) AS galeria,
          (SELECT count(*) FROM spot_upvotes WHERE spot_id = 4) AS glosy,
          (SELECT count(*) FROM spot_bookmarks WHERE spot_id = 4) AS zakladki;
   DELETE FROM spots WHERE id = 4;
   -- to samo zapytanie SELECT jeszcze raz
   ROLLBACK;
   ```

   Przed usunięciem „Morskiego Oka o świcie” zapytanie zwraca `3 | 1 | 3 | 1`, a po nim `0 | 0 | 0 | 0`.

2. **`SET NULL` i `CASCADE`: usunięcie konta.**

   ```sql
   BEGIN;
   DELETE FROM users WHERE name = 'marek';
   SELECT id, spot_id, contributor_user_id FROM spot_images ORDER BY id;
   SELECT id, spot_id, reporter_id, report_type FROM reports ORDER BY id;
   SELECT count(*) FROM spots WHERE user_id = 4;
   ROLLBACK;
   ```

   - Trzy zdjęcia marka w galeriach spotów `ola` zostają z pustym `contributor_user_id`.
   - Jego dwa zgłoszenia (spoty 5 i 10) zostają z pustym `reporter_id`.
   - Jego 7 spotów znika razem ze zgłoszeniem `ola` dotyczącym jednego z nich (spot 6).

3. **`RESTRICT`.** `DELETE FROM categories WHERE name = 'Nature';` kończy się błędem `violates foreign key constraint "spot_categories_category_id_fkey"`.
4. **`ON UPDATE`.** `UPDATE spots SET id = 100 WHERE id = 1;` kończy się błędem `column "id" can only be updated to DEFAULT`.
5. **W aplikacji.** Jako `marek` usuń własny spot. Jego kategorie, głosy, zakładki i zgłoszenia znikają razem z nim, a pliki zdjęć usuwa aplikacja.

### Weryfikacja akcji na referencjach

Testy uruchomiono na świeżych środowiskach Docker:

- **Test akcji na referencjach: 41/41.**
  - **Katalog bazy:** 14 kluczy z oczekiwanym `ON DELETE`, wszędzie `ON UPDATE NO ACTION`, identyfikatory `GENERATED ALWAYS`.
  - **Każda akcja w transakcji z `ROLLBACK`:** usunięcie spotu (`CASCADE`), usunięcie konta (`CASCADE` i `SET NULL`), używana i nieużywana kategoria (`RESTRICT`), zmiana `id` w trzech tabelach i wyzwalacz zdjęcia głównego.
  - **Przepływy w aplikacji:**
    - właściciel usuwa spot: wiersze znikają, pliki usuwa aplikacja;
    - wniosek moderatora zostaje po usunięciu jego konta, a administrator usuwa spot z tego wniosku;
    - nieudane usunięcie spotu zostawia wniosek eskalowany;
    - zgłoszenie usuniętego konta da się odrzucić;
    - zgłoszenie zdjęcia głównego i zdjęcia z galerii da się rozwiązać po usunięciu zdjęcia głównego;
    - usunięcie zgłoszonego zdjęcia z galerii usuwa jego wskazanie.
- **Próba kontrolna na poprzednim schemacie i kodzie:** 17 sprawdzeń nie przechodzi.
  - Usunięcie konta kasuje jego zgłoszenia cudzych spotów (2 → 0) i wniosek moderatora.
  - Nieudane usunięcie spotu zostawia wniosek „rozwiązany”.
  - Zgłoszenie usuniętego konta znika z kolejki, więc moderator nie ma czego rozpatrzyć.
  - Rozwiązanie zgłoszenia zdjęć po usunięciu zdjęcia głównego kończy się błędem 409.
- **Sprawdzenie eksportu:** `bin/check-database-export.sh` przechodzi (150 elementów schematu). Wykrył przywrócenie `CASCADE` dla `reports.reporter_id` i brak nowego wyzwalacza w kopii eksportu.
- **Testy regresyjne na świeżych środowiskach:** 12 zestawów z poprzednich kryteriów (685 sprawdzeń), testy logowania (58), macierzy uprawnień (154), sesji (38), dostępności (37), ról (54), wylogowania (43) oraz widoków i wyzwalaczy (62), 0 błędów.

## Diagram ERD bazy danych

Diagram przedstawia schemat PostgreSQL tworzony przez migracje z katalogu [database/](database). Plik [database-export.sql](database-export.sql) tworzy dokładnie taki sam schemat. Zgodność obu źródeł z diagramem sprawdzono przez porównanie katalogu bazy: tabel, kolumn, typów, wartości domyślnych, sposobu nadawania identyfikatorów, kluczy, ograniczeń i indeksów. Diagram pokazuje tabele. Widok `spot_overview` (odczyt danych spotu) i wyzwalacz `spots_set_updated_at` na tabeli `spots` opisuje sekcja [Widoki, wyzwalacze, funkcje i transakcje](#widoki-wyzwalacze-funkcje-i-transakcje).

```mermaid
erDiagram
    users |o--o{ spots : "dodaje"
    spots ||--o{ spot_images : "ma w galerii"
    users |o--o{ spot_images : "dodaje zdjęcie"
    spots ||--o{ spot_categories : "ma kategorie"
    categories ||--o{ spot_categories : "jest przypisana"
    users ||--o{ spot_bookmarks : "zapisuje"
    spots ||--o{ spot_bookmarks : "jest zapisany"
    users ||--o{ spot_upvotes : "głosuje"
    spots ||--o{ spot_upvotes : "otrzymuje głos"
    users ||--o{ notifications : "otrzymuje"
    users |o--o{ reports : "zgłasza"
    spots ||--o{ reports : "jest zgłoszony"
    reports ||--o{ report_photos : "wskazuje zdjęcia"
    spot_images |o--o{ report_photos : "jest wskazane"

    users {
        bigint id PK
        varchar(100) name UK "unikalna bez względu na wielkość liter"
        varchar(255) email UK "unikalny bez względu na wielkość liter"
        varchar(255) password_hash "hash bcrypt"
        varchar(20) role "user, moderator, admin"
        varchar(255) avatar_path "NULL, ścieżka do pliku"
        text bio "NULL"
        timestamptz created_at
    }
    spots {
        bigint id PK
        bigint user_id FK "NULL, autor"
        varchar(150) title
        text description "NULL"
        varchar(20) status "pending, approved, rejected"
        text rejection_reason "NULL"
        numeric latitude "NUMERIC(10,8), NULL"
        numeric longitude "NUMERIC(11,8), NULL"
        varchar(255) image_path "NULL, zdjęcie główne"
        timestamptz created_at
        timestamptz updated_at
    }
    categories {
        bigint id PK
        varchar(50) name UK
    }
    spot_categories {
        bigint spot_id PK, FK
        bigint category_id PK, FK
    }
    spot_images {
        bigint id PK
        bigint spot_id FK
        bigint contributor_user_id FK "NULL, autor zdjęcia"
        varchar(255) image_path
        varchar(20) status "pending, approved, rejected"
        timestamptz created_at
    }
    spot_bookmarks {
        bigint user_id PK, FK
        bigint spot_id PK, FK
        timestamptz created_at
    }
    spot_upvotes {
        bigint user_id PK, FK
        bigint spot_id PK, FK
        timestamptz created_at
    }
    notifications {
        bigint id PK
        bigint user_id FK
        text message_key
        jsonb message_params
        boolean is_read
        timestamptz created_at
    }
    reports {
        bigint id PK
        bigint spot_id FK
        bigint reporter_id FK "NULL po usunięciu konta zgłaszającego"
        varchar(50) report_type "category, location, photo, delete"
        text description
        varchar(20) status "pending, escalated, resolved, rejected"
        numeric proposed_latitude "NUMERIC(10,8), NULL"
        numeric proposed_longitude "NUMERIC(11,8), NULL"
        timestamptz created_at
    }
    report_photos {
        bigint id PK
        bigint report_id FK
        bigint spot_image_id FK "NULL = zdjęcie główne spotu"
    }
    login_attempts {
        bigint id PK
        varchar(255) identifier "wpisany e-mail albo nazwa, małymi literami"
        inet ip_address
        timestamptz attempted_at
    }
    maintenance_runs {
        bigint id PK
        varchar(64) task "np. cleanup"
        varchar(16) status "running, succeeded, failed, skipped"
        timestamptz started_at
        timestamptz finished_at "NULL tylko dla running"
        jsonb result "obiekt JSON z wynikiem"
    }
```

Dwie tabele celowo nie mają relacji:
- `login_attempts` (nieudane próby logowania, [limit prób](#limit-prób-logowania-i-dziennik)) zapisuje wpisany identyfikator, a nie konto, więc działa tak samo dla nieistniejących kont;
- `maintenance_runs` (historia [zadania cyklicznego](#zadanie-cykliczne-cron)) opisuje uruchomienia zadania, a nie dane użytkowników.

**Jak czytać diagram:**
- `PK` to klucz główny, `FK` klucz obcy, `UK` wartość unikalna.
- `||` oznacza dokładnie jeden, `|o` zero albo jeden, a `o{` zero albo wiele.
- Opis `NULL` oznacza kolumnę opcjonalną. Wszystkie pozostałe kolumny mają `NOT NULL`.
- Relacje wiele-do-wielu realizują tabele łączące:
  - `spot_categories` (spot ↔ kategoria), złożony klucz główny;
  - `spot_bookmarks` (zakładki), złożony klucz główny;
  - `spot_upvotes` (głosy, jeden na użytkownika i spot), złożony klucz główny;
  - `report_photos` (zgłoszenie ↔ wskazane zdjęcia). Zdjęcie główne nie jest wierszem `spot_images`, więc oznacza je `spot_image_id = NULL`. Kolumna może być pusta, dlatego tabela ma własne `id`, a powtórzeniom zapobiega `UNIQUE NULLS NOT DISTINCT (report_id, spot_image_id)`.

**Ograniczenia CHECK i UNIQUE** pilnują poprawności danych także wtedy, gdy ktoś zapisuje je z pominięciem aplikacji (np. przez `psql`):
- dozwolone wartości: rola użytkownika, statusy spotu, zdjęcia i zgłoszenia, typ zgłoszenia;
- niepuste teksty: nazwa użytkownika, tytuł spotu, nazwa kategorii, opis zgłoszenia, treść powiadomienia;
- długości zgodne z walidacją w aplikacji: bio do 500 znaków, opis spotu do 2000, powód odrzucenia do 1000, opis zgłoszenia do 2000;
- współrzędne spotu i proponowana lokalizacja: obie puste albo obie podane i w zakresie geograficznym;
- proponowaną lokalizację mają wyłącznie zgłoszenia typu `location`, a każde takie zgłoszenie ją ma;
- e-mail i nazwa użytkownika są unikalne bez względu na wielkość liter (indeksy na `LOWER(email)` i `LOWER(name)`), bo obie wartości służą jako login.

Działanie każdego ograniczenia sprawdzono w testach: odrzuca błędne dane i przyjmuje poprawne.

### Klucze obce i zachowanie przy usuwaniu

Wszystkie 14 kluczy obcych z akcjami `ON DELETE` i `ON UPDATE`, regułą ich wyboru i złączeniami `JOIN` opisuje sekcja [Akcje na referencjach](#akcje-na-referencjach).

### Model danych i normalizacja

Schemat ma 12 tabel. Tabela poniżej pokazuje, co przechowuje każda z nich i dlaczego jest osobną tabelą.

| Tabela | Co przechowuje | Relacje i uzasadnienie |
|---|---|---|
| `users` | konto: nazwa, e-mail, hash hasła, rola, profil | Autor spotów, zdjęć i zgłoszeń; właściciel zakładek, głosów i powiadomień |
| `spots` | lokacja: tytuł, opis, współrzędne, status moderacji, zdjęcie główne | N:1 do `users` (autor; `NULL` dla danych przykładowych) |
| `categories` | słownik kategorii | M:N ze spotami przez `spot_categories`; nazwa kategorii jest zapisana tylko raz |
| `spot_categories` | przypisanie kategorii do spotu | Tabela łącząca `spots` ↔ `categories` |
| `spot_images` | zdjęcia galerii dodane przez społeczność | N:1 do spotu i autora; każde zdjęcie ma własny status moderacji, dlatego jest osobnym wierszem |
| `spot_bookmarks`, `spot_upvotes` | zakładki i głosy | M:N `users` ↔ `spots`; para (użytkownik, spot) jest kluczem głównym, więc jeden użytkownik oddaje na spot najwyżej jeden głos |
| `reports` | zgłoszenia błędów w spocie | N:1 do spotu i zgłaszającego; proponowana lokalizacja to jedna para wartości, więc jest w kolumnach |
| `report_photos` | zdjęcia wskazane w zgłoszeniu | N:1 do zgłoszenia i zdjęcia; lista o zmiennej długości jest osobną tabelą, a nie kolumną |
| `notifications` | powiadomienia | N:1 do odbiorcy |
| `login_attempts` | nieudane próby logowania z ostatniej doby | Bez relacji: identyfikator nie musi należeć do konta. Osobna tabela, bo licznik prób dotyczy pary identyfikator i adres IP, a nie użytkownika |
| `maintenance_runs` | historia uruchomień zadania cyklicznego: status i wynik | Bez relacji. Wynik ma różne pola zależnie od zadania, więc jest obiektem JSON (`jsonb`), a nie zestawem kolumn |

**Postaci normalne:**
- **1NF.** Każda kolumna przechowuje jedną wartość. Listy, czyli kategorie spotu i zdjęcia wskazane w zgłoszeniu, są osobnymi tabelami. Wcześniejsze kolumny z listami, `spots.category` i `reports.proposed_photo_keys`, usunęły migracje 17 i 21. Wynik zadania `maintenance_runs.result` (obiekt JSON, np. z listą usuniętych plików) to zapis do wglądu, jak wpis w logu: aplikacja czyta go w całości i nie wyszukuje ani nie łączy po jego elementach.
- **2NF.** Tabele z kluczem złożonym (`spot_categories`, `spot_bookmarks`, `spot_upvotes`) poza kluczem mają najwyżej datę dodania. Ta data zależy od całej pary, czyli od tego, kiedy dany użytkownik zapisał dany spot. Żadna kolumna nie zależy tylko od części klucza.
- **3NF.** Kolumny zależą wyłącznie od klucza swojej tabeli. Nazwa autora, tytuł spotu i nazwa kategorii są pobierane przez `JOIN`, a nie kopiowane. Liczba głosów jest liczona w zapytaniu (`COUNT(*)` z `spot_upvotes`), a nie zapisywana w `spots`, więc nie może się rozjechać z faktycznymi głosami.

**Świadome decyzje projektowe:**
- **Zdjęcie główne w `spots.image_path`, galeria w `spot_images`.** Zdjęcie główne jest obowiązkową częścią zgłoszenia spotu i przechodzi moderację razem z nim. Zdjęcia galerii mają własnego autora i osobną moderację. Każde zdjęcie jest zapisane dokładnie w jednym miejscu, więc dane nie są dublowane.
- **Treść powiadomienia zapisana jako tekst.** Powiadomienie to zapis zdarzenia z chwili wysłania, podobnie jak e-mail. Gdy spot później zmieni nazwę, stare powiadomienie celowo pozostaje bez zmian, więc nie jest to anomalia aktualizacji.

**Typy kolumn:**

| Dane | Typ | Uzasadnienie |
|---|---|---|
| Identyfikatory | `BIGINT GENERATED ALWAYS AS IDENTITY` | Standard SQL, jeden sposób w całej bazie; `ALWAYS` nie pozwala nadać identyfikatora ręcznie |
| Współrzędne | `NUMERIC(10,8)`, `NUMERIC(11,8)` | Dokładny zapis dziesiętny (8 miejsc po przecinku, około 1 mm) bez błędów zaokrągleń typu zmiennoprzecinkowego; zakres pilnuje `CHECK` |
| Daty | `TIMESTAMPTZ` | Moment w czasie niezależny od strefy czasowej serwera |
| Statusy, role, typy zgłoszeń | `VARCHAR` + `CHECK` | Czytelne wartości; lista dozwolonych jest w ograniczeniu |
| Krótkie teksty | `VARCHAR(n)` | Nazwa użytkownika 100 i tytuł 150 znaków, tak jak w formularzach; e-mail 255, bo najdłuższy poprawny adres ma 254 znaki |
| Długie teksty | `TEXT` + `CHECK (char_length(…) <= n)` | Opis, bio i powody mają limit znaków pilnowany przez ograniczenie |
| Hash hasła | `VARCHAR(255)` | Długość zalecana dla wyniku `password_hash()` |
| Przeczytanie powiadomienia | `BOOLEAN` | Wartość tak/nie |

## Routing / endpointy

Router ([src/Routing.php](src/Routing.php)) dopasowuje metodę HTTP i ścieżkę żądania do akcji kontrolera. Wszystkie trasy są zarejestrowane w [public/index.php](public/index.php):

```php
$routing->get('/explore', $spotController, 'explore');                                      // trasa statyczna
$routing->get('/spot/details/{id:\d+}', $spotController, 'details');                       // parametr id -> details(int $id)
$routing->get('/explore/category/{category:[a-z-]+}', $spotController, 'exploreCategory'); // własne wyrażenie regularne
```

Każdy wzorzec jest kompilowany do wyrażenia regularnego z nazwanymi grupami, np. `/spot/details/{id:\d+}` → `~^/spot/details/(?P<id>\d+)$~`. Wartości grup trafiają do akcji kontrolera jako argumenty.

### Wzorce parametrów

| Zapis w trasie | Przykład adresu | Wartość w akcji | Walidacja |
|---|---|---|---|
| ścieżka stała, np. `/explore` | `/explore` | brak | dokładne dopasowanie całej ścieżki |
| `{id:\d+}` (zapis skrócony `{id}`) | `/spot/details/12` | `int $id` | tylko cyfry (inaczej trasa nie pasuje i jest 404), potem liczba całkowita ≥ 1 w zakresie `int` (inaczej 400) |
| `{category:[a-z-]+}` | `/explore/category/nature` | `string $category` | małe litery i myślnik według regexu, a kontroler sprawdza, czy kategoria istnieje (inaczej 404) |

### Query parametry

| Parametr | Przykład | Zastosowanie | Walidacja |
|---|---|---|---|
| `q` | `/explore?q=bridge` | Fraza wyszukiwania. Backend wpisuje ją w wyszukiwarkę, a JS filtruje spoty i aktualizuje adres, więc linkiem można udostępnić wyniki. | Obcięcie spacji, maksymalnie 100 znaków |
| `categories[]` | `/explore?categories[]=Nature&categories[]=Night` | Filtr kategorii, ustawiany też przez `/explore/category/{category}` | Tylko wartości z enuma `SpotCategory`, pozostałe są pomijane |
| `id` | `/spot/edit?id=12` | Spot do edycji | Liczba całkowita ≥ 1 (inaczej 400), spot musi istnieć (inaczej 404) |
| `registered`, `mail` | `/login?registered=1&mail=sent` | Komunikat po rejestracji (wzorzec Post/Redirect/Get) | Uwzględniane są tylko wartości `sent` i `failed` |
| `avatar`, `bio`, `spot`, `report` | `/profile?spot=pending` | Komunikat po zmianie awatara lub opisu, po dodaniu spotu czekającego na moderację albo po wysłaniu zgłoszenia | Porównanie z oczekiwaną wartością |

### Obsługa błędów

Router i kontrolery zgłaszają `HttpException`. Front Controller przechwytuje ją i przekazuje do `ErrorController::show()`, który zwraca stronę [error.html.php](public/views/error.html.php) z właściwym kodem HTTP. Żądania Fetch API (nagłówek `Accept: application/json`) dostają zamiast tego JSON `{"error": "komunikat"}`.

| Kod | Kiedy | Przykład |
|---|---|---|
| 400 | Nieprawidłowy identyfikator w ścieżce lub parametrze albo błędne dane akcji lub formularza | `GET /spot/details/0`, `GET /spot/edit?id=abc`, `POST /spot/add` ze złym zdjęciem |
| 401 | Chroniona trasa bez zalogowania | `GET /explore` jako gość |
| 403 | Brak wymaganej roli, cudzy zasób albo nieprawidłowy token CSRF | `GET /admin` jako zwykły użytkownik |
| 404 | Brak trasy albo zasobu | `GET /spot/details/999999`, `GET /spot/details/abc`, `GET /explore/category/xyz` |
| 405 | Ścieżka istnieje tylko dla innej metody (odpowiedź zawiera nagłówek `Allow`) | `GET /logout` → `Allow: POST` |
| 409 | Konflikt: dane zmieniły się w trakcie operacji | Równoczesna edycja i usunięcie tego samego spotu |
| 429 | Zbyt wiele nieudanych prób logowania (odpowiedź zawiera nagłówek `Retry-After`) | Szósta próba `POST /login` po pięciu błędnych hasłach |

Żądania `HEAD` są obsługiwane przez trasy GET.

### Lista tras

| Metoda | Ścieżka | Akcja | Dostęp |
|---|---|---|---|
| GET | `/` | `HomeController::index` | Publiczny (zalogowany trafia do `/explore`) |
| GET, POST | `/login` | `SecurityController::login` | Publiczny |
| GET, POST | `/register` | `SecurityController::register` | Publiczny |
| POST | `/logout` | `SecurityController::logout` | Zalogowany, z tokenem CSRF (gość trafia do logowania) |
| GET | `/explore` | `SpotController::explore` | Zalogowany |
| GET | `/explore/category/{category:[a-z-]+}` | `SpotController::exploreCategory` | Publiczny (przekierowanie do `/explore`) |
| GET, POST | `/spot/add` | `SpotController::add` | Zalogowany |
| GET, POST | `/spot/edit?id={id}` | `SpotController::edit` | Właściciel, moderator, admin |
| GET | `/spot/details/{id:\d+}` | `SpotController::details` | Publiczny (spot oczekujący widzi tylko autor i moderacja) |
| POST | `/spot/delete/{id:\d+}` | `SpotController::delete` | Właściciel i admin; moderator zgłasza do usunięcia |
| POST | `/spot/photo/delete` | `SpotController::deletePhoto` | Autor zdjęcia, właściciel spotu, moderacja |
| POST | `/spot/bookmark/{id:\d+}` | `SpotController::toggleBookmark` (JSON dla Fetch API) | Zalogowany |
| POST | `/spot/upvote/{id:\d+}` | `SpotController::upvote` (JSON dla Fetch API) | Zalogowany |
| POST | `/spot/report` | `SpotController::report` | Rola `user` |
| POST | `/spot/contribute/{id:\d+}` | `SpotController::contribute` | Zalogowany |
| POST | `/spot/image/delete/{id:\d+}` | `SpotController::deleteImage` | Autor zdjęcia |
| POST | `/spot/cover/delete/{id:\d+}` | `SpotController::deleteCoverImage` | Autor zdjęcia głównego |
| GET | `/profile` | `ProfileController::index` | Zalogowany |
| GET | `/users/{id:\d+}` | `ProfileController::publicProfile` | Publiczny |
| POST | `/profile/bio` | `ProfileController::updateBio` | Zalogowany |
| POST | `/profile/avatar` | `ProfileController::uploadAvatar` | Zalogowany |
| GET | `/admin`, `/admin/moderator`, `/admin/photos`, `/admin/reports` | `AdminPanelController` | Admin |
| POST | `/admin/role` | `AdminPanelController::changeRole` | Admin |
| GET | `/moderator`, `/moderator/photos`, `/moderator/reports` | `ModeratorPanelController` | Moderator |
| POST | `/moderate/approve`, `/moderate/reject` | `ModerationController::approve`, `reject` | Moderator, admin |
| POST | `/moderate/image/approve`, `/moderate/image/reject` | `ModerationController::approveImage`, `rejectImage` | Moderator, admin |
| POST | `/reports/resolve`, `/reports/reject` | `ModerationController::resolveReport`, `rejectReport` | Moderator, admin |
| POST | `/reports/escalate` | `ModerationController::escalateReport` | Moderator |
| POST | `/reports/delete-spot` | `ModerationController::deleteReportedSpot` | Admin |
| GET | `/notifications` | `NotificationController::index` | Zalogowany |
| GET | `/notifications/unread` | `NotificationController::unread` (JSON dla Fetch API) | Zalogowany |
| POST | `/notifications/read` | `NotificationController::markRead` (JSON dla Fetch API) | Zalogowany |
| POST | `/language` | `LanguageController::change` (zmiana języka, powrót na tę samą stronę) | Publiczny, z tokenem CSRF |

Wszystkie trasy POST wymagają poprawnego tokenu CSRF.

### Przykłady do sprawdzenia

```bash
curl -ik https://localhost:8443/spot/details/1            # 200: id przekazane do SpotController::details(int $id)
curl -ik https://localhost:8443/spot/details/0            # 400: id musi być liczbą ≥ 1
curl -ik https://localhost:8443/spot/details/abc          # 404: adres nie pasuje do wzorca \d+
curl -ik https://localhost:8443/spot/details/999999       # 404: spotu nie ma w bazie
curl -ik https://localhost:8443/logout                    # 405 i nagłówek Allow: POST
curl -ik https://localhost:8443/explore/category/nature   # 302 do /explore?categories[]=Nature
curl -ik -H "Accept: application/json" https://localhost:8443/notifications/unread  # 401 jako JSON
```

## Uruchomienie przez Docker

### Wymagania

- Docker z wtyczką Compose v2 (polecenie `docker compose`): Docker Desktop na Windows i macOS albo Docker Engine na Linuksie.
- Git.
- Wolne porty `8080`, `8443`, `5433`, `8025` i `5050`. Każdy z nich można zmienić w `.env` (patrz [Zmienne środowiskowe](#zmienne-środowiskowe)).

### Szybki start

```bash
git clone https://github.com/AimBought/wdpai-project.git
cd wdpai-project
cp .env.example .env          # potem wpisz w .env własne hasła zamiast zmien_to_haslo
docker compose up --build -d
```

W Windows PowerShell zamiast `cp` użyj `Copy-Item .env.example .env`. Plik `.env` jest potrzebny do startu, bo projekt nie ma domyślnych haseł. Ustaw je przed pierwszym uruchomieniem: baza zapamiętuje hasło przy tworzeniu (późniejszą zmianę opisuje [Zmiana hasła bazy](#zmiana-hasła-bazy)).

Pierwsze uruchomienie buduje obrazy i tworzy bazę, co może potrwać kilka minut. Stan kontenerów sprawdzisz poleceniem `docker compose ps`. Usługa `db` powinna mieć stan `healthy`, a pozostałe `running`. Healthcheck bazy łączy się przez TCP (`pg_isready -h 127.0.0.1`), tak jak aplikacja, więc stan `healthy` pojawia się dopiero po migracjach i załadowaniu danych demo. Kontener `php` startuje po nim, a aplikacja od pierwszego żądania ma działające połączenie z bazą.

| Co | Adres |
|---|---|
| Aplikacja | https://localhost:8443 (adres http://localhost:8080 przekierowuje na HTTPS) |
| Mailpit (podgląd wysłanych e-maili) | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |
| PostgreSQL z hosta (np. DBeaver) | `localhost:5433` |

Baza startuje z danymi demonstracyjnymi. Zaloguj się na jedno z [kont demo](#konta-demonstracyjne), np. `ola` z hasłem `Demo1234!`.

Przy pierwszym wejściu przeglądarka ostrzeże o certyfikacie, bo jest to certyfikat self-signed utworzony lokalnie przy pierwszym starcie kontenera. W Chrome i Edge wybierz „Zaawansowane”, potem „Przejdź do localhost”. W Firefoksie wybierz „Zaawansowane”, potem „Akceptuję ryzyko”. Wyjątek zostaje zapamiętany, bo certyfikat leży w wolumenie `tls-certs` i nie zmienia się przy kolejnych startach. Jak użyć zaufanego certyfikatu bez ostrzeżenia, opisuje [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym).

### Usługi i porty

| Usługa | Obraz | Port hosta → kontenera | Rola |
|---|---|---|---|
| `server` | `nginx:1.31.10-alpine3.24` ([docker/nginx](docker/nginx)) | `8443 → 443` (HTTPS), `8080 → 80` (przekierowanie na HTTPS) | Serwer HTTPS. Wydaje pliki statyczne z `public/`, a żądania PHP przekazuje do `php:9000` |
| `php` | `php:8.3.37-fpm-alpine3.24` ([docker/php](docker/php)) | brak (port `9000` tylko w sieci Dockera) | Aplikacja (PHP-FPM, `pdo_pgsql`, Composer) |
| `scheduler` | ten sam obraz co `php` | brak | [Zadanie cykliczne](#zadanie-cykliczne-cron): crond uruchamia `bin/cleanup.php` według `CLEANUP_SCHEDULE` |
| `db` | `postgres:16.16-alpine3.24` ([docker/db](docker/db)) | `127.0.0.1:5433 → 5432` | Baza danych PostgreSQL |
| `mailpit` | `axllent/mailpit:v1.34.0` | `127.0.0.1:8025 → 8025` (SMTP `1025` tylko w sieci Dockera) | Testowy serwer SMTP ze skrzynką WWW |
| `pgadmin-wdpai` | `dpage/pgadmin4:9.19.0` | `127.0.0.1:5050 → 80` | Panel administracyjny bazy |

Porty bazy, Mailpit i pgAdmin są otwarte tylko na adresie `127.0.0.1`, więc nie widać ich z innych komputerów w sieci. Na produkcji nie ma ich wcale.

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

### Wolumeny i trwałość danych

| Wolumen | Gdzie jest montowany | Zawartość |
|---|---|---|
| `pg-data` | `db:/var/lib/postgresql/data` | Dane PostgreSQL |
| `uploads` | `php:/app/public/uploads` i `scheduler:/app/public/uploads` (zapis), `server:/app/public/uploads` (odczyt) | Zdjęcia spotów (`spots/`) i awatary (`avatars/`) |
| `php-vendor` | `php:/app/vendor`, `scheduler:/app/vendor` | Pakiety z `composer.lock` (PHPMailer, PHPUnit) i autoloader Composera |
| `tls-certs` | `server:/etc/nginx/certs` | Certyfikat HTTPS i jego klucz, utworzone przy pierwszym starcie (nie ma ich w repozytorium) |

Przy każdym starcie kontener `php` tworzy katalogi `uploads/spots` i `uploads/avatars` i ustawia ich właściciela na `www-data`. Dzięki temu upload działa także na Linuksie, gdzie podmontowane pliki projektu należą do użytkownika hosta.

- `docker compose down` zatrzymuje i usuwa kontenery, ale **dane zostają** w wolumenach.
- `docker compose down -v` usuwa także wolumeny, czyli **bazę i wszystkie przesłane zdjęcia**. Używaj go tylko wtedy, gdy chcesz zacząć od zera.

### Inicjalizacja bazy danych

Przy pierwszym uruchomieniu, gdy wolumen `pg-data` jest pusty, PostgreSQL wykonuje w kolejności alfabetycznej pliki z katalogu [database/](database):

- migracje `01-…` – `27-…`, które tworzą schemat (migracja 23 dodaje [widok i wyzwalacz](#widoki-wyzwalacze-funkcje-i-transakcje), 24 zmienia [akcje kluczy obcych zgłoszeń](#akcje-na-referencjach), 25 dodaje tabelę [limitu prób logowania](#limit-prób-logowania-i-dziennik), 26 zapisuje [powiadomienia jako klucz tłumaczenia](#powiadomienia-w-języku-czytającego), a 27 dodaje historię [zadania cyklicznego](#zadanie-cykliczne-cron));
- `demo-data.sql`, który dodaje [dane demonstracyjne](#import-bazy-i-dane-demonstracyjne): konta wszystkich ról, spoty, zgłoszenia i powiadomienia.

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

### Połączenie pgAdmin z bazą

1. Otwórz http://localhost:5050 i zaloguj się danymi z `PGADMIN_DEFAULT_EMAIL` i `PGADMIN_DEFAULT_PASSWORD`.
2. Dodaj serwer (*Register → Server*). Na karcie *Connection* wpisz host `db`, port `5432`, a jako bazę, użytkownika i hasło wartości `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD`.

pgAdmin działa wewnątrz sieci Dockera, dlatego łączy się z `db:5432`, a nie z `localhost:5433`.

### Przydatne polecenia

```bash
docker compose ps                                      # stan kontenerów
docker compose logs -f php                             # logi PHP (tu trafiają błędy aplikacji)
docker compose logs -f db                              # logi bazy (zapytania SQL przy POSTGRES_LOG_STATEMENT=all)
docker compose logs scheduler                          # wyniki zadania cyklicznego uruchamianego przez crond
docker compose exec php php bin/cleanup.php --dry-run  # podgląd czyszczenia bez zmian (patrz Zadanie cykliczne)
docker compose exec db psql -U wdpai_user -d wdpai_db  # konsola SQL
docker compose exec php composer dump-autoload         # po dodaniu nowej klasy lub przestrzeni nazw
docker compose exec php composer test                  # testy jednostkowe (PHPUnit)
docker compose down                                    # zatrzymanie (dane zostają)
```

### Rozwiązywanie problemów

- **`port is already allocated`.** Port jest zajęty przez inny program. Zmień `APP_PORT`, `APP_HTTPS_PORT`, `POSTGRES_PORT`, `MAILPIT_PORT` lub `PGADMIN_PORT` w `.env` i uruchom ponownie `docker compose up -d`.
- **Przeglądarka ostrzega o certyfikacie.** To oczekiwane przy certyfikacie self-signed. Zaakceptuj wyjątek albo użyj zaufanego certyfikatu (patrz [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym)).
- **Po aktualizacji projektu `http://localhost:8080` nie przekierowuje na HTTPS.** Konfiguracja nginx jest w obrazie, więc trzeba go przebudować: `docker compose up --build -d`.
- **Brakuje pakietu z `composer.json`** (np. `vendor/bin/phpunit` albo `Class "PHPMailer\PHPMailer\PHPMailer" not found` w logu przy rejestracji). Katalog `vendor` leży w wolumenie `php-vendor`, który nie odświeża się przy przebudowie obrazu. Uruchom `docker compose exec php composer install`.
- **Strona 500 po pobraniu zmian, a w logu `Brak zmiennej środowiskowej …`.** Kontener działa ze starym zestawem zmiennych. Uruchom `docker compose up --build -d`.
- **`required variable POSTGRES_PASSWORD is missing a value`.** Brakuje pliku `.env` albo hasła w nim. Skopiuj `.env.example` do `.env` i ustaw hasła. Jeśli baza powstała wcześniej bez `.env`, ma dawne hasło domyślne `wdpai_password`: wpisz je w `.env`, uruchom projekt i od razu je [zmień](#zmiana-hasła-bazy).
- **Strona 500, a w logu `password authentication failed`.** Hasło w `.env` różni się od hasła, z którym powstała baza. Przywróć poprzednie albo wykonaj kroki z sekcji [Zmiana hasła bazy](#zmiana-hasła-bazy).
- **E-mail nie przychodzi.** Przyczynę podaje `docker compose logs php` (wpis „Wiadomość po rejestracji nie została wysłana”). Typowe błędy opisuje [Obsługa błędów wysyłki](#obsługa-błędów-wysyłki).
- **pgAdmin nie odpowiada zaraz po starcie.** Przy pierwszym uruchomieniu inicjalizuje się 1–2 minuty, mimo że kontener ma już stan `running`.
- **Kontener pgAdmin kończy pracę z błędem `does not appear to be a valid email address`.** Ustaw w `PGADMIN_DEFAULT_EMAIL` zwykły adres, np. `admin@example.com`.
- **Zmiany w `database/` nie są widoczne.** Skrypty inicjalizacyjne działają tylko na pustej bazie (patrz [Inicjalizacja bazy danych](#inicjalizacja-bazy-danych)).

## Zmienne środowiskowe

Konfiguracja lokalna znajduje się w pliku `.env`, który tworzysz z szablonu [.env.example](.env.example). Plik `.env` nie trafia do repozytorium. Hasła do bazy i pgAdmin są wymagane: bez nich Docker Compose nie uruchomi projektu i poda nazwę brakującej zmiennej. Pozostałe zmienne mają lokalne wartości domyślne w plikach Compose. Sama aplikacja nie ma żadnych wartości domyślnych: [config.php](config.php) czyta ustawienia wyłącznie ze środowiska. Zasady przechowywania haseł i uruchomienie na produkcji opisuje sekcja [Konfiguracja i sekrety](#konfiguracja-i-sekrety).

| Zmienna | Domyślnie (lokalnie) | Usługa | Opis |
|---|---|---|---|
| `APP_PORT` | `8080` | `server` | Port hosta dla HTTP (przekierowanie na HTTPS) |
| `APP_HTTPS_PORT` | `8443` | `server` | Port hosta, pod którym działa aplikacja przez HTTPS. Trafia też do adresu przekierowania |
| `APP_FORCE_HTTPS` | `true` | `server` | `true`: HTTP przekierowuje na HTTPS. `false`: HTTP też obsługuje aplikację (np. testy automatyczne) |
| `CLEANUP_SCHEDULE` | `30 3 * * *` | `scheduler` | Harmonogram [zadania cyklicznego](#zadanie-cykliczne-cron): 5 pól crona, czas UTC (domyślnie codziennie o 03:30) |
| `LOGIN_MAX_FAILURES_PER_ACCOUNT` | `5` | `php`, `scheduler` | Nieudane logowania na parę konto i adres IP, po których logowanie jest blokowane (patrz [Limit prób logowania i dziennik](#limit-prób-logowania-i-dziennik)) |
| `LOGIN_MAX_FAILURES_PER_IP` | `20` | `php`, `scheduler` | Nieudane logowania z jednego adresu IP (na różne konta), po których logowanie jest blokowane |
| `LOGIN_FAILURE_WINDOW_MINUTES` | `15` | `php`, `scheduler` | Okno liczenia nieudanych prób i czas blokady w minutach |
| `APP_URL` | `https://localhost:APP_HTTPS_PORT` | `php`, `scheduler` | Publiczny adres aplikacji: początek linków w e-mailach. Na produkcji wymagany |
| `MAIL_HOST` | `mailpit` | `php`, `scheduler` | Nazwa albo adres IP serwera SMTP, bez protokołu i portu (patrz [Wysyłka e-maili](#wysyłka-e-maili-smtp)). Na produkcji wymagane są wszystkie zmienne `MAIL_*` oprócz `MAIL_FROM_NAME` |
| `MAIL_PORT` | `1025` | `php`, `scheduler` | Port serwera SMTP |
| `MAIL_ENCRYPTION` | `none` | `php`, `scheduler` | `none`, `starttls` (zwykle port 587) albo `tls` (zwykle port 465) |
| `MAIL_USERNAME` | pusty | `php`, `scheduler` | Login do serwera SMTP. Pusty: wysyłka bez logowania |
| `MAIL_PASSWORD` | pusty | `php`, `scheduler` | Hasło do serwera SMTP. Podaje się je razem z loginem |
| `MAIL_FROM_ADDRESS` | `noreply@spotscout.local` | `php`, `scheduler` | Adres nadawcy |
| `MAIL_FROM_NAME` | `SpotScout` | `php`, `scheduler` | Nazwa nadawcy |
| `POSTGRES_PORT` | `5433` | `db` | Port hosta do połączeń z bazą spoza Dockera |
| `POSTGRES_HOST` | `db` | `php`, `scheduler` | Nazwa usługi bazy w sieci Dockera |
| `POSTGRES_INTERNAL_PORT` | `5432` | `php`, `scheduler` | Port bazy w sieci Dockera |
| `POSTGRES_DB` | `wdpai_db` | `db`, `php`, `scheduler` | Nazwa bazy danych |
| `POSTGRES_USER` | `wdpai_user` | `db`, `php`, `scheduler` | Użytkownik bazy danych |
| `POSTGRES_PASSWORD` | **brak, wymagane** | `db`, `php`, `scheduler` | Hasło do bazy danych |
| `POSTGRES_LOG_STATEMENT` | `none` | `db` | Logowanie zapytań SQL: `none`, `ddl`, `mod` albo `all` (patrz [Podgląd zapytań na żywo](#podgląd-zapytań-na-żywo)) |
| `MAILPIT_PORT` | `8025` | `mailpit` | Port hosta panelu WWW Mailpit |
| `PGADMIN_DEFAULT_EMAIL` | `admin@example.com` | `pgadmin-wdpai` | Login do pgAdmin. Musi być poprawnym adresem e-mail; pgAdmin odrzuca domeny specjalne, np. `.local` |
| `PGADMIN_DEFAULT_PASSWORD` | **brak, wymagane** | `pgadmin-wdpai` | Hasło do pgAdmin, co najmniej 6 znaków |
| `PGADMIN_PORT` | `5050` | `pgadmin-wdpai` | Port hosta panelu pgAdmin |

PostgreSQL odczytuje `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD` tylko przy tworzeniu bazy. Hasło zmienisz później bez utraty danych (patrz [Zmiana hasła bazy](#zmiana-hasła-bazy)). Zmiana nazwy bazy albo użytkownika wymaga odtworzenia wolumenu `pg-data`.

## Konfiguracja i sekrety

Hasła nie są zapisane w kodzie ani w plikach Compose. Lokalnie podajesz je w pliku `.env`, którego Git nie śledzi. Na produkcji pochodzą ze środowiska wdrożenia albo z menedżera sekretów, a kontenery dostają je jako pliki.

### Środowisko lokalne i produkcja

Usługi wspólne opisuje [docker-compose.yaml](docker-compose.yaml). Różnice są w dwóch osobnych plikach:

| | Lokalnie | Produkcja |
|---|---|---|
| Plik | [docker-compose.override.yaml](docker-compose.override.yaml), dołączany automatycznie przez `docker compose up` | [docker-compose.prod.yaml](docker-compose.prod.yaml), podawany jawnie |
| Skąd są hasła | plik `.env` | zmienne środowiska wdrożenia, np. ustawione z menedżera sekretów |
| Jak trafiają do kontenera | zmienna, np. `POSTGRES_PASSWORD` | plik `/run/secrets/postgres_password`, wskazany przez `POSTGRES_PASSWORD_FILE` |
| Adres aplikacji i serwer SMTP | domyślnie `localhost` i Mailpit | wymagane, bez wartości domyślnych |
| pgAdmin, Mailpit, port bazy | dostępne na `127.0.0.1` | brak |
| Konta demo | tak | nie, zastępuje je pusty [no-demo-data.sql](docker/db/no-demo-data.sql) |

W obu środowiskach brak hasła zatrzymuje start z nazwą brakującej zmiennej.

### Jak chronione są sekrety

- **Repozytorium.** [.gitignore](.gitignore) pomija `.env` i jego odmiany (np. `.env.production`), katalog `secrets/` oraz klucze i certyfikaty (`*.pem`, `*.key`, `*.crt`, `*.p12`, `*.pfx`). Wyjątkiem jest `.env.example`, który zawiera nazwy wszystkich zmiennych, a w miejscu haseł `zmien_to_haslo`.
- **Obrazy Dockera.** [.dockerignore](.dockerignore) pomija te same pliki, więc hasła nie trafiają do warstw obrazu.
- **Kod.** Konfigurację czyta klasa [Environment](src/Environment.php):
  - `secret('POSTGRES_PASSWORD')` bierze hasło ze zmiennej albo z pliku wskazanego przez `POSTGRES_PASSWORD_FILE`. Tę samą zasadę stosuje obraz PostgreSQL;
  - ustawienie obu naraz, brak pliku i pusty plik to błąd, a nie cichy wybór jednej z wartości;
  - komunikat podaje nazwę zmiennej, nigdy hasło. Użytkownik widzi zwykłą stronę 500, a przyczyna jest w logu.
- **Produkcja.** Hasła w plikach nie pojawiają się w `docker inspect`, w `docker compose config` ani w zmiennych procesów.

### Uruchomienie na produkcji

Instrukcję od pustego serwera do działającej strony zawiera sekcja [Deploy](#deploy). Zwykła konfiguracja jest w pliku `.env` na serwerze, a hasła są zmiennymi środowiskowymi w procesie, który uruchamia Compose. Mogą pochodzić z pliku dostępnego tylko dla administratora serwera (tak robi instrukcja) albo z menedżera sekretów, np. Azure Key Vault:

```bash
export POSTGRES_PASSWORD="$(az keyvault secret show --vault-name <magazyn> --name postgres-password --query value -o tsv)"
export MAIL_PASSWORD="$(az keyvault secret show --vault-name <magazyn> --name mail-password --query value -o tsv)"
docker compose up --build -d
```

Inny menedżer sekretów wystarczy podstawić w miejsce polecenia `az`. Jeśli zapisuje hasła w plikach, w sekcji `secrets` zamiast `environment` podaj `file` ze ścieżką. Hasła muszą być ustawione przy `up` i `start`. Polecenia `ps`, `logs`, `exec`, `cp`, `stop` i `restart` ich nie wymagają.

### Zmiana hasła bazy

PostgreSQL zapisuje hasło przy tworzeniu bazy, więc sama zmiana w `.env` nie wystarczy. Dane zostają na miejscu:

1. Zmień hasło w bazie. Polecenie zapyta o nie dwa razy i nie zapisze go w historii terminala ani w logu bazy:

   ```bash
   docker compose exec db psql -U wdpai_user -d wdpai_db -c '\password'
   ```

2. Wpisz nowe hasło w `.env`, a na produkcji w menedżerze sekretów, i ustaw zmienne od nowa.
3. Odtwórz kontenery: `docker compose up -d --force-recreate`. Opcja `--force-recreate` jest potrzebna, bo Compose nie zauważa zmiany wartości sekretu.

Między krokami 1 i 3 strony korzystające z bazy odpowiadają błędem 500.

### Jak to sprawdzić

```bash
git ls-files | grep -i env                                   # .env.example i kod klasy Environment, bez .env
git check-ignore -v .env .env.production secrets/db klucz.pem  # reguła z .gitignore dla każdego pliku
POSTGRES_PASSWORD= docker compose config -q                  # błąd z nazwą brakującej zmiennej
docker compose ps                                            # db, mailpit i pgadmin-wdpai tylko na 127.0.0.1
docker compose exec php composer test -- --filter EnvironmentTest
```

Polecenia działają w bashu (na Windows w Git Bash). Konfigurację produkcyjną można obejrzeć bez uruchamiania. Wynik nie zawiera haseł, tylko ścieżki `/run/secrets/…`:

```bash
APP_URL=https://spotscout.example.com MAIL_HOST=smtp.example.com MAIL_PORT=587 MAIL_ENCRYPTION=starttls \
MAIL_USERNAME=test MAIL_FROM_ADDRESS=noreply@example.com \
docker compose -f docker-compose.yaml -f docker-compose.prod.yaml config
```

### Weryfikacja konfiguracji

- **Testy jednostkowe.** [EnvironmentTest](tests/Unit/EnvironmentTest.php) ma 22 przypadki. Wprowadziłem do klasy 15 celowych błędów i testy wykryły wszystkie.
- **Start lokalny.** Nowe środowisko z niezmienionego `.env.example` uruchamia się i działa. Z pustym plikiem `.env` start się zatrzymuje.
- **Scenariusz produkcyjny (42 sprawdzenia, wszystkie przechodzą).** Osobne środowisko z `docker-compose.prod.yaml`, hasłami ze znakami `$` i `#` i serwerem SMTP z logowaniem:
  - start bez haseł zatrzymuje się z nazwą zmiennej;
  - haseł nie ma w `docker inspect`, w zmiennych kontenerów, w `docker compose config` ani w logach;
  - rejestracja, e-mail przez STARTTLS, nadanie roli administratora, logowanie i zadanie cykliczne działają z hasłami z plików;
  - nowa baza nie ma kont demo, nie publikuje portu i odrzuca hasło `wdpai_password`;
  - błędna konfiguracja sekretu (zmienna i plik naraz, zła ścieżka, pusty plik, brak obu) daje stronę 500 bez szczegółów i przyczynę w logu;
  - zmiana hasła według opisu wyżej zachowuje dane, a stare hasło przestaje działać.
- **Zmiana hasła lokalnie.** Na środowisku demo, według kroków z sekcji [Zmiana hasła bazy](#zmiana-hasła-bazy): ten sam wolumen i konta, a nowego hasła nie ma w logu bazy.
- **Regresja.** 25 zestawów testów aplikacji na środowiskach zbudowanych z nowych plików Compose przechodzi bez błędów.
- **Nazwy zmiennych.** 26 nazw w `.env.example` odpowiada dokładnie zmiennym używanym w plikach Compose.
- **Historia Gita.** Plik `.env` ani klucze nie występują w historii żadnej gałęzi.

### Ograniczenia konfiguracji

- **Dawne hasła lokalne są w historii.** `wdpai_password` i `spotscout_local_admin` były wartościami domyślnymi do pracy na własnym komputerze. Nie przepisywałem historii, ale nic już ich nie używa, więc traktuj je jako publiczne.
- **Nie łączyłem projektu z prawdziwym Key Vault.** Scenariusz produkcyjny sprawdziłem ze zmiennymi środowiskowymi, które Compose zamienia na pliki. Polecenie `az` w opisie jest przykładem.
- **Produkcyjny certyfikat HTTPS trzeba dostarczyć osobno.** Bez niego serwer utworzy certyfikat self-signed. Jak uzyskać darmowy certyfikat Let's Encrypt, opisuje sekcja [Deploy](#deploy).
- **Nie zapisuj haseł w `.env` na serwerze.** Katalog projektu jest podmontowany w kontenerach, więc procesy PHP mogłyby odczytać ten plik. Przeglądarka go nie pobierze: serwer odpowiada 403.

## Import bazy i dane demonstracyjne

[database-export.sql](database-export.sql) to eksport bazy: pełny schemat i bezpieczne dane demonstracyjne w jednym pliku. Schemat jest identyczny z wynikiem migracji 01–27 (tabele, widok, funkcje i wyzwalacze). Sekcja danych to dokładna kopia [database/demo-data.sql](database/demo-data.sql), czyli tych samych danych, które Docker ładuje przy pierwszym starcie. Cały import działa w jednej transakcji, więc przy błędzie baza zostaje pusta.

### Import do pustej bazy

Polecenia tworzą w kontenerze `db` nową, pustą bazę `spotscout_import` i importują do niej plik. Działają w PowerShell i w bashu:

```bash
docker compose cp database-export.sql db:/tmp/database-export.sql
docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" spotscout_import && psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d spotscout_import -f /tmp/database-export.sql'
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d spotscout_import -c "SELECT name, email, role FROM users"'
```

Ostatnie polecenie wyświetla konta demo. Plik nie używa poleceń specyficznych dla `psql`, więc można go też wykonać w Query Tool pgAdmina na pustej bazie.

Aplikacja działa na bazie z Dockera. Ta baza ma dokładnie te same dane co import eksportu, co potwierdza skrypt z sekcji [Sprawdzenie eksportu](#sprawdzenie-eksportu). Żeby wrócić do czystych danych demo, odtwórz bazę: `docker compose down -v`, a potem `docker compose up -d`. To polecenie usuwa wszystkie dane z lokalnej bazy i przesłane zdjęcia.

### Konta demonstracyjne

Wszystkie konta mają hasło `Demo1234!`. Zalogujesz się adresem e-mail albo nazwą.

| Rola | E-mail | Nazwa | Co pokazuje |
|---|---|---|---|
| Administrator | `admin@spotscout.example` | `admin` | Panel administratora: role kont, zgłoszenia eskalowane do usunięcia |
| Moderator | `moderator@spotscout.example` | `moderator` | Kolejka moderacji: 2 spoty, 1 zdjęcie i 3 zgłoszenia czekające na decyzję |
| Użytkownik | `ola@spotscout.example` | `ola` | Autorka 8 spotów, w tym jednego oczekującego i jednego odrzuconego z powodem |
| Użytkownik | `marek@spotscout.example` | `marek` | Autor 7 spotów, zdjęć w cudzych galeriach i zgłoszeń |

### Zawartość danych demonstracyjnych

| Dane | Zawartość |
|---|---|
| Spoty | 15 miejsc w Polsce z opisami, kategoriami i współrzędnymi: 12 zatwierdzonych (Explore pokazuje paginację), 2 czekające na moderację, 1 odrzucony |
| Zdjęcia | Ilustracje z [public/images/demo/](public/images/demo): zdjęcie główne każdego spotu, 2 zdjęcia w galeriach i 1 czekające na moderację |
| Głosy i zakładki | 9 głosów (najwięcej ma Morskie Oko, więc pojawia się w panelu wyróżnionego spotu) i 3 zakładki |
| Zgłoszenia | 3 otwarte: zmiana kategorii, poprawka lokalizacji z proponowaną pinezką i zdjęcie do usunięcia |
| Powiadomienia | 16, w tych samych formatach, które tworzy aplikacja |

Daty w danych są stałe, więc każdy import daje identyczny wynik.

### Bezpieczeństwo danych

- Wszystkie dane są fikcyjne. Adresy e-mail należą do domeny `.example`, zarezerwowanej na przykłady (RFC 2606), więc nie trafią do żadnej prawdziwej skrzynki.
- Tabela `users` zawiera tylko hashe bcrypt jawnego hasła demo. Plik nie zawiera haseł do bazy, kluczy, tokenów ani wartości z `.env`.
- Ilustracje zostały przygotowane dla projektu, więc nie naruszają praw autorskich osób trzecich.
- W historii repozytorium żaden plik `.sql` nie zawierał adresu e-mail, hasha hasła ani danych kont.
- Konta demo mają publicznie znane hasło, dlatego służą wyłącznie do lokalnego uruchomienia i prezentacji. Konfiguracja produkcyjna ([docker-compose.prod.yaml](docker-compose.prod.yaml)) ich nie ładuje. Utwórz wtedy administratora według sekcji [Pierwsze konto administratora](#pierwsze-konto-administratora).

### Sprawdzenie eksportu

Skrypt [bin/check-database-export.sh](bin/check-database-export.sh) uruchamia tymczasowy kontener PostgreSQL z tego samego obrazu co usługa `db` i buduje w nim dwie bazy: z migracji i danych demo oraz z importu eksportu. Następnie porównuje je i sprawdza bezpieczeństwo pliku. Porównanie schematu obejmuje kolumny, ograniczenia, indeksy, komentarze oraz definicje widoków, funkcji i wyzwalaczy. Nie dotyka bazy z Docker Compose. Uruchomisz go w Git Bash, WSL, Linuksie albo macOS:

```bash
bash bin/check-database-export.sh
```

```text
OK    migracje i demo-data.sql wykonane na pustej bazie
OK    import database-export.sql do pustej bazy (bez błędów)
OK    sekcja danych eksportu jest identyczna z database/demo-data.sql
OK    schemat eksportu jest identyczny ze schematem z migracji (183 elementów)
OK    dane eksportu są identyczne z danymi z migracji (categories 15, login_attempts 0, maintenance_runs 0, notifications 16, report_photos 1, reports 3, spot_bookmarks 3, spot_categories 32, spot_images 3, spot_upvotes 9, spots 15, users 4)
OK    adresy e-mail tylko w domenach przykładowych (4 adresy)
OK    brak kluczy, tokenów i jawnych haseł (w tabeli users są tylko hashe hasła demo)
WYNIK: eksport jest aktualny i bezpieczny
```

Każda zmiana schematu albo danych demo wymaga dwóch kroków:
1. Nowa migracja w `database/` i ta sama zmiana w sekcji schematu eksportu.
2. Kopia `database/demo-data.sql` między znacznikami `DANE DEMONSTRACYJNE` w eksporcie.

Skrypt wykrywa każdą rozbieżność (inny schemat, inna definicja widoku, funkcji albo wyzwalacza, inne dane, adres spoza domen przykładowych) i kończy się kodem 1. Działa też na kopii z Windows, w której pliki mają końce linii CRLF.

## Logowanie i sesja

Użytkownik loguje się adresem e-mail albo nazwą użytkownika (bez rozróżniania wielkości liter) i hasłem. Dane pochodzą z tabeli `users`, a hasło jest sprawdzane przez porównanie z hashem, nigdy jako tekst jawny.

### Przebieg logowania

```mermaid
sequenceDiagram
    actor U as Użytkownik
    participant C as SecurityController
    participant A as Authenticator
    participant R as UserRepository
    participant S as UserSession
    U->>C: POST /login (e-mail lub nazwa, hasło, _csrf_token, next)
    C->>C: sprawdzenie tokenu CSRF (zły token: 403)
    C->>A: authenticate(identyfikator, hasło)
    A->>R: findCredentialsByEmailOrName()
    R-->>A: id i hash hasła albo null
    alt konto istnieje
        A->>A: password_verify(hasło, hash)
        A->>R: updatePasswordHash(), gdy password_needs_rehash()
    else brak konta
        A->>A: password_hash(hasło), wynik pominięty (ten sam czas)
    end
    A-->>C: id użytkownika albo null
    alt błędne dane
        C-->>U: 401 i wspólny komunikat
    else poprawne dane
        C->>S: login(id): nowy identyfikator sesji, user_id w sesji
        C-->>U: 302 na adres z next albo /explore
    end
    U->>C: kolejne żądanie z ciasteczkiem sesji
    S->>R: findById(user_id), przy każdym żądaniu
    R-->>S: User (nazwa, rola)
```

### Zabezpieczenia

| Wymaganie | Rozwiązanie | Kod |
|---|---|---|
| Dane z bazy | Zapytanie parametryzowane po e-mailu albo nazwie, `LOWER()` po obu stronach. Do logowania pobierany jest tylko identyfikator i hash | [UserRepository::findCredentialsByEmailOrName()](src/Repository/UserRepository.php#L21) |
| Hasło bez tekstu jawnego | Przy rejestracji `password_hash()` (bcrypt z solą), przy logowaniu `password_verify()`. Hash jest w osobnym obiekcie `UserCredentials`, więc nie trafia do widoków ani do sesji. `#[\SensitiveParameter]` ukrywa hasło w śladach stosu | [Authenticator](src/Service/Authenticator.php#L29), [UserCredentials](src/Model/UserCredentials.php#L28) |
| Bezpieczny komunikat | „Nieprawidłowa nazwa użytkownika, adres e-mail lub hasło.” ze statusem 401, bez względu na to, czy konto istnieje. Wpisany e-mail lub nazwa wraca do pola, hasło nie | [SecurityController::login()](src/Controller/SecurityController.php#L60) |
| Ten sam czas odpowiedzi | Dla nieznanego konta `password_hash()` o tym samym koszcie co sprawdzenie hasła, więc po czasie nie da się poznać, czy konto istnieje | [Authenticator::authenticate()](src/Service/Authenticator.php#L29) |
| Aktualne hashe | `password_needs_rehash()` po udanym logowaniu. Gdy PHP zmieni domyślny algorytm albo koszt (np. PHP 8.4 podnosi koszt bcrypt z 10 do 12), hash zapisze się ponownie | [UserCredentials::needsRehash()](src/Model/UserCredentials.php#L32) |
| CSRF | Token w formularzu porównywany przez `hash_equals()`. Zły albo brakujący token daje 403 | [UserSession::isCsrfTokenValid()](src/Service/UserSession.php) |
| Przejęcie sesji (session fixation) | `session_regenerate_id(true)` przy logowaniu. Tryb ścisły (`session.use_strict_mode`): PHP nie przyjmuje identyfikatora sesji, którego sam nie utworzył | [UserSession::start()](src/Service/UserSession.php#L55), [login()](src/Service/UserSession.php#L96) |
| Ciasteczko i czas sesji | `__Host-spotscout_session` z `HttpOnly`, `SameSite=Lax` i `Secure` (aplikacja działa przez HTTPS). Zalogowanie wygasa po 60 minutach bezczynności albo 12 godzinach (szczegóły w [Sesji użytkownika](#sesja-użytkownika)) | [UserSession::start()](src/Service/UserSession.php#L55) |
| Odtworzenie tożsamości | W sesji jest tylko identyfikator użytkownika. Dane i rola są wczytywane z bazy przy każdym żądaniu, więc zmiana roli działa od razu, a sesja usuniętego konta wygasa. Strony chronione mają `Cache-Control: no-store` | [UserSession](src/Service/UserSession.php), [AppController::requireLogin()](src/Controller/AppController.php) |
| Wylogowanie | Tylko `POST /logout` z tokenem CSRF. Czyści dane sesji, wygasza ciasteczko i niszczy sesję po stronie serwera (szczegóły w [Wylogowaniu](#wylogowanie)) | [UserSession::logout()](src/Service/UserSession.php#L109) |
| Limit prób i dziennik | Po 5 nieudanych próbach dla pary konto i adres IP albo 20 z jednego adresu IP logowanie jest blokowane na 15 minut (429 z `Retry-After`). Każda nieudana i zablokowana próba trafia do logu PHP bez hasła (szczegóły w [Limicie prób logowania i dzienniku](#limit-prób-logowania-i-dziennik)) | [LoginThrottle](src/Service/LoginThrottle.php) |
| Długość danych | Identyfikator do 255 znaków, hasło do 4096 znaków. Dłuższe dane dają 400 bez sprawdzania hasła | [SecurityController::login()](src/Controller/SecurityController.php#L144) |

### Przekierowanie po zalogowaniu

- Po udanym logowaniu serwer odpowiada `302` (wzorzec Post/Redirect/Get), więc odświeżenie strony nie wysyła formularza ponownie. Domyślny cel to `/explore`.
- Użytkownik wraca na stronę, która wymagała logowania. Adres powrotu przekazuje parametr `next`:
  - link „Zaloguj się” na stronie 401 (np. `/login?next=/profile`);
  - link „Log in” w nagłówku i w dolnej nawigacji na stronach dostępnych dla gości (np. ze szczegółów spotu);
  - link w komunikacie „Sesja wygasła” po żądaniu Fetch.

  Formularz przenosi `next` w ukrytym polu, także po błędnej próbie.
- Zalogowany użytkownik, który otworzy `/login`, trafia od razu na adres z `next` albo do `/explore`.
- [LoginRedirect](src/Service/LoginRedirect.php) przyjmuje tylko ścieżki tej aplikacji, żeby link logowania nie mógł przenieść na obcą stronę (otwarte przekierowanie):
  - adres zaczyna się od jednego `/` i nie ma schematu ani hosta;
  - nie zawiera `//` na początku, `\` ani znaków sterujących (np. nowej linii, która mogłaby rozbić nagłówek `Location`);
  - nie prowadzi do `/`, `/login`, `/logout` ani `/register` (pętla logowania albo strona dla gości).

  W każdym innym przypadku cel to `/explore`.

| `next` | Przekierowanie po zalogowaniu |
|---|---|
| `/profile`, `/spot/details/4`, `/explore?q=zamek` | ten adres |
| `//evil.example`, `https://evil.example/`, `/\evil.example`, `javascript:alert(1)` | `/explore` |
| `/login`, `/register`, `/`, adres z nową linią, adres dłuższy niż 2000 znaków | `/explore` |

Po żądaniu `POST` bez sesji (np. upvote po wylogowaniu w innej karcie) strona 401 prowadzi do zwykłego `/login`: adresu akcji formularza nie da się otworzyć ponownie.

### Weryfikacja logowania

- **Test logowania** (curl w Pythonie i przeglądarka Chrome): 57 sprawdzeń, wszystkie spełnione:
  - logowanie e-mailem, nazwą i wielkimi literami;
  - nowy identyfikator sesji po zalogowaniu, odrzucenie identyfikatora wymyślonego przez klienta;
  - błędne hasło, nieznane konto, nieznana nazwa i puste pola: ten sam status 401 i ten sam komunikat, a hasło nie wraca w odpowiedzi;
  - brakujący albo zły token CSRF: 403;
  - tożsamość: nazwa w nagłówku i dane profilu, zmiana roli w bazie działa bez ponownego logowania, sesja usuniętego konta przestaje działać;
  - wylogowanie: stare ciasteczko traci ważność, `GET /logout` daje 405;
  - wszystkie hasła w bazie to hashe bcrypt (`$2y$`), a hash z niskim kosztem (4) jest po zalogowaniu przeliczany na koszt 10;
  - `next`: 3 poprawne adresy i 13 prób przekierowania na obcą stronę lub do pętli;
  - pełny scenariusz w przeglądarce: `/profile` → strona 401 → logowanie → powrót na `/profile`; link w komunikacie o wygasłej sesji prowadzi z powrotem na bieżącą stronę.
- **Czas odpowiedzi przy błędnym logowaniu** (mediana z 25 prób, środowisko Docker na Windowsie):

  | | Istniejące konto, złe hasło | Nieistniejące konto | Stosunek |
  |---|---|---|---|
  | Przed zmianą | 1304 ms | 637 ms | 0,49 |
  | Po zmianie | 1042 ms | 992 ms | 0,95 |

  Przed zmianą sam czas odpowiedzi pozwalał sprawdzić, czy konto o danym adresie istnieje.
- **Walidator W3C:** 18 stron HTML, w tym logowanie z `next`, strona 401 i szczegóły spotu oglądane przez gościa: bez błędów.
- **Testy regresyjne:** 12 zestawów z poprzednich kryteriów (685 sprawdzeń) i test dostępności (37 sprawdzeń), 0 błędów.

## Sesja użytkownika

Sesję obsługuje wyłącznie [UserSession](src/Service/UserSession.php): to jedyna klasa, która czyta i zapisuje `$_SESSION`. Sesja trzyma użytkownika zalogowanego między podstronami. Uprawnienia zawsze pochodzą z bazy danych, nigdy od klienta.

### Cykl życia sesji

| Moment | Co się dzieje |
|---|---|
| Każde żądanie | [start()](src/Service/UserSession.php#L55) ustawia parametry ciasteczka i wznawia sesję. Gdy w sesji jest użytkownik, [expireIfNeeded()](src/Service/UserSession.php#L172) sprawdza limity czasu i zapisuje czas żądania, a [refreshFromDatabase()](src/Service/UserSession.php#L227) wczytuje z bazy dane i rolę |
| Logowanie | [login()](src/Service/UserSession.php#L96): nowy identyfikator sesji (`session_regenerate_id(true)`, stary jest usuwany), zapis `user_id` oraz czasów zalogowania i ostatniego żądania, nowy token CSRF |
| 60 minut bez żądań | Zalogowanie wygasa: sesja dostaje nowy identyfikator i traci użytkownika oraz token CSRF. Strona chroniona odpowiada 401 z komunikatem „Sesja wygasła po 60 minutach bezczynności. Zaloguj się ponownie.” (dla Fetch ten sam komunikat w JSON), a formularz logowania pokazuje go raz |
| 12 godzin od zalogowania | To samo, nawet przy ciągłej aktywności. Komunikat: „Sesja wygasła 12 godzin po zalogowaniu.” |
| Wylogowanie | [logout()](src/Service/UserSession.php#L109), tylko `POST /logout` z tokenem CSRF: czyści dane sesji, wygasza ciasteczko i niszczy sesję na serwerze (patrz [Wylogowanie](#wylogowanie)) |
| Usunięcie konta | Przy następnym żądaniu `refreshFromDatabase()` nie znajduje użytkownika, więc usuwa go z sesji i nadaje nowy identyfikator |

PHP sam usuwa stare pliki sesji tylko losowo (domyślnie przy 1% żądań) i nie sprawdza ich wieku przy odczycie. Dlatego limity czasu liczy aplikacja, a `session.gc_maxlifetime` jest ustawione na 60 minut, żeby PHP nie usunął aktywnej sesji wcześniej.

W pliku sesji (na serwerze) są tylko: `user_id`, `logged_in_at`, `last_activity`, token CSRF i jednorazowe komunikaty. Nie ma tam roli, adresu e-mail ani hasła.

### Ciasteczko i ustawienia PHP

| Ustawienie | Wartość | Po co |
|---|---|---|
| Nazwa | `__Host-spotscout_session` (HTTPS); `spotscout_session` tylko przy HTTP bez przekierowania (`APP_FORCE_HTTPS=false`, np. testy) | Domyślne `PHPSESSID` zdradza technologię. Prefiks `__Host-` sprawia, że przeglądarka przyjmie ciasteczko tylko z `Secure`, `Path=/` i bez `Domain`, więc nie da się go podłożyć z innej subdomeny ani przez HTTP |
| `HttpOnly` | tak | JavaScript (np. wstrzyknięty skrypt) nie odczyta identyfikatora sesji |
| `SameSite` | `Lax` | Ciasteczko nie jest wysyłane przy żądaniach POST i Fetch wysyłanych z innych witryn, tylko przy zwykłym przejściu linkiem (GET). Tokeny CSRF dodatkowo chronią formularze |
| `Secure` | tak (przez HTTPS) | Identyfikator nie przejdzie niezaszyfrowanym połączeniem. Aplikacja domyślnie działa przez HTTPS, a HTTP przekierowuje (patrz [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym)) |
| `Path` / `Domain` | `/` / brak | Ciasteczko dla całej aplikacji, tylko dla tego hosta |
| Czas życia ciasteczka | 0 (sesyjne) | Znika po zamknięciu przeglądarki |
| `session.use_strict_mode` | 1 | PHP odrzuca identyfikator, którego sam nie utworzył (ochrona przed narzuceniem sesji) |
| `session.use_only_cookies`, `session.use_trans_sid` | 1, 0 (domyślne) | Identyfikator tylko w ciasteczku, nigdy w adresie URL |
| Długość identyfikatora | 32 znaki szesnastkowe, 128 bitów losowości (domyślne) | Nie da się go odgadnąć |
| `session.cache_limiter` | `nocache` (domyślne) | Strony z sesją mają `Cache-Control: no-store`, więc po wylogowaniu przycisk Wstecz nie pokaże danych z pamięci podręcznej |

Za odwrotnym proxy z HTTPS aplikacja musi dostać informację o HTTPS od serwera (`$_SERVER['HTTPS']`). Nagłówek `X-Forwarded-Proto` od klienta jest ignorowany.

### Dane klienta nie są źródłem uprawnień

| Co przysyła klient | Jak traktuje to aplikacja |
|---|---|
| Identyfikator sesji | Wskazuje tylko plik sesji. Kto jest zalogowany, wynika z `user_id` zapisanego przez serwer po sprawdzeniu hasła. Wymyślony identyfikator jest zastępowany nowym |
| Rola, uprawnienia | Nie istnieją po stronie klienta. Rola jest wczytywana z bazy przy każdym żądaniu, a inne ciasteczka (np. `role=admin`, `user_id=1`) aplikacja ignoruje, bo czyta wyłącznie ciasteczko sesji |
| Identyfikatory w formularzach (`spot_id`, `user_id`, `notification_ids[]`, `photo_key`) | Wskazują obiekt, ale o dostępie decyduje użytkownik z sesji: cudzego spotu nie da się edytować ani usunąć (403), cudze powiadomienia nie zostaną oznaczone, zmianę roli wykona tylko administrator |
| Nadmiarowe pola (np. `role` w formularzu opisu profilu) | Kontroler czyta tylko pola, których się spodziewa |
| Adresy powrotu (`return_to`, `next`) | Lista dozwolonych adresów albo tylko lokalne ścieżki (patrz [Przekierowanie po zalogowaniu](#przekierowanie-po-zalogowaniu)) |
| Nagłówki `X-Forwarded-For`, `X-Forwarded-Proto` | Nie wpływają na sesję ani na ciasteczko |
| Token CSRF | Musi pasować do tokenu tej sesji (`hash_equals()`). Token z innej sesji daje 403 |

### Weryfikacja sesji

Test sesji (zapytania HTTP i przeglądarka Chrome): 38 sprawdzeń, wszystkie spełnione.

- **Przechodzenie między podstronami:** 12 podstron po zalogowaniu, na każdej ten sam użytkownik w nagłówku, ten sam identyfikator sesji i żadnego nowego ciasteczka. W przeglądarce użytkownik zostaje zalogowany po przejściu ze szczegółów spotu na profil.
- **Ciasteczko:**
  - nazwa, `HttpOnly`, `SameSite=Lax`, `Path=/`, bez `Domain` i daty wygaśnięcia, bez `Secure` przez HTTP;
  - wariant HTTPS sprawdzony w PHP CLI: `__Host-spotscout_session` z `Secure`;
  - `document.cookie` w przeglądarce nie zawiera sesji;
  - `X-Forwarded-Proto: https` od klienta niczego nie zmienia.
- **Regeneracja:** nowy identyfikator po zalogowaniu. Identyfikator sprzed zalogowania i sprzed wylogowania nie daje dostępu, a wymyślony identyfikator zostaje zastąpiony.
- **Limity czasu** (przez cofnięcie znaczników czasu w pliku sesji):
  - po 59 minutach bezczynności użytkownik nadal jest zalogowany, a czas aktywności się odświeża;
  - po 61 minutach: 401 z komunikatem, nowy identyfikator, komunikat raz w formularzu logowania, ponowne logowanie działa;
  - 12 godzin od zalogowania mimo aktywności: 401;
  - na stronie publicznej użytkownik widzi ją jako gość, a żądanie Fetch dostaje 401 z komunikatem w JSON.
- **Zawartość pliku sesji:** tylko `user_id`, znaczniki czasu i token CSRF.
- **Próby podrobienia uprawnień:**
  - ciasteczka `role=admin` i `user_id=1`;
  - zmiana własnej roli przez `POST /admin/role` (403);
  - pola `role` i `user_id` w formularzu opisu;
  - edycja i usunięcie cudzego spotu przez podanie jego `spot_id` (403);
  - oznaczenie cudzych powiadomień (0 oznaczonych);
  - token CSRF z innej sesji (403);
  - panel moderatora dla zwykłego użytkownika (403).

Testy regresyjne na świeżych środowiskach: 12 zestawów z poprzednich kryteriów (685 sprawdzeń), test logowania (57) i test dostępności (37), 0 błędów.

## Wylogowanie

Wylogowanie kończy sesję na serwerze i w przeglądarce. Ani przycisk Wstecz, ani ponowne wysłanie żądania z dawnym ciasteczkiem nie przywraca dostępu.

### Co się dzieje po kliknięciu „Wyloguj”

Przycisk w nagłówku (na telefonie w profilu) wysyła `POST /logout` z tokenem CSRF. Obsługują to [SecurityController::logout()](src/Controller/SecurityController.php#L308) i [UserSession::logout()](src/Service/UserSession.php#L109).

| Co | Jak | Efekt |
|---|---|---|
| Dane sesji | `$_SESSION = []` i `session_destroy()` | Plik sesji znika z serwera, a identyfikator nie wskazuje już żadnych danych |
| Ciasteczko | `setcookie()` z pustą wartością, datą w przeszłości i tymi samymi atrybutami co ciasteczko sesji (`path=/`, `HttpOnly`, `SameSite=Lax`, przez HTTPS także `Secure`) | Przeglądarka usuwa ciasteczko (`Max-Age=0`) |
| Stary identyfikator | Tryb ścisły sesji (`session.use_strict_mode`) | Wysłany ponownie, np. przez curl, nie zostaje przyjęty: serwer nadaje nowy, pusty identyfikator, a chroniona trasa daje 401 |
| Token CSRF | Był zapisany w zniszczonej sesji | Nowa sesja dostaje nowy token, a stary daje 403 |
| Pamięć podręczna | Nagłówek `Clear-Site-Data: "cache"`, a wszystkie strony mają `Cache-Control: no-store` | Przeglądarka nie przechowuje kopii stron z danymi użytkownika |
| Strona docelowa | Przekierowanie do `/login?logged_out=1` | Komunikat „Wylogowano. Aby wrócić, zaloguj się ponownie.” (`role="status"`). Komunikat jest w adresie, a nie w sesji, więc odpowiedź wylogowania nie ustawia nowego ciasteczka sesji |

- **Kończy się tylko bieżąca sesja.** Logowanie na innym urządzeniu albo w innej przeglądarce to osobna sesja i działa dalej.
- **`Clear-Site-Data` celowo bez `"cookies"` i `"storage"`.** Te wartości usunęłyby zapisany motyw (`localStorage`) i ciasteczka innych aplikacji na `localhost`, np. pgAdmin. Ciasteczko sesji aplikacja wygasza sama.
- **Nagłówek nie spowalnia wylogowania.** Pomiar w Chrome (7 prób z nagłówkiem i 7 bez) nie wykazał różnicy w czasie obsługi przekierowania.

### Przycisk Wstecz i ponowione żądania

- **Ponowione żądanie.** Każda chroniona trasa (`GET` i `POST`, także przez Fetch) z ciasteczkiem i tokenem sprzed wylogowania daje 401 i nie zmienia danych. Strony publiczne pokazują widok gościa.
- **Wstecz z pamięci podręcznej HTTP.** Nie działa, bo strony mają `Cache-Control: no-store`: chronione strony z [requireLogin()](src/Controller/AppController.php#L121), a pozostałe z domyślnych nagłówków sesji PHP. Przycisk Wstecz pobiera więc stronę z serwera, który widzi już gościa: `/profile` daje 401 „Zaloguj się, aby kontynuować”, a szczegóły spotu wyświetlają się bez menu konta.
- **Wstecz z bfcache.** Przeglądarka może przywrócić całą stronę z pamięci (bfcache) w stanie z chwili jej opuszczenia.
  - Chrome 158 wpuszcza do bfcache także strony z `no-store`. Po wylogowaniu nie przywraca ich tylko dlatego, że zmieniło się ciasteczko `HttpOnly` (w CDP powód `CacheControlNoStoreHTTPOnlyCookieModified`).
  - To heurystyka jednej przeglądarki, więc aplikacja ma własne zabezpieczenie. [site-header.js](public/js/site-header.js#L224) wczytuje ponownie stronę zalogowanego użytkownika, którą przeglądarka przywróciła z bfcache (zdarzenie `pageshow` z `persisted`). O dostępie decyduje wtedy serwer. Strony gościa nie są przeładowywane.

### Przypadki brzegowe

| Sytuacja | Wynik |
|---|---|
| „Wyloguj” po wygaśnięciu sesji (60 minut bezczynności albo 12 godzin od zalogowania) | Przekierowanie do logowania z komunikatem o wygaśnięciu, bez strony błędu |
| Drugie kliknięcie „Wyloguj” albo stara karta po wylogowaniu w innej | Przekierowanie do logowania, bez strony błędu |
| Zalogowany użytkownik bez tokenu albo ze złym tokenem, np. formularz z obcej strony | 403, użytkownik pozostaje zalogowany (ochrona przed CSRF) |
| `GET /logout` | 405 z nagłówkiem `Allow: POST` |
| Inna otwarta karta | Traci dostęp przy pierwszym żądaniu: akcja przez Fetch pokazuje komunikat z linkiem do logowania, a odświeżenie daje 401 |

Poprawione przy tym kryterium: w dwóch pierwszych sytuacjach użytkownik, który i tak był już wylogowany, widział stronę błędu 403 („Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy” albo „Brak dostępu”).

### Ręczne sprawdzenie

W przeglądarce: zaloguj się, otwórz profil, a potem szczegóły dowolnego spotu. Kliknij „Wyloguj” i dwa razy Wstecz. Szczegóły spotu wyświetlą się bez menu konta, a profil pokaże 401.

Przez curl (`-k` akceptuje lokalny certyfikat self-signed), z wartością ciasteczka `__Host-spotscout_session` i polem `_csrf_token` skopiowanymi z przeglądarki po zalogowaniu:

```bash
curl -ks -o /dev/null -w "%{http_code}\n" -b "__Host-spotscout_session=…" https://localhost:8443/profile   # 200
curl -ks -D - -o /dev/null -b "__Host-spotscout_session=…" -d "_csrf_token=…" https://localhost:8443/logout \
  | grep -iE "^(location|set-cookie|clear-site-data)"                                                 # przekierowanie, wygaszone ciasteczko
curl -ks -o /dev/null -w "%{http_code}\n" -b "__Host-spotscout_session=…" https://localhost:8443/profile   # 401
```

### Weryfikacja wylogowania

Test wylogowania (zapytania HTTP i Chrome z włączonym bfcache): 43 sprawdzenia, wszystkie spełnione.

- **Odpowiedź wylogowania:**
  - 302 do `/login?logged_out=1`;
  - jeden nagłówek `Set-Cookie`, który wygasza ciasteczko z tymi samymi atrybutami;
  - `Clear-Site-Data` i `no-store`;
  - plik sesji usunięty z serwera;
  - nowa sesja ma nowy identyfikator i token, a stary token daje 403.
- **Każda trasa z `public/index.php` z ciasteczkiem i tokenem sprzed wylogowania:**
  - 13 chronionych tras `GET` i 22 `POST` daje 401, a 6 publicznych pokazuje widok gościa; baza się nie zmienia;
  - żądania Fetch dostają 401 w JSON;
  - stary identyfikator nie jest przyjmowany ponownie.
- **Przypadki brzegowe** z tabeli wyżej. Do tego:
  - wylogowanie moderatora i administratora: ich panele i zmiana roli ze starą sesją dają 401;
  - dwie sesje tego samego konta: wylogowanie w jednej nie kończy drugiej.
- **Chrome:**
  - Wstecz, odświeżenie i Dalej po wylogowaniu: szczegóły spotu jako gość, profil z 401;
  - druga karta traci dostęp przy pierwszym żądaniu.
- **Zabezpieczenie bfcache:**
  - serwer kończy sesję, gdy strona profilu czeka w bfcache, a ciasteczko w przeglądarce się nie zmienia. Chrome przywraca wtedy stronę z bfcache;
  - bez zabezpieczenia (próba kontrolna) widać stary profil z nazwą użytkownika. Z zabezpieczeniem strona wczytuje się ponownie i pokazuje 401;
  - test wyłącza w Chrome monitor presji pamięci (`--memory-pressure-off`). Przy małej ilości wolnej pamięci Chrome czyści bfcache i próba kontrolna nie miałaby czego przywrócić.

Testy regresyjne na świeżych środowiskach: 12 zestawów z poprzednich kryteriów (685 sprawdzeń), testy logowania (58), macierzy uprawnień (154), sesji (38), dostępności (37) i ról (54), 0 błędów. Walidator W3C nie zgłasza błędów na stronie logowania z komunikatem o wylogowaniu.

## Role użytkowników

Aplikacja ma trzy role, a każde konto ma dokładnie jedną. Rola jest zapisana w bazie i backend mapuje ją na uprawnienia. Każdą rolę można pokazać na osobnym koncie demonstracyjnym.

| Rola (kod w bazie) | Skąd konto ją ma | Co daje | Konto demo |
|---|---|---|---|
| Użytkownik (`user`) | Każde nowe konto po rejestracji | Explore, dodawanie, edycja i usuwanie własnych spotów, głosy, zakładki, zdjęcia w cudzych spotach, zgłoszenia | `ola`, `marek` |
| Moderator (`moderator`) | Nadaje administrator | Wszystko, co użytkownik, poza zgłaszaniem spotów, a do tego panel moderatora: akceptacja i odrzucanie spotów i zdjęć (z wyjątkiem własnych), rozpatrywanie zgłoszeń, wnioski o usunięcie spotu do administratora | `moderator` |
| Administrator (`admin`) | Nadaje inny administrator, a pierwsze konto polecenie CLI (patrz [Pierwsze konto administratora](#pierwsze-konto-administratora)) | Wszystko, co moderator, a do tego zmiana ról, usuwanie spotów i decyzje w zgłoszeniach eskalowanych. Publikuje bez moderacji | `admin` |

Pełna lista operacji jest w [Funkcjach według ról](#funkcje-według-ról) i w [Macierzy uprawnień](#macierz-uprawnień).

### Zapis w bazie

- **Kolumna i ograniczenia.** `users.role` ma typ `VARCHAR(20) NOT NULL DEFAULT 'user'` i ograniczenie `CHECK (role IN ('user', 'moderator', 'admin'))` ([07-user-roles.sql](database/07-user-roles.sql)). Baza odrzuci inną wartość także wtedy, gdy ktoś zapisuje dane z pominięciem aplikacji.
- **Dlaczego kolumna, a nie osobna tabela ról.** Konto ma jedną rolę, a zbiór ról jest mały i stały, więc kolumna wystarcza. Tabela ról z relacją wiele-do-wielu miałaby sens, gdyby role tworzono w trakcie działania aplikacji albo konto mogło mieć kilka ról naraz.

### Mapowanie w backendzie

- **Jedna lista ról.** [User::ROLES](src/Model/User.php#L21) to jedyna lista ról w PHP: kod z bazy i klucz tłumaczenia nazwy w interfejsie (`role.user`, `role.moderator`, `role.admin`). Korzystają z niej:
  - walidacja w [AdminPanelController::changeRole()](src/Controller/AdminPanelController.php#L43) i w repozytorium;
  - lista wyboru w panelu administratora.

  Konstruktor `User` odrzuca rolę spoza tej listy.
- **Metody modelu.** Uprawnienia sprawdzają metody `isAdmin()`, `isModerator()`, `isStaff()` (moderator albo administrator) i `hasRole()`. Widoki nie porównują nazw ról jako tekstu. Dostają wynik tych metod od kontrolera, np. `currentUserIsStaff`.
- **Kontrolery.** Żądanie bez wymaganej roli zatrzymuje [requireRole()](src/Controller/AppController.php#L145): gość dostaje 401, zła rola 403 (patrz [Uprawnienia użytkowników](#uprawnienia-użytkowników)).
- **Rola zawsze z bazy.** Rola nie jest zapisana w sesji ani w ciasteczku. [UserSession](src/Service/UserSession.php#L227) wczytuje ją z bazy przy każdym żądaniu. Dlatego zmiana roli działa od następnego wczytania strony, bez ponownego logowania.

### Nadawanie ról

- **Rejestracja** zawsze tworzy konto z rolą `user`. Pole `role` dopisane do formularza jest ignorowane.
- **Panel administratora.** Administrator zmienia role w zakładce „Użytkownicy” (`POST /admin/role`). Po zapisie widzi komunikat, np. „Zmieniono rolę użytkownika marek na: Moderator.”
- **Własna rola.** Administrator nie może zmienić własnej roli. W jego wierszu nie ma formularza, a ręczne wywołanie trasy kończy się kodem 403 i komunikatem „Nie możesz zmienić własnej roli. Może to zrobić inny administrator.” Dzięki temu jedyny administrator nie odbierze sobie dostępu do panelu.
- **Zmiana w transakcji.** [changeRoleAsAdmin()](src/Repository/UserRepository.php#L139) blokuje wiersze obu kont (`SELECT … FOR UPDATE`) i jeszcze raz sprawdza w bazie, czy osoba zmieniająca rolę nadal jest administratorem. Wiersze są blokowane zawsze w kolejności `id`, więc dwie transakcje nie zakleszczą się. Gdy dwóch administratorów odbiera sobie role w tej samej chwili, druga zmiana czeka na pierwszą i dostaje 403. W bazie zawsze zostaje co najmniej jeden administrator.
- **Błędne dane:** nieznana rola daje 400 z listą dozwolonych ról, nieistniejące konto 404, a brak tokenu CSRF 403.

### Prezentacja ról na osobnych kontach

Wszystkie konta mają hasło `Demo1234!` (patrz [Konta demonstracyjne](#konta-demonstracyjne)). Żeby mieć dwa konta zalogowane jednocześnie, użyj drugiej przeglądarki albo okna prywatnego.

| Co sprawdzić | `ola` (Użytkownik) | `moderator` | `admin` |
|---|---|---|---|
| Odznaka przy nazwie w nagłówku | brak | Moderator | Admin |
| Przycisk w profilu | brak | Panel moderatora | Panel administratora |
| `/moderator` | 403 | ✓ kolejka moderacji | 403 (ma własny panel z tymi samymi zakładkami) |
| `/admin` | 403 | 403 | ✓ użytkownicy i role |
| Cudzy spot, np. [Przędzalnia przy Księżym Młynie](https://localhost:8443/spot/details/2) (autor: `marek`) | „Zgłoś Spot” | „Oznacz spot do usunięcia” (wniosek do administratora) | „Usuń spot” z powodem |
| Zgłoszenia eskalowane do usunięcia spotu | brak | brak | sekcja „Eskalowane do administratora” |

Zmiana roli na żywo:

1. Zaloguj się jako `marek` w jednym oknie i jako `admin` w drugim.
2. Jako `admin` otwórz Profil, potem Panel administratora. W wierszu `marek` wybierz „Moderator” i kliknij Zapisz.
3. Jako `marek` odśwież stronę. Bez ponownego logowania marek ma odznakę Moderator i dostęp do `/moderator`.
4. Jako `admin` przywróć rolę „Użytkownik”. Po odświeżeniu marek znowu dostaje 403 na `/moderator`.

### Weryfikacja ról

Test ról (zapytania HTTP, PHP CLI na bazie z danymi demonstracyjnymi i przeglądarka Chrome): 54 sprawdzenia, wszystkie spełnione.

- **Baza:**
  - typ kolumny i wartość domyślna;
  - `CHECK` odrzuca nieznaną rolę przy `INSERT` i `UPDATE`, a `NOT NULL` pustą;
  - lista `User::ROLES` jest zgodna z ograniczeniem w bazie;
  - jest konto demo w każdej roli;
  - rejestracja z dopisanym polem `role=admin` tworzy konto z rolą `user`.
- **Backend:**
  - konstruktor `User` odrzuca nieznaną rolę;
  - metody modelu działają poprawnie dla każdej roli;
  - repozytorium nie zmienia roli, gdy osoba zmieniająca nie jest administratorem;
  - repozytorium rzuca wyjątek przy próbie zmiany własnej roli.
- **Osobne konta:** dla gościa, `ola`, `marek`, `moderator` i `admin` odznaka, przycisk w profilu, kody odpowiedzi `/explore`, `/moderator` i `/admin` oraz przyciski przy cudzym spocie są zgodne z tabelą wyżej.
- **Zmiana roli:**
  - marek dostaje rolę moderatora, potem administratora, a na koniec wraca do roli użytkownika; każda zmiana działa w tej samej sesji od następnego żądania;
  - komunikat po zapisie pokazuje się raz;
  - zmiana własnej roli daje 403, zarówno z formularza, jak i przez Fetch;
  - nieznana rola daje 400, nieistniejące konto 404, a brak tokenu CSRF 403.
- **Równoczesne zmiany:**
  - transakcja, która odbiera rolę markowi, trzyma blokadę przez 4 s. W tym czasie marek próbuje odebrać rolę adminowi. Serwer czeka na blokadę i odpowiada 403, a admin zostaje administratorem;
  - w 20 próbach admin i marek (obaj administratorzy) odbierają sobie role w tej samej chwili. Za każdym razem udaje się dokładnie jedna zmiana i zostaje jeden administrator.
- **Próba kontrolna:** test podmienia zmianę roli na zwykły `UPDATE`, bez blokady i bez ponownego sprawdzenia administratora. Oba testy równoczesności wtedy nie przechodzą: we wszystkich 20 próbach aplikacja zostaje bez administratora.
- **Przeglądarka:**
  - zmiana roli z listy wyboru działa i pokazuje komunikat;
  - panel przy 320 i 768 px nie przewija się w bok;
  - nazwa roli w tabeli mieści się w jednym wierszu, a nazwy ról w liście wyboru nie są ucinane. Polskie nazwy są dłuższe od kodów, dlatego przy tym kryterium komórka z formularzem na telefonie zajmuje całą szerokość karty.

Testy regresyjne na świeżych środowiskach: 12 zestawów z poprzednich kryteriów (685 sprawdzeń), testy logowania (57), macierzy uprawnień (153), sesji (38) i dostępności (37), 0 błędów. Walidator W3C nie zgłasza błędów w HTML 15 stron, w tym panelu administratora, ani w CSS.

## Uprawnienia użytkowników

O dostępie zawsze decyduje serwer, przed wykonaniem operacji. Widoki ukrywają przyciski, których użytkownik nie może użyć, ale to tylko wygoda: ręczne wywołanie takiej trasy (formularzem, curl albo Fetch) kończy się odpowiedzią 401 lub 403 i nie zmienia danych.

### Macierz uprawnień

✓ oznacza dostęp. „Właściciel” to autor spotu albo zdjęcia.

| Operacja | Trasy | Gość | Użytkownik | Właściciel | Moderator | Administrator |
|---|---|---|---|---|---|---|
| Strona główna, logowanie, rejestracja | `GET /`, `/login`, `/register` | ✓ | przekierowanie do Explore | przekierowanie | przekierowanie | przekierowanie |
| Szczegóły zatwierdzonego spotu, profil publiczny | `GET /spot/details/{id}`, `/users/{id}` | ✓ | ✓ | ✓ | ✓ | ✓ |
| Szczegóły spotu oczekującego lub odrzuconego | `GET /spot/details/{id}` | 404 | 404 | ✓ | ✓ | ✓ |
| Explore, dodanie spotu, profil, powiadomienia | `GET /explore`, `/spot/add`, `/profile`, `/notifications…` i ich `POST` | 401 | ✓ | ✓ | ✓ | ✓ |
| Zakładka, upvote, dodanie zdjęć do zatwierdzonego spotu | `POST /spot/bookmark/{id}`, `/spot/upvote/{id}`, `/spot/contribute/{id}` | 401 | ✓ | ✓ | ✓ | ✓ |
| Edycja spotu | `GET` i `POST /spot/edit` | 401 | 403 (autor zdjęć w spocie zarządza tylko nimi) | ✓ | ✓ z powodem | ✓ z powodem |
| Usunięcie spotu | `POST /spot/delete/{id}` | 401 | 403 | ✓ | przekazanie administratorowi, z powodem | ✓ z powodem |
| Usunięcie zdjęcia z galerii | `POST /spot/photo/delete` | 401 | 403 (własne zdjęcie: ✓) | ✓ | ✓ z powodem | ✓ z powodem |
| Usunięcie własnego zdjęcia lub zdjęcia głównego | `POST /spot/image/delete/{id}`, `/spot/cover/delete/{id}` | 401 | 403 dla cudzego | ✓ | 403 dla cudzego | 403 dla cudzego |
| Zgłoszenie spotu | `POST /spot/report` | 401 | ✓ | ✓ | 403 | 403 |
| Panel moderatora | `GET /moderator`, `/moderator/photos`, `/moderator/reports` | 401 | 403 | 403 | ✓ | 403 (ma własny panel) |
| Akceptacja i odrzucenie spotów oraz zdjęć | `POST /moderate/approve`, `/moderate/reject`, `/moderate/image/…` | 401 | 403 | 403 | ✓, ale nie własnych (403) | ✓ |
| Rozpatrzenie i odrzucenie zgłoszenia | `POST /reports/resolve`, `/reports/reject` | 401 | 403 | 403 | ✓, ale nie eskalowanych (403) | ✓ |
| Eskalacja zgłoszenia do administratora | `POST /reports/escalate` | 401 | 403 | 403 | ✓ | 403 |
| Usunięcie spotu na podstawie zgłoszenia | `POST /reports/delete-spot` | 401 | 403 | 403 | 403 | ✓ |
| Panel administratora, zmiana roli | `GET /admin…`, `POST /admin/role` | 401 | 403 | 403 | 403 | ✓, ale nie własnej roli (403) |

Rola każdej trasy jest też w kolumnie „Dostęp” w [Liście tras](#lista-tras).

### Jak serwer sprawdza uprawnienia

1. **Najpierw tożsamość i rola.** Każda chroniona akcja zaczyna się od [requireLogin()](src/Controller/AppController.php#L121) albo [requireRole()](src/Controller/AppController.php#L145), jeszcze przed sprawdzeniem tokenu CSRF i odczytem danych. Rola pochodzi z bazy (patrz [Sesja użytkownika](#sesja-użytkownika)).
2. **Potem konkretny obiekt.** Akcja wczytuje spot, zdjęcie albo zgłoszenie i sprawdza, czy użytkownik jest właścicielem lub członkiem zespołu moderacji. Przykłady:
   - [SpotController::edit()](src/Controller/SpotController.php#L135) i [canView()](src/Controller/SpotController.php#L342);
   - [deleteImage()](src/Controller/SpotController.php#L222);
   - [ModerationController::validatedPendingSpot()](src/Controller/ModerationController.php#L228) (moderator nie zatwierdzi własnego spotu);
   - [validatedReport()](src/Controller/ModerationController.php#L266).
3. **Dopiero potem operacja.** Gdy operacja sama sprawdza autora w bazie (np. `DELETE … WHERE contributor_user_id = :user_id`), przy braku zmian serwer rozróżnia, czy obiektu nie ma (404), czy należy do kogoś innego (403).

| Odpowiedź | Kiedy |
|---|---|
| 401 | Brak sesji albo sesja wygasła. Strona z linkiem do logowania z powrotem na bieżący adres |
| 403 | Zalogowany użytkownik bez uprawnień: zła rola, cudzy obiekt, moderacja własnego spotu, zmiana własnej roli przez administratora, zły token CSRF |
| 404 | Obiekt nie istnieje albo jest niewidoczny dla użytkownika. Spot oczekujący lub odrzucony widzą tylko autor i zespół moderacji; dla innych jest 404, a nie 403, żeby nie zdradzać, że taki spot istnieje (zalecenie OWASP) |
| 405 | Zła metoda HTTP, np. `GET` na trasie, która przyjmuje tylko `POST` |

Żądania Fetch dostają ten sam status z treścią JSON `{"error": "…"}`.

Poprawione przy tym kryterium: usunięcie cudzego zdjęcia (`POST /spot/image/delete/{id}`) i zdjęcia głównego cudzego spotu (`POST /spot/cover/delete/{id}`) dawało 404, tak samo jak dla nieistniejącego zdjęcia. Te zdjęcia są publicznie widoczne w galerii, więc teraz odpowiedzią jest 403 „Możesz usuwać tylko własne zdjęcia.”, a 404 zostaje dla zdjęć, których nie ma.

### Ręczne sprawdzenie

```bash
# Gość: 401
curl -ks -o /dev/null -w "%{http_code}\n" https://localhost:8443/admin
# Użytkownik (ciasteczko sesji ze strony po zalogowaniu jako ola): 403
curl -ks -o /dev/null -w "%{http_code}\n" -b "__Host-spotscout_session=…" https://localhost:8443/admin
curl -ks -o /dev/null -w "%{http_code}\n" -b "__Host-spotscout_session=…" -d "_csrf_token=…" -d user_id=3 -d role=admin https://localhost:8443/admin/role
curl -ks -o /dev/null -w "%{http_code}\n" -b "__Host-spotscout_session=…" -d "_csrf_token=…" https://localhost:8443/spot/delete/2
```

### Weryfikacja uprawnień

Test macierzy uprawnień wywołuje ręcznie każdą trasę z `public/index.php` jako gość, użytkownik (ola), właściciel (marek), moderator i administrator.

- **Kompletność:** test odczytuje listę tras z `index.php` i nie przejdzie, jeśli któraś trasa nie ma oczekiwań w macierzy. Nowa trasa bez sprawdzonych uprawnień od razu wyjdzie w teście.
- **Zabronione wywołania** mają poprawne pola i token CSRF, więc zatrzymać je może tylko sprawdzenie uprawnień. Po każdym test porównuje stan bazy (spot marka, spot oczekujący, rola oli, zdjęcie, zgłoszenia, liczba spotów).
- **Dozwolone wywołania** mają celowo błędne dane (np. nieznany identyfikator), więc pokazują, że sprawdzenie uprawnień je przepuściło, bez zmiany danych. Dodatkowo właściciel naprawdę usuwa własny spot, a użytkownik dodaje i usuwa zakładkę.
- **Wynik:** 153 sprawdzenia, wszystkie spełnione: 142 wywołania na 44 trasach, z czego 73 odrzucone kodem 401 lub 403 bez zmiany danych.
- **Także sprawdzone:**
  - 401 i 403 w JSON dla Fetch;
  - 405 dla złej metody;
  - ola nie widzi przycisków edycji i usunięcia przy spocie marka ani linków do paneli, a ręczne wywołanie tych tras daje 403.

Testy regresyjne na świeżych środowiskach: 12 zestawów z poprzednich kryteriów (685 sprawdzeń), testy logowania (57), sesji (38) i dostępności (37), 0 błędów.

## Security Bingo

Wszystkie 25 pól karty Security Bingo jest zaznaczonych. Kolumna „Sprawdzenie” opisuje, co zweryfikował automatyczny test na działającej aplikacji (sekcja [Weryfikacja Security Bingo](#weryfikacja-security-bingo)).

| Pole | Zabezpieczenie | Jak jest zrealizowane | Dowód w kodzie | Sprawdzenie |
|---|---|---|---|---|
| A1 | Ochrona przed SQL injection | Każde zapytanie z danymi użytkownika to `prepare()` z parametrami `:nazwa`. `ATTR_EMULATE_PREPARES => false`, więc wartości idą do bazy osobno od treści zapytania | [UserRepository::findCredentialsByEmailOrName()](src/Repository/UserRepository.php#L21), [Database](src/Database.php#L25) | Logowanie z `' OR '1'='1' --` daje 401. Wyszukiwanie `'; DROP TABLE users; --` nie zmienia bazy. Nazwa z apostrofem zapisuje się dosłownie. W `src/` żadne zapytanie nie dokleja zmiennej |
| B1 | Nie zdradzam, czy e-mail istnieje | Wspólny komunikat „Nieprawidłowa nazwa użytkownika, adres e-mail lub hasło.” (401) i ten sam czas odpowiedzi dla nieznanego konta | [SecurityController::login()](src/Controller/SecurityController.php#L60), [Authenticator::authenticate()](src/Service/Authenticator.php#L29) | Nieznane konto i złe hasło: ten sam komunikat i status |
| C1 | Walidacja formatu e-maila po stronie serwera | `filter_var(…, FILTER_VALIDATE_EMAIL)` i limit 100 znaków przy rejestracji | [SecurityController::register()](src/Controller/SecurityController.php#L99) | `zly@` daje 400 z komunikatem przy polu |
| D1 | `UserRepository` jako singleton / DI | Wstrzykiwanie zależności: jedna instancja tworzona w Front Controllerze i przekazywana konstruktorom jako `UserRepositoryInterface` | [public/index.php](public/index.php#L83) | `new UserRepository(` występuje w kodzie dokładnie raz |
| E1 | Logowanie i rejestracja tylko przez HTTPS | nginx z certyfikatem na porcie 443. HTTP odpowiada 301 na ten sam adres przez HTTPS, zanim żądanie trafi do PHP | [default.conf.template](docker/nginx/default.conf.template#L21), [docker-compose.yaml](docker-compose.yaml) | `GET` i `POST /login` oraz `GET /register` przez HTTP: 301 na HTTPS bez przetwarzania danych. Certyfikat dla `localhost` i `127.0.0.1` |
| A2 | Login i rejestracja przyjmują dane tylko przez POST | Router rejestruje dla `/login` i `/register` tylko GET (formularz) i POST (obsługa). Inna metoda daje 405 z nagłówkiem `Allow` | [public/index.php](public/index.php), [Routing](src/Routing.php#L100) | `PUT /login`: 405, `Allow: GET, POST, HEAD`. `DELETE /register`: 405 |
| B2 | Token CSRF w formularzu logowania | Ukryte pole `_csrf_token` porównywane przez `hash_equals()` | [UserSession::isCsrfTokenValid()](src/Service/UserSession.php#L137), [login.html.php](public/views/login.html.php) | `POST /login` bez tokenu: 403 |
| C2 | Token CSRF w formularzu rejestracji | Jak w B2 | [SecurityController::register()](src/Controller/SecurityController.php#L99) | `POST /register` bez tokenu: 403 |
| D2 | Ograniczam długość wejścia | Logowanie: identyfikator do 255 znaków, hasło do 4096. Rejestracja: nazwa i e-mail do 100 znaków, hasło do 72 bajtów (limit bcrypt). Te same limity w `maxlength` i walidacji JS | [SecurityController](src/Controller/SecurityController.php#L144), [register.js](public/js/register.js) | Za długi identyfikator, hasło, nazwa i e-mail dają 400. 37 × „ą” (74 bajty) jest odrzucone, 72 bajty przechodzą |
| E2 | Hasła jako hash (bcrypt) | `password_hash($password, PASSWORD_DEFAULT)` i `password_verify()`, przeliczenie hasha po zmianie ustawień PHP | [Authenticator::hashPassword()](src/Service/Authenticator.php#L51), [UserCredentials](src/Model/UserCredentials.php#L26) | Każdy hash w bazie zaczyna się od `$2y$` i ma 60 znaków |
| A3 | Hasła nigdy w logach | `#[\SensitiveParameter]` na parametrach z hasłem, `zend.exception_ignore_args = On`, `ErrorHandler` loguje tylko komunikat, plik i linię. Dziennik logowań zapisuje identyfikator i IP, nigdy hasło | [ErrorHandler::describe()](src/ErrorHandler.php#L55), [docker/php/Dockerfile](docker/php/Dockerfile) | Hasło użyte w nieudanym logowaniu i w rejestracji nie występuje w logu PHP ani w tabeli `login_attempts` |
| B3 | Nowy identyfikator sesji po logowaniu | `session_regenerate_id(true)` i tryb ścisły sesji (`session.use_strict_mode`) | [UserSession::login()](src/Service/UserSession.php#L99) | Po zalogowaniu inny identyfikator. Stary nie daje dostępu (401) |
| C3 | Ciasteczko sesji z `HttpOnly` | `session_set_cookie_params(['httponly' => true, …])` | [UserSession::start()](src/Service/UserSession.php#L66) | Nagłówek `Set-Cookie` ma `HttpOnly` |
| D3 | Ciasteczko sesji z `Secure` | Przez HTTPS `secure => true` i prefiks `__Host-`, z którym przeglądarka przyjmie ciasteczko tylko z `Secure` | [UserSession::start()](src/Service/UserSession.php#L66) | `__Host-spotscout_session=…; path=/; secure; HttpOnly; SameSite=Lax` |
| E3 | Ciasteczko z `SameSite` | `SameSite=Lax`: ciasteczko nie idzie z formularzy i Fetch z innych witryn. `Strict` wylogowywałby przy wejściu z linku na innej stronie, a formularze chronią tokeny CSRF | [UserSession::start()](src/Service/UserSession.php#L66) | `SameSite=Lax`, bez `Domain`, `Path=/` |
| A4 | Limit prób logowania | 5 nieudanych prób na parę konto i IP albo 20 z jednego IP w 15 minut. Potem 429 z `Retry-After`, bez sprawdzania hasła | [LoginThrottle](src/Service/LoginThrottle.php#L33), [migracja 25](database/25-login-attempts.sql) | Szósta próba (nawet z dobrym hasłem): 429 i `Retry-After` ≈ 900 s. Inne konto działa. Sukces zeruje licznik. Limit IP. Stare próby nie blokują |
| B4 | Walidacja złożoności hasła | Co najmniej 8 znaków, najwyżej 72 bajty | [SecurityController::register()](src/Controller/SecurityController.php#L99) | 7 znaków daje 400 z komunikatem |
| C4 | Sprawdzenie, czy e-mail jest już w bazie | Unikalny indeks `LOWER(email)`. Zajęty adres daje tę samą odpowiedź co rejestracja, a właściciel adresu dostaje e-mail o próbie (opis niżej) | [SecurityController::register()](src/Controller/SecurityController.php#L253), [MailService::sendAccountExistsEmail()](src/Service/MailService.php#L46) | Ten sam status, `Location` i treść. Konto nie powstaje. E-mail do właściciela w Mailpit. Mediana czasu zajęty/nowy: 0,87 i 1,31 w dwóch przebiegach (po 4 próby, w granicach szumu) |
| D4 | Escapowanie danych w widokach (XSS) | `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` w każdym widoku, `textContent` w JavaScripcie. Do tego Content-Security-Policy z nonce | [spot-card.html.php](public/views/partials/spot-card.html.php), [site-header.js](public/js/site-header.js#L32), [ContentSecurityPolicy](src/ContentSecurityPolicy.php#L33) | Nazwa `<script>alert("xss")</script>` wyświetla się jako tekst. Żadna z 17 stron nie zgłasza naruszeń CSP, a wstrzyknięty skrypt jest blokowany |
| E4 | Brak stack trace w produkcji | `display_errors = Off`, `ErrorHandler` pokazuje stronę 500, szczegóły trafiają do logu. `expose_php = Off` i `server_tokens off` ukrywają wersje | [docker/php/Dockerfile](docker/php/Dockerfile), [ErrorHandler](src/ErrorHandler.php#L24) | Strona 404 bez śladu stosu i ścieżek. Brak `X-Powered-By`, nagłówek `Server: nginx` bez wersji |
| A5 | Sensowne kody HTTP | 400, 401, 403, 404, 405, 409, 429 (tabela kodów w sekcji [Routing / endpointy](#routing--endpointy)) | [AppController](src/Controller/AppController.php#L121) | Każdy kod sprawdzony na prawdziwej trasie |
| B5 | Hasło nie trafia do widoków | Po błędzie formularz zwraca nazwę i e-mail, nigdy hasło. Hash jest tylko w `UserCredentials` używanym przy logowaniu | [SecurityController](src/Controller/SecurityController.php#L60) | Hasło z nieudanego logowania i rejestracji nie występuje w odpowiedzi |
| C5 | Z bazy tylko minimalne dane o użytkowniku | Logowanie pobiera `id` i `password_hash`, pozostałe zapytania pobierają konto bez hasha. Nigdzie nie ma `SELECT *` | [UserRepository::findById()](src/Repository/UserRepository.php#L39) | `password_hash` pobiera tylko zapytanie logowania |
| D5 | Poprawne wylogowanie | Czyszczenie danych sesji, wygaszenie ciasteczka, `session_destroy()` (szczegóły w [Wylogowaniu](#wylogowanie)) | [UserSession::logout()](src/Service/UserSession.php#L109) | Po wylogowaniu stary identyfikator daje 401 |
| E5 | Log nieudanych logowań (bez haseł) | Wpis w logu PHP przy każdej nieudanej i zablokowanej próbie: identyfikator w cudzysłowie (znaki sterujące zakodowane) i adres IP | [LoginThrottle::recordFailure()](src/Service/LoginThrottle.php#L60) | Wpisy obecne, bez hasła. Znak nowej linii w identyfikatorze nie tworzy fałszywego wpisu |

### HTTPS w środowisku lokalnym

- **Przekierowanie.** `http://localhost:8080` odpowiada `301` na `https://localhost:8443` z tą samą ścieżką. Port HTTPS po stronie hosta pochodzi z `APP_HTTPS_PORT`, bo nginx w kontenerze go nie zna.
- **Certyfikat.** Przy pierwszym starcie kontenera `server` skrypt [05-spotscout-self-signed-cert.sh](docker/nginx/05-spotscout-self-signed-cert.sh) tworzy certyfikat self-signed dla `localhost` i `127.0.0.1` (ważny 825 dni) i zapisuje go w wolumenie `tls-certs`. Klucza nie ma w repozytorium ani w obrazie.
- **PHP widzi HTTPS.** nginx przekazuje `HTTPS=on`, więc ciasteczko sesji ma prefiks `__Host-` i flagę `Secure`.
- **Testy automatyczne** mogą ustawić `APP_FORCE_HTTPS=false`. HTTP obsługuje wtedy aplikację, a HTTPS dalej działa.
- **HSTS.** Nagłówek `Strict-Transport-Security` nie jest wysyłany lokalnie, bo przeglądarka wymuszałaby wtedy HTTPS dla każdej aplikacji na `localhost`. Przy wdrożeniu pod własną domeną z zaufanym certyfikatem warto go dodać (`add_header Strict-Transport-Security "max-age=31536000" always;`).

**Certyfikat bez ostrzeżenia (opcjonalnie).** Narzędzie [mkcert](https://github.com/FiloSottile/mkcert) tworzy certyfikat podpisany lokalnym urzędem, któremu ufa przeglądarka. Po instalacji mkcert:

```bash
mkcert -install
mkcert -cert-file spotscout.crt -key-file spotscout.key localhost 127.0.0.1
docker compose cp spotscout.crt server:/etc/nginx/certs/spotscout.crt
docker compose cp spotscout.key server:/etc/nginx/certs/spotscout.key
docker compose restart server
```

Pliki `spotscout.crt` i `spotscout.key` usuń potem z katalogu projektu: zostają w wolumenie.

### Limit prób logowania i dziennik

| Sytuacja | Odpowiedź |
|---|---|
| Nieudana próba | 401 i wspólny komunikat. Wiersz w `login_attempts` (identyfikator małymi literami, IP, czas) i wpis w logu PHP |
| 5 nieudanych prób dla pary identyfikator i IP w 15 minut | Kolejne próby dla tej pary: 429, `Retry-After` i komunikat „Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za N min.”. Hasło nie jest sprawdzane, nawet poprawne |
| 20 nieudanych prób z jednego IP w 15 minut (różne konta) | 429 dla wszystkich logowań z tego adresu (zgadywanie haseł do wielu kont) |
| Zablokowana próba | Wpis w logu, ale bez wiersza w tabeli, więc blokada nie przedłuża się przy kolejnych próbach |
| Udane logowanie | Usuwa nieudane próby tej pary |

- **Konto nie jest zdradzane.** Limit liczy się po wpisanym identyfikatorze, więc nieistniejące konto jest blokowane dokładnie tak samo.
- **Właściciel konta nie zostanie zablokowany przez obcego.** Para z adresem IP sprawia, że atakujący z innego adresu nie zablokuje logowania właścicielowi.
- **Dane w tabeli.** Tabela `login_attempts` nie ma klucza obcego do `users` i nie przechowuje haseł. Wiersze starsze niż doba usuwa codzienne [zadanie cykliczne](#zadanie-cykliczne-cron), więc żądanie logowania nie wykonuje dodatkowego `DELETE`.
- **Konfiguracja.** Wartości zmienisz zmiennymi `LOGIN_MAX_FAILURES_PER_ACCOUNT`, `LOGIN_MAX_FAILURES_PER_IP` i `LOGIN_FAILURE_WINDOW_MINUTES`.

Wpisy w logu PHP (`docker compose logs php`):

```text
[SpotScout] Nieudane logowanie: identyfikator="ola", IP=172.18.0.1
[SpotScout] Logowanie zablokowane (limit prób): identyfikator="ola", IP=172.18.0.1, odblokowanie za 888 s
```

Adres IP pochodzi z `REMOTE_ADDR`. W Dockerze wszystkie połączenia z hosta mają adres bramy sieci Dockera. Za dodatkowym serwerem proxy trzeba w nginx włączyć moduł `real_ip`, inaczej wszyscy użytkownicy mieliby wspólny limit IP.

### Rejestracja bez ujawniania kont

- **Zajęty adres e-mail.** Odpowiedź jest taka sama jak po założeniu konta: przekierowanie na `/login?registered=1&mail=sent` i komunikat „Registration complete. Check your inbox”. Czas odpowiedzi też jest podobny, bo w obu przypadkach jest hash hasła, próba zapisu i wysyłka e-maila. Właściciel adresu dostaje wiadomość „SpotScout: próba rejestracji na Twój adres e-mail” z informacją, że konto już istnieje.
- **Zajęta nazwa użytkownika** jest zgłaszana wprost. Nazwy są publiczne (profile, autorzy spotów), więc nic nie zdradzają.
- **Kolejność sprawdzeń.** Nazwa jest sprawdzana przed zapisem, więc odpowiedź o nazwie nie zależy od tego, czy e-mail istnieje.

### Nagłówki bezpieczeństwa i Content-Security-Policy

| Nagłówek | Wartość | Po co | Gdzie |
|---|---|---|---|
| `Content-Security-Policy` | `default-src 'self'`; `script-src 'self' https://unpkg.com 'nonce-…'`; `style-src 'self' https://unpkg.com 'unsafe-inline'`; `img-src 'self' data: blob: https://unpkg.com https://*.tile.openstreetmap.org`; `connect-src 'self'`; `object-src 'none'`; `base-uri 'self'`; `form-action 'self'`; `frame-ancestors 'none'` | Wstrzyknięty skrypt się nie wykona: dopuszczone są tylko własne pliki, Leaflet z unpkg i skrypt motywu z jednorazowym nonce. `'unsafe-inline'` w `style-src` dotyczy atrybutów `style` z adresem zdjęcia (kafelki spotów) | [ContentSecurityPolicy](src/ContentSecurityPolicy.php#L33), wysyłany w [public/index.php](public/index.php#L49) |
| `X-Content-Type-Options` | `nosniff` | Przeglądarka nie zgaduje typu pliku, np. nie uruchomi przesłanego pliku jako skryptu | [security-headers.conf](docker/nginx/snippets/security-headers.conf) |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Inne witryny nie dostają ścieżki ani parametrów adresu | [security-headers.conf](docker/nginx/snippets/security-headers.conf) |
| `X-Frame-Options` | `DENY` | Strony nie da się osadzić w ramce (clickjacking), także w starszych przeglądarkach | [security-headers.conf](docker/nginx/snippets/security-headers.conf) |
| `Server` | `nginx` (bez wersji) | `server_tokens off` | [default.conf.template](docker/nginx/default.conf.template#L6) |
| `X-Powered-By` | brak | `expose_php = Off` | [docker/php/Dockerfile](docker/php/Dockerfile) |

Nagłówki z nginx dotyczą każdej odpowiedzi, także plików statycznych i błędów (`always`).

### Bezpieczny upload

Zanim plik trafi na dysk, serwer sprawdza jego rozmiar, rozszerzenie, typ MIME odczytany z treści i wymiary obrazu, niezależnie od przeglądarki. Plik dostaje losową nazwę (`random_bytes`) z rozszerzeniem z listy, więc nie da się nadpisać innego pliku ani zapisać `.php`. Gdyby taki plik pojawił się w katalogu uploadów inną drogą, nginx go nie wykona. Reguły, komunikaty i sposób sprawdzenia opisuje sekcja [Przesyłanie zdjęć](#przesyłanie-zdjęć).

### Autoryzacja po stronie serwera

Każda chroniona akcja zaczyna się od `requireLogin()` albo `requireRole()` w [AppController](src/Controller/AppController.php#L121). Ukrycie przycisku w widoku niczego nie zabezpiecza. Macierz uprawnień wszystkich tras opisuje sekcja [Uprawnienia użytkowników](#uprawnienia-użytkowników).

### Świadomie pominięte

| Pomysł | Dlaczego nie |
|---|---|
| Singleton `UserRepository` | Pole D1 dopuszcza DI, które jest lepsze: zależność widać w konstruktorze i łatwo ją podmienić w teście |
| Atrybuty `AllowMethods` przy akcjach | Router już przypisuje metodę do trasy i zwraca 405 z nagłówkiem `Allow` |
| `SameSite=Strict` | Wejście z linku na innej stronie wylogowywałoby użytkownika. Przed CSRF chronią tokeny w formularzach |
| CAPTCHA, Cloudflare | Limit prób (A4) wystarcza lokalnie. Przy wdrożeniu można dodać ochronę przed botami po stronie usługi |
| HSTS lokalnie | Opis w [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym) |
| Weryfikacja adresu e-mail i reset hasła | Aplikacja nie ma tych procesów |

### Weryfikacja Security Bingo

Testy uruchomiono na świeżych środowiskach Docker z ustawieniami domyślnymi (przekierowanie na HTTPS, limit 5/20/15 min):

- **Test Security Bingo: 73/73.** Każde z 25 pól ma co najmniej jedno sprawdzenie na działającej aplikacji, a zakres opisuje kolumna „Sprawdzenie”. Doszło sprawdzenie nagłówków na stronie, pliku CSS, JS i obrazie oraz odrzucenia złośliwych plików przy uploadzie.
- **Test Content-Security-Policy w Chrome: 21/21.** Obejmuje:
  - 17 stron gościa, użytkownika, moderatora i administratora bez naruszeń CSP, z działającym skryptem motywu;
  - wczytane kafelki mapy i pinezki;
  - podgląd awatara z adresu `blob:`;
  - zablokowanie wstrzykniętego skryptu bez nonce i skryptu z obcej domeny.
- **Próba kontrolna na kodzie sprzed zmian (gałąź `main`):**
  - `http://…/login` odpowiada 200 bez przekierowania, a ciasteczko nie ma `Secure`;
  - brak CSP i pozostałych nagłówków, a `Server: nginx/1.31.10` i `X-Powered-By: PHP/8.3.37` zdradzają wersje;
  - po 6 złych hasłach dobre hasło dalej loguje (brak limitu), a log nie ma wpisów o nieudanych próbach;
  - rejestracja na zajęty e-mail odpowiada 400 i komunikatem „Konto z tym adresem e-mail już istnieje.”;
  - hasło 73 bajty i login 256 znaków są przyjmowane.
- **Sprawdzenie eksportu:** `bin/check-database-export.sh` przechodzi (161 elementów schematu, z tabelą `login_attempts`).
- **Walidator W3C:** 0 błędów na stronach logowania (także z komunikatem po rejestracji) i rejestracji, z atrybutem `nonce` i nowymi `maxlength`.
- **Testy regresyjne na świeżych środowiskach:** 12 zestawów z poprzednich kryteriów (685 sprawdzeń), testy logowania (58), macierzy uprawnień (154), sesji (38), dostępności (37), ról (54), wylogowania (43), widoków i wyzwalaczy (62) oraz akcji na referencjach (41), 0 błędów. Środowiska testowe działają z `APP_FORCE_HTTPS=false` i wysokim limitem prób, bo wcześniejsze testy logują się wiele razy przez HTTP. Test Security Bingo uruchamia kontenery z ustawieniami domyślnymi.

## Brak replikacji kodu

Logika, która występuje w kilku miejscach, ma jedną implementację, z której korzystają pozostałe:

- zapytania SQL są w repozytoriach, a każde zapytanie występuje raz;
- walidacja i odczyt danych formularza są w `AppController`, modelach i jednym serwisie;
- powtarzające się fragmenty HTML są w szablonach `partials/` i klasach `App\View`.

Skrypt [bin/check-duplicates.php](bin/check-duplicates.php) wyszukuje powtórzone bloki kodu w PHP, widokach, JavaScripcie i CSS. Dla obecnego kodu nie zgłasza żadnego.

### Zapytania

| Powtarzająca się logika | Jedna implementacja | Kto korzysta |
|---|---|---|
| Transakcja: `beginTransaction()`, `commit()`, `rollBack()` przy wyjątku | [Repository::transaction()](src/Repository/Repository.php#L28) w klasie bazowej repozytoriów (razem z konstruktorem z PDO) | 8 operacji w `SpotRepository`, `ReportRepository` i `UserRepository` |
| Lista zapisana w bazie jako JSON (kategorie, klucze zdjęć) | [Repository::decodeStringList()](src/Repository/Repository.php#L50) | `SpotRepository`, `ReportRepository` |
| Liczba własnych zdjęć użytkownika przy spocie | [SpotRepository::countOwnImages()](src/Repository/SpotRepository.php#L372) i limit [SpotImage::MAX_OWN_IMAGES_PER_SPOT](src/Model/SpotImage.php#L19) | strona spotu, sprawdzenie limitu w transakcji dodawania zdjęć, widok i JavaScript (przez atrybut `data-own-image-limit`) |
| Usunięcie zdjęcia głównego | [removeCoverImage()](src/Repository/SpotRepository.php#L556) | usunięcie przez autora, przez moderację i przy rozpatrzeniu zgłoszenia zdjęć |
| Usunięcie zdjęcia z galerii przez moderację | [deletePublishedPhoto()](src/Repository/SpotRepository.php#L491) | edycja spotu, galeria na stronie spotu, rozpatrzenie zgłoszenia zdjęć. Wcześniej rozpatrzenie miało osobną kopię tej metody (`deleteReportedPhoto()`). |
| Klucz zdjęcia (`cover` albo numer) | [SpotImage::isValidPhotoKey()](src/Model/SpotImage.php#L22), [imageIdFromKey()](src/Model/SpotImage.php#L28) | `SpotController`, `SpotRepository`, `ReportRepository` |
| Blokada zatwierdzonego spotu (`SELECT … FOR UPDATE`) | [lockApprovedSpot()](src/Repository/SpotRepository.php#L541) | głosowanie, dodawanie zdjęć |
| Zdjęcia oczekujące na moderację | jedno zapytanie [findPendingImageContributionGroups()](src/Repository/SpotRepository.php#L214); liczba na zakładce liczona z jego wyniku w [ModerationQueue](src/Service/ModerationQueue.php#L47) | panel administratora i moderatora. Wcześniej te same wiersze pobierało drugie zapytanie, tylko po to, żeby je policzyć. |
| Zdjęcie z galerii z tytułem spotu i autorem | szablon zapytania `IMAGE_CONTRIBUTION_SELECT` w [SpotRepository](src/Repository/SpotRepository.php#L26) | 3 zapytania, w tym `UPDATE … RETURNING` przy decyzji moderatora |
| Powiadomienie moderacji z pominięciem osoby, której zdarzenie dotyczy | [NotificationRepository::notifyStaffExcept()](src/Repository/NotificationRepository.php#L98) | nowy spot, nowe zdjęcie, nowe zgłoszenie |
| Powiadomienia użytkownika i mapowanie wiersza | [NotificationRepository::findByUserId()](src/Repository/NotificationRepository.php#L133) | menu powiadomień (nieprzeczytane), strona powiadomień (wszystkie) |
| Mapowanie wiersza na `User` i na `Spot` | [UserRepository::mapRowToUser()](src/Repository/UserRepository.php#L169), [SpotRepository::findSpots()](src/Repository/SpotRepository.php#L530) | `findById()` i `findAll()`; 8 metod zwracających spoty |
| Liczba nieudanych prób logowania | [LoginAttemptRepository::countRecent()](src/Repository/LoginAttemptRepository.php#L71) | limit dla pary konto i IP oraz dla samego IP |

### Walidacja

| Powtarzająca się logika | Jedna implementacja | Kto korzysta |
|---|---|---|
| Odczyt pól formularza (tekst przycięty, lista, liczba, identyfikator) | [AppController::postString()](src/Controller/AppController.php#L188), `postStringList()`, `postFloat()`, `positiveInt()`, `requirePostId()` | wszystkie kontrolery z formularzami |
| Powód lub wiadomość od moderacji: od 1 do 1000 znaków | [AppController::REASON_MAX_LENGTH](src/Controller/AppController.php#L35), [isValidReason()](src/Controller/AppController.php#L231), [requireReason()](src/Controller/AppController.php#L240) | 7 akcji w `SpotController` i `ModerationController`; widoki dostają limit jako `$reasonMaxLength`, a JavaScript czyta go z `maxlength` |
| Token CSRF i komunikat o jego błędzie | [requireCsrfToken()](src/Controller/AppController.php#L156), [hasValidCsrfToken()](src/Controller/AppController.php#L167), stała `CSRF_ERROR` | wszystkie formularze. Wcześniej komunikat miał 5 brzmień w 7 miejscach. |
| Kategorie: co najmniej jedna i tylko z listy | [SpotCategory::isValidSelection()](src/Model/SpotCategory.php#L43) i komunikat `SELECTION_ERROR` | formularz spotu, rozpatrzenie zgłoszenia kategorii |
| Zakres współrzędnych | [SpotController::areValidCoordinates()](src/Controller/SpotController.php#L349) | formularz spotu, zgłoszenie nowej lokalizacji |
| Spot widoczny dla użytkownika albo 404 | [findViewableSpot()](src/Controller/SpotController.php#L320), [findApprovedSpot()](src/Controller/SpotController.php#L331) | strona spotu, upvote, zakładka, zgłoszenie, dodawanie zdjęć |
| Typy zgłoszeń i klucze ich etykiet | [Report::TYPES](src/Model/Report.php#L12), `RESOLVABLE_TYPES` | walidacja zgłoszenia, rozpatrzenie, lista w oknie zgłoszenia, karta zgłoszenia w panelu |
| Bezpieczny adres powrotu (bez otwartego przekierowania) | [LocalPath::isSafe()](src/Service/LocalPath.php#L18) | powrót po zalogowaniu ([LoginRedirect](src/Service/LoginRedirect.php#L22)) i po oznaczeniu powiadomień ([NotificationController](src/Controller/NotificationController.php#L82)). Druga, słabsza kopia nie sprawdzała ukośnika wstecznego. |
| Adresy zakładek paneli moderacji | [ModerationPanel](src/Service/ModerationPanel.php) | zakładki paneli, przekierowanie po decyzji moderacji, lista dozwolonych adresów powrotu |
| Reguły walidacji w przeglądarce | [maxLengthRule()](public/js/modules/form-validation.js#L53), [spot-form.js](public/js/modules/spot-form.js) (`initSpotForm()`, reguły lokalizacji i powodu) | dodawanie i edycja spotu, szczegóły spotu, panel moderacji, profil, rejestracja |

### HTML, JavaScript i CSS

| Powtarzający się fragment | Jedna implementacja | Kto korzysta |
|---|---|---|
| Szkielet dokumentu (`<html>`, `<head>`, nagłówek, dolna nawigacja, stopka, skrypty) | [document-start](public/views/partials/document-start.html.php), [document-end](public/views/partials/document-end.html.php), dla logowania i rejestracji [auth-page-start](public/views/partials/auth-page-start.html.php) i [auth-page-end](public/views/partials/auth-page-end.html.php) | 12 widoków |
| Pola formularza spotu i wybór lokalizacji | [spot-form-fields](public/views/partials/spot-form-fields.html.php), [location-picker](public/views/partials/location-picker.html.php) | dodawanie i edycja spotu, okno zgłoszenia lokalizacji |
| Lista błędów nad formularzem | [form-error-summary](public/views/partials/form-error-summary.html.php) | logowanie, rejestracja, dodawanie i edycja spotu |
| Przycisk upvote i zakładki | [spot-toggle-form](public/views/partials/spot-toggle-form.html.php) i [toggle-button.js](public/js/modules/toggle-button.js) (etykiety z atrybutów `data-*`, więc nie ma ich kopii w JS) | kafelek spotu, strona spotu |
| Zakładki i kolejka paneli moderacji | [panel-tabs](public/views/partials/panel-tabs.html.php), [moderation-queue](public/views/partials/moderation-queue.html.php), [spot-mini-map](public/views/partials/spot-mini-map.html.php), [report-card](public/views/partials/report-card.html.php); akcje zakładek w [ModerationPanelController](src/Controller/ModerationPanelController.php) | panel administratora i moderatora |
| Ikony SVG | [Icon::svg()](src/View/Icon.php#L33) (11 kształtów) | wszystkie widoki. Wcześniej ikony były wklejane w HTML, a kosz i kciuk miały po dwie różne wersje. |
| JSON w HTML i w API | [Json::encode()](src/View/Json.php#L19) | dane dla skryptów, atrybuty `data-images`, odpowiedzi JSON kontrolerów |
| Współrzędne jako tekst, domyślne obrazki | [Format::coordinates()](src/View/Format.php#L14), [Spot::getPreviewImageUrl()](src/Model/Spot.php#L99), [User::getAvatarUrl()](src/Model/User.php#L66) | kafelek, strona spotu, panele, profil, nagłówek |
| Wspólne style | wspólne selektory w CSS: okrągłe przyciski nagłówka, liczniki na przyciskach, rozwijane panele, pigułki w filtrach i paginacji, wyciszone etykiety, karty wewnątrz sekcji | nagłówek, Explore, strona spotu, panele moderacji, profil |

### Sprawdzenie skryptem

```bash
docker compose exec php php bin/check-duplicates.php
```

```text
Brak powtórzonych bloków (próg: 5 znaczących linii i 50 tokenów, sprawdzone pliki: 130).
```

**Jak działa skrypt.**
- Porównuje znaczące linie po przycięciu i ujednoliceniu odstępów.
- Pomija linie bez treści: puste, same nawiasy, komentarze, importy, parametry w sygnaturach konstruktorów (wstrzykiwanie zależności), domknięcia znaczników oraz pojedyncze atrybuty HTML bez PHP w znacznikach zapisanych w kilku liniach.
- Zgłasza każdy blok co najmniej 5 kolejnych linii, który występuje w więcej niż jednym miejscu.
- Blok musi mieć co najmniej 50 tokenów, więc kilka typowych deklaracji CSS nie liczy się jako kopia. To ten sam próg co domyślnie w narzędziu jscpd.
- Kod wyjścia to 1, gdy znajdzie powtórzenia.

**Wyniki.**

| Kod | Powtórzone bloki |
|---|---|
| Przed zmianami (gałąź `main`) | 18: 7 w szkielecie widoków, 7 w CSS, 4 w PHP (kopia mapowania powiadomień, kopia końcówki transakcji z kategoriami, kopia mapowania użytkownika i kopia szukania spotu w `SpotController`) |
| Po zmianach | 0 |

Ostrzejszy próg (`--min-lines=4 --min-tokens=40`) znajduje tylko 9 zestawów po 4 deklaracje CSS, np. `display: flex; align-items: center; gap: …` w różnych komponentach. W PHP, widokach i JavaScripcie nie znajduje nic. Skrypt wykrywa kopie tekstu. Kopie tej samej reguły zapisanej inaczej (np. współrzędne sprawdzane przez `abs()` w jednym miejscu i przez porównania w drugim) znalazł przegląd kodu i są ujęte w tabelach wyżej.

### Świadomie powtórzone

- **`htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` przy każdej zmiennej w widoku.** Wymaga tego zasada projektu w AGENTS.md: kodowanie wyjścia ma być widoczne w miejscu wyświetlenia, a nie ukryte w funkcji pomocniczej.
- **Ukryte pole tokenu CSRF w każdym formularzu.** To jedna linia; szablon na jedną linię byłby dłuższy niż sama linia.
- **Walidacja w przeglądarce powtarza reguły serwera.** To celowe (formularz działa też bez JavaScriptu, a serwer zawsze sprawdza dane). Limity długości są zapisane tylko w PHP: JavaScript czyta je z atrybutów `maxlength`. Komunikaty mają to samo brzmienie po obu stronach.
- **Migracje SQL.** To historia zmian schematu. `database-export.sql` jest z nich składany, a jego zgodność sprawdza [bin/check-database-export.sh](bin/check-database-export.sh).
- **Metody zakładek i głosów** (`toggleBookmark()` i `toggleUpvote()`, `findBookmarkedIdsByUserId()` i `findUpvotedIdsByUserId()`). Mają podobny kształt, ale działają na różnych tabelach i różnią się regułami: głos wymaga zatwierdzonego spotu i transakcji.

### Zmiany widoczne w aplikacji

- Strona edycji spotu ma te same pola co dodawanie spotu: wygląd pól, podpowiedzi, mapę tej samej wysokości i opis obsługi mapy z klawiatury.
- Wszystkie formularze pokazują ten sam komunikat o nieprawidłowym tokenie bezpieczeństwa.
- Kosz i kciuk mają po jednej wersji ikony. Podpowiedź przycisku głosu to „Upvote spot”, tak jak po kliknięciu (wcześniej przed kliknięciem było „Upvote”).

### Weryfikacja braku replikacji

- **Skrypt [bin/check-duplicates.php](bin/check-duplicates.php):** 18 powtórzonych bloków przed zmianami, 0 po zmianach.
- **Porównanie HTML.** Zapisałem 117 odpowiedzi aplikacji przed zmianami i po nich, na świeżych danych demo: gość, użytkownik, drugi użytkownik, moderator i administrator, strony, błędy 400–409, formularze z błędami i odpowiedzi JSON. Kody odpowiedzi się nie zmieniły. Wszystkie różnice są zamierzone: formularz edycji spotu, komunikat CSRF, atrybuty ikon, etykiety przycisków w `data-*` i kolejność bloków z danymi dla skryptów.
- **Test repozytoriów.** 66 sprawdzeń przerobionych metod na danych demo daje ten sam wynik na kodzie z gałęzi `main` i po zmianach: odczyty, limit zdjęć, usuwanie zdjęć, powiadomienia, role, zgłoszenia i limit prób logowania.
- **Porównanie stylów.** Każdą stronę wyrenderowałem dwa razy, z arkuszami z gałęzi `main` i z nowymi, i porównałem style obliczone przez przeglądarkę dla każdego elementu. Objęło to 20 stron w 44 wariantach: szerokość 1280 i 390 px, część stron także w ciemnym motywie. Style są identyczne poza jedną zamierzoną różnicą: grubością linii ikony w pływającym przycisku „Dodaj spot”. Nowa reguła CSS ustawia tam 2,2 px, tak jak wcześniej atrybut SVG.
- **Każdy commit osobno.** Każdy z 4 commitów z kodem nałożyłem po kolei na kod z gałęzi `main`. Po każdym aplikacja zwracała te same 117 odpowiedzi z tymi samymi kodami i bez błędów PHP, więc stan pośredni też działa.
- **Walidator W3C** (Nu HTML Checker 24.10.17): 31 stron, w tym wszystkie widoki z nowymi szablonami, z perspektywy każdej roli i z formularzami z błędami. Wynik: 0 błędów, 0 ostrzeżeń.
- **Lighthouse (dostępność):** 13 stron, w tym edycja spotu w nowym układzie, w jasnym i ciemnym motywie, na telefonie i komputerze. Wszystkie 52 pomiary mają wynik 100.
- **Regresja.** Na świeżych środowiskach przechodzą wszystkie 22 zestawy testów projektu: 1266 sprawdzeń routingu, uprawnień, ról, sesji, formularzy, JavaScriptu, Fetch API, bazy danych, akcji na referencjach i Security Bingo.

## Czystość i przejrzystość kodu

Kod spełnia zasady, które sprawdzają dwa narzędzia uruchamiane jednym poleceniem:

| Zasada | Jak jest spełniona | Sprawdza |
|---|---|---|
| Formatowanie PHP | standard PSR-12, uporządkowane importy bez nieużywanych, pojedyncze cudzysłowy, przecinek po ostatnim elemencie listy wielolinijkowej ([.php-cs-fixer.dist.php](.php-cs-fixer.dist.php)) | PHP-CS-Fixer |
| Długość linii | PHP, JavaScript i CSS do 120 znaków, szablony widoków do 200 | [bin/check-code-style.php](bin/check-code-style.php) |
| Krótkie metody | ciało metody PHP do 30 linii, funkcji JavaScript do 40 | [bin/check-code-style.php](bin/check-code-style.php) |
| Białe znaki | spacje zamiast tabulatorów, bez spacji na końcu linii, końce linii LF ([.gitattributes](.gitattributes), [.editorconfig](.editorconfig)) | [bin/check-code-style.php](bin/check-code-style.php) |

```bash
docker run --rm -v "${PWD}:/code" -w /code ghcr.io/php-cs-fixer/php-cs-fixer:3.95-php8.3 check
docker compose exec php php bin/check-code-style.php
```

PHP-CS-Fixer działa z oficjalnego obrazu Dockera, więc projekt nie ma nowych zależności. Szablony widoków mają wyższy limit linii, bo znacznik z kilkoma atrybutami i wstawką PHP czyta się lepiej w jednej linii niż rozbity w połowie. Dłuższy znacznik ma każdy atrybut w osobnej linii. JavaScript ma wyższy limit funkcji, bo funkcja inicjująca stronę zawiera krótkie procedury obsługi zdarzeń, które liczą się razem z nią.

### Przewidywalna struktura katalogów

Katalogi w `src/` odpowiadają przestrzeniom nazw (PSR-4): `src/Controller/` to `App\Controller`, `src/Service/` to `App\Service`, `src/Repository/` to `App\Repository`, `src/Model/` to `App\Model`. Plik klasy nazywa się tak jak klasa. Wcześniej część katalogów miała nazwy z małej litery w liczbie mnogiej (`src/controllers/`, `src/services/`, `src/repositories/`, `src/models/`), a [composer.json](composer.json) mapował każdy osobno. Teraz jedno mapowanie `App\ → src/` obejmuje cały kod. Strukturę opisuje sekcja [Struktura katalogów](#struktura-katalogów).

### Nazwy opisują odpowiedzialność

| Było | Jest | Dlaczego |
|---|---|---|
| `DefaultController` (strona główna i strony błędów) | [HomeController](src/Controller/HomeController.php) i [ErrorController](src/Controller/ErrorController.php) z metodą `show()` | jedna klasa robiła dwie niezwiązane rzeczy, a „Default” nie mówi, co |
| `AdminController`, `ModeratorController` | [AdminPanelController](src/Controller/AdminPanelController.php), [ModeratorPanelController](src/Controller/ModeratorPanelController.php) i wspólna klasa bazowa [ModerationPanelController](src/Controller/ModerationPanelController.php) | klasy obsługują panele, a akcje zakładek `spotsTab()`, `photosTab()`, `reportsTab()` nazywają się tak jak zakładki |
| `ImageUploadService` | [LocalImageStorage](src/Service/LocalImageStorage.php) | klasa implementuje `ImageStorageInterface` i przechowuje zdjęcia na lokalnym dysku |
| `updateCategory()` | `updateCategories()` | metoda zapisuje listę kategorii |
| `deletePhotoForModeration()` | `deletePublishedPhoto()` | nazwa mówi, co metoda usuwa, a nie kto ją wywołuje (używa jej też edycja spotu) |
| `.spot-report-dialog`, `.spot-report-form`, `.spot-report-close` | `.spot-dialog`, `.spot-dialog-form`, `.spot-dialog-close` | z klas korzysta też okno usuwania spotu |
| `.admin-tabs`, `.admin-tab` | `.panel-tabs`, `.panel-tab` | zakładki ma też panel moderatora |
| `.report-submitted` | `.form-success` | ten sam komunikat sukcesu co w innych formularzach (miał identyczne style) |
| `initSpotFilters()`, `initAvatarEditor()`, `initNotificationMenu()` (funkcje po 150–265 linii z zagnieżdżonymi funkcjami) | klasy [SpotFilters](public/js/explore-filters.js#L42), [AvatarEditor](public/js/profile.js#L52), [NotificationMenu](public/js/site-header.js#L57) | stan (np. wybrany punkt na mapie) jest w prywatnych polach, a każda czynność to osobna metoda |

### Krótkie metody

Długie metody zostały podzielone na metody, które robią jedną rzecz, a nazwa mówi jaką:

- **Logowanie i rejestracja.** `login()` i `register()` w `SecurityController` miały 61 i 76 linii. Teraz sprawdzenie formularza robią [attemptLogin()](src/Controller/SecurityController.php#L139) z [loginBlocked()](src/Controller/SecurityController.php#L175) oraz [attemptRegistration()](src/Controller/SecurityController.php#L189), [registrationErrors()](src/Controller/SecurityController.php#L214) i [createAccount()](src/Controller/SecurityController.php#L247).
- **Dodawanie i edycja spotu.** [readSubmittedSpotForm()](src/Controller/SpotController.php#L371), [createSpot()](src/Controller/SpotController.php#L400), [editPageData()](src/Controller/SpotController.php#L435) i [saveSpotEdit()](src/Controller/SpotController.php#L469).
- **Pozostałe.**
  - [Routing::methodNotAllowed()](src/Routing.php#L93);
  - [LocalImageStorage::validatedImageExtension()](src/Service/LocalImageStorage.php#L181) i [moveUploadedFile()](src/Service/LocalImageStorage.php#L194);
  - [SpotRepository::groupContributionsBySpot()](src/Repository/SpotRepository.php#L603);
  - [UserSession::expirationMessage()](src/Service/UserSession.php#L202);
  - [AdminPanelController::requireRoleChange()](src/Controller/AdminPanelController.php#L67);
  - rozpatrzenie zgłoszenia w [ModerationController::resolveReport()](src/Controller/ModerationController.php#L85) wybiera zmianę przez `match`.
- **JavaScript.** Oprócz trzech klas: paginacja, walidacja formularzy i strona spotu mają małe funkcje modułu zamiast funkcji zagnieżdżonych w jednej dużej.
- **Widoki.** Karta zgłoszenia w panelu moderacji jest szablonem [report-card](public/views/partials/report-card.html.php), a nie domknięciem PHP w środku widoku. Suma upvote'ów na profilu jest liczona w [ProfileController](src/Controller/ProfileController.php#L120), a nie w szablonie.

| Miara | Przed (gałąź `main`) | Po zmianach |
|---|---|---|
| Najdłuższa metoda PHP (linie ciała) | 76 | 30 |
| Metody PHP dłuższe niż 30 linii | 9 | 0 |
| Najdłuższa funkcja JavaScript (linie ciała) | 265 | 40 |
| Funkcje JavaScript dłuższe niż 40 linii | 7 | 0 |
| Linie PHP dłuższe niż 120 znaków | 141 | 0 |
| Linie widoków dłuższe niż 200 znaków | 82 | 0 |
| Linie JavaScript i CSS dłuższe niż 120 znaków | 43 i 9 | 0 |
| Pliki PHP niezgodne z PSR-12 (PHP-CS-Fixer) | 12 z 61 | 0 z 66 |

Wartości „przed” policzył ten sam skrypt `bin/check-code-style.php` uruchomiony na kodzie z gałęzi `main`.

### Martwy kod i debugowanie

Usunięty kod, którego nic nie wywoływało:

- `ReportRepository::countOpen()` (i deklaracja w interfejsie);
- pola `ownerName` i `imagePath` w modelu `Report` razem z kolumnami zapytania, które je wypełniały;
- `updatedAt` w modelu `Spot`;
- `Spot::getAuthorAvatarPath()` i `User::getAvatarPath()` (widoki używają `getAuthorAvatarUrl()` i `getAvatarUrl()`);
- jawne przekazywanie `csrfToken` do widoków, które `render()` dodaje samo.

Osiem stałych i funkcji JavaScript było eksportowanych, choć używa ich tylko własny moduł (np. `NETWORK_ERROR` w `http.js`, `spotTitleRule()` w `spot-form.js`). Nie są już eksportowane, więc publiczne API modułów to tylko to, czego używają inne pliki.

W kodzie nie ma `var_dump`, `print_r`, `console.log`, `debugger`, zakomentowanego kodu ani komentarzy TODO.

### Komentarze wyjaśniają decyzje

Komentarz stoi tam, gdzie z kodu nie wynika, dlaczego jest napisany tak, a nie inaczej. Przykłady:

- dlaczego głos jest zapisywany w transakcji z blokadą wiersza ([SpotRepository](src/Repository/SpotRepository.php#L129));
- dlaczego akcje zmieniające dane mają tylko trasy POST ([Routing](src/Routing.php#L45));
- dlaczego kształt pól formularza spotu jest opisany raz jako typ `SpotForm` ([SpotController](src/Controller/SpotController.php#L27)).

Poprawione komentarze:

- dwa docblocki po angielsku przetłumaczone i przepisane tak, żeby mówiły o decyzji;
- komentarze powtarzające kod usunięte (np. „Zalogowany użytkownik albo null dla gościa.” nad `currentUser(): ?User`) albo zastąpione uzasadnieniem;
- wszystkie wpisy w logu mają prefiks `[SpotScout]`, także [błąd wysyłki e-maila po rejestracji](src/Controller/SecurityController.php#L276).

### Weryfikacja czystości kodu

- **PHP-CS-Fixer 3.95:** 0 z 66 plików do poprawy.
- **[bin/check-code-style.php](bin/check-code-style.php):** 0 naruszeń w 131 plikach (przed zmianami 291).
- **[bin/check-duplicates.php](bin/check-duplicates.php):** 0 powtórzonych bloków. Wydzielenie wspólnej klasy paneli usunęło powtórzenie, które pojawiło się po ujednoliceniu nazw akcji.
- **`php -l`:** wszystkie pliki PHP, także szablony, bez błędów składni.
- **Porównanie HTML.** Zapisałem 117 odpowiedzi aplikacji z gałęzi `main` i po zmianach, na świeżych danych demo, w tych samych scenariuszach co w [Weryfikacji braku replikacji](#weryfikacja-braku-replikacji). Kody odpowiedzi się nie zmieniły. Po pominięciu podziału tagów na linie 96 odpowiedzi jest identycznych. W pozostałych 21 jedyną różnicą są nowe nazwy klas: `panel-tabs`, `spot-dialog` i `form-success`.
- **Zrzuty ekranu.** 90 zrzutów stron i stanów interfejsu (filtr, galeria, zgłoszenie, formularze z błędami, powiadomienia) w szerokości 1280 i 390 px, w jasnym i ciemnym motywie, przed zmianami w widokach i po nich. Układ się nie zmienił. Trzy zrzuty kolejki zgłoszeń różnią się tylko tym, czy leniwie ładowane zdjęcie zdążyło się wczytać.
- **Każdy commit osobno.** Każdy z 4 commitów z kodem nałożyłem po kolei na kod z gałęzi `main`, łącznie z przeniesieniem klas do katalogów PSR-4 i nową mapą klas Composera. Po każdym aplikacja zwracała te same 117 odpowiedzi z tymi samymi kodami i bez błędów PHP.
- **Test repozytoriów.** 66 sprawdzeń metod repozytoriów na danych demo daje ten sam wynik na kodzie z gałęzi `main` i po zmianach, także dla metod o nowych nazwach.
- **Walidator W3C** (Nu HTML Checker 24.10.17): 104 strony HTML z porównania odpowiedzi, przed zmianami i po nich. Wynik: 0 błędów, 0 ostrzeżeń.
- **Lighthouse (dostępność):** 13 stron w jasnym i ciemnym motywie, na telefonie i komputerze. Wszystkie 52 pomiary mają wynik 100.
- **Regresja.** Na świeżych środowiskach przechodzą wszystkie 22 zestawy testów projektu: 1266 sprawdzeń routingu, uprawnień, ról, sesji, formularzy, JavaScriptu, Fetch API, bazy danych, akcji na referencjach i Security Bingo.

## Tłumaczenia

Interfejs działa po polsku (język domyślny) i po angielsku. Przełącznik „PL | EN” w nagłówku zmienia język wszystkich tekstów: stron, walidacji w przeglądarce i na serwerze, komunikatów błędów (także w odpowiedziach JSON), powiadomień i e-maili. Kontrolery, widoki i skrypty nie zawierają tekstów interfejsu. Wszystkie teksty pochodzą z katalogów w [translations/](translations).

| Widok | Polski | Angielski |
|---|---|---|
| Explore po zalogowaniu | <img src="docs/translations/explore-pl.jpg" alt="Strona Explore po polsku: nagłówek Odkrywaj lokalizacje, przełącznik języka z zaznaczonym PL" width="380"> | <img src="docs/translations/explore-en.jpg" alt="Ta sama strona Explore po angielsku: nagłówek Explore locations, zaznaczony EN" width="380"> |
| Rejestracja z błędami walidacji | <img src="docs/translations/register-errors-pl.jpg" alt="Formularz rejestracji na telefonie z komunikatami błędów po polsku" width="380"> | <img src="docs/translations/register-errors-en.jpg" alt="Ten sam formularz z komunikatami błędów po angielsku" width="380"> |

### Katalog tłumaczeń

- **Dwa pliki, te same klucze.** [translations/pl.php](translations/pl.php) i [translations/en.php](translations/en.php) to tablice PHP „klucz → tekst”. Mają po 501 kluczy w 20 sekcjach, w tej samej kolejności.
- **Klucz opisuje miejsce i znaczenie tekstu.** Przykłady: `spot.form.title_label`, `validation.title_length`, `notification.spot_approved`. Pierwszy człon to obszar aplikacji (`auth`, `spot`, `profile`, `error`, `validation`, `js` i inne).
- **Parametry.** Tekst może mieć parametry w nawiasach klamrowych, np. `{max}` albo `{title}`. Wartości podstawia mechanizm tłumaczeń, więc zdanie nie jest sklejane z kawałków w kodzie.
- **Liczba mnoga.** Tekst zależny od liczby ma formy oddzielone znakiem `|`: po polsku trzy (1 głos, 2 głosy, 5 głosów), po angielsku dwie.

```php
// translations/pl.php
'validation.title_length' => 'Podaj nazwę spotu (od 1 do {max} znaków).',
'featured.upvotes' => '{count} głos|{count} głosy|{count} głosów',

// translations/en.php
'validation.title_length' => 'Enter the spot name (1 to {max} characters).',
'featured.upvotes' => '{count} upvote|{count} upvotes',
```

### Skąd każda warstwa bierze tekst

| Warstwa | Jak pobiera tekst | Przykład |
|---|---|---|
| Front Controller | Tworzy jednego tłumacza dla żądania: [Translator::forLocale()](src/I18n/Translator.php#L30) z językiem z [Locale::fromCookie()](src/I18n/Locale.php#L30) | [public/index.php](public/index.php#L54) |
| Widoki | [Lang::text()](src/View/Lang.php#L35) zwraca tekst zabezpieczony przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Są też `Lang::plural()`, `Lang::category()`, `Lang::dateTime()` i `Lang::message()` | `<?= Lang::text('auth.login_heading') ?>` |
| Kontrolery | [AppController::text()](src/Controller/AppController.php#L61) zwraca tekst komunikatu. Błąd HTTP przekazuje do [abort()](src/Controller/AppController.php#L86) tylko klucz, a tekst w języku użytkownika składa `ErrorController` | `$this->abort(404, 'error.spot_not_found')` |
| Serwisy i repozytoria | Nie znają języka osoby, która przeczyta komunikat. Przekazują dalej [Message](src/I18n/Message.php) (klucz i parametry) albo [UserFacingException](src/Exception/UserFacingException.php#L14) | `new Message('notification.spot_rejected', ['title' => …, 'reason' => …])` |
| E-maile | [MailService](src/Service/MailService.php) dostaje tłumacza przez konstruktor i przekazuje do szablonu gotowe teksty | wiadomość powitalna w języku osoby, która się rejestruje |
| Skrypty | Strona dostaje blok danych `i18n-messages` z kluczami `js.*` i `validation.*` ([document-end.html.php](public/views/partials/document-end.html.php#L24)). Moduł [i18n.js](public/js/modules/i18n.js) udostępnia `t()` i `tPlural()` | `t('validation.title_length', {max})` |

### Przełącznik języka

- **Formularz w nagłówku.** Przełącznik ([header.html.php](public/views/partials/header.html.php#L194)) stoi razem z przełącznikiem motywu przy prawej krawędzi nagłówka i zajmuje niewiele miejsca: na telefonie 320 px logo, dzwonek, motyw i język mieszczą się w jednym wierszu. To zwykły formularz `POST /language` z tokenem CSRF i przyciskami PL i EN, więc działa także bez JavaScriptu. Bieżący język ma `aria-current="true"`.
- **Dostępność.** Przycisk ma atrybut `lang` swojego języka. Jego nazwa dla czytnika ekranu to „PL (polski)” albo „EN (English)”, więc zawiera widoczny tekst (WCAG 2.5.3).
- **Zapamiętanie wyboru.** [LanguageController::change()](src/Controller/LanguageController.php#L28) przyjmuje tylko obsługiwany język, w innym przypadku odpowiada 400. Wybór zapisuje w ciasteczku `spotscout_lang` ([Locale::remember()](src/I18n/Locale.php#L39)):
  - ważnym rok;
  - z flagami `HttpOnly` i `SameSite=Lax`, a przez HTTPS także `Secure`.
- **Powrót na tę samą stronę.** Po zmianie języka serwer wraca na stronę z parametrami, np. `/spot/details/1?x=1`. Przyjmuje tylko ścieżki tej aplikacji ([LocalPath](src/Service/LocalPath.php)). Adresy `//evil.com`, `https://evil.com` i sam `/language` kończą się powrotem na `/`.
- **Bez zgadywania języka.** Aplikacja nie czyta nagłówka `Accept-Language`. Bez ciasteczka zawsze obowiązuje polski, więc ta sama strona wygląda tak samo w każdej przeglądarce, dopóki użytkownik sam nie zmieni języka.
- **Atrybut `lang`.** `<html lang>` zawsze ma język tekstów strony. Zniknęły też polskie wstawki z `lang="pl"` na angielskich stronach logowania.

### Walidacja i komunikaty błędów

- **Te same klucze na serwerze i w przeglądarce.** Na przykład `validation.title_length` sprawdza [SpotController](src/Controller/SpotController.php) i [spot-form.js](public/js/modules/spot-form.js). Komunikat jest identyczny niezależnie od tego, która strona go pokazała.
- **Błędy HTTP.** Strony błędów 400–429 i strona 500 są w wybranym języku. Odpowiedzi JSON (`{"error": "…"}`) dla Fetch API też.
- **Pozostałe komunikaty serwera:**
  - wygasły token CSRF;
  - limit prób logowania (429);
  - wygaśnięcie sesji: `UserSession` zapisuje w sesji klucz i parametry, a tekst powstaje przy wyświetleniu.
- **Błędy zdjęć.** [LocalImageStorage](src/Service/LocalImageStorage.php) zgłasza `UserFacingException` z kluczem komunikatu, a kontroler pokazuje go w formularzu. Inne wyjątki, np. błąd bazy, nie trafiają do widoku.

### Powiadomienia w języku czytającego

Powiadomienie czyta inna osoba niż ta, która je spowodowała, i może używać innego języka. Dlatego baza zapisuje klucz tekstu i parametry, a nie gotowe zdanie ([migracja 26](database/26-notification-message-keys.sql)):

- **Kolumny.** `message_key` to klucz z katalogu, np. `notification.pending_report`. `message_params` to obiekt JSONB z parametrami, np. tytułem spotu i powodem decyzji.
- **Tekst przy wyświetleniu.** Zdanie powstaje dopiero przy wyświetleniu: w nagłówku, na stronie powiadomień i w odpowiedzi `GET /notifications/unread`. Na przykład moderator z interfejsem po angielsku widzi „New report for the spot “Wiadukt kolejowy nad Bobrem” is awaiting moderation. (#4)”, a administrator z polskim widzi to samo powiadomienie po polsku. Data też ma format języka czytającego.
- **Istniejące wiersze.** Migracja zamienia stare zdania z 16 znanych szablonów (polskich i angielskich) na klucz i parametry. Tekst spoza szablonów zostaje bez zmian jako parametr klucza `notification.legacy`.
- **Ograniczenia w bazie i idempotentność.** Ograniczenia `CHECK` pilnują formatu klucza i tego, że parametry są obiektem JSON. Migrację można uruchomić ponownie.
- **Bez duplikatów.** To samo powiadomienie (klucz i parametry) nie trafia do moderatora dwa razy.

### Liczby, daty i nazwy z bazy

- **Liczba mnoga.** [Translator::plural()](src/I18n/Translator.php#L71) i `tPlural()` w JavaScripcie mają te same reguły: 1 głos, 2–4 głosy (także 22–24), 5–21 głosów (także 12–14). Po oddaniu głosu skrypt zmienia też słowo przy liczniku.
- **Daty.** Format daty jest w katalogu: `format.date` i `format.datetime`. Po polsku to „08.12.2026 12:13”, po angielsku „Dec 8, 2026, 12:13 PM”.
- **Kategorie, role i typy zgłoszeń.** Kody w bazie i adresach URL się nie zmieniają (`Nature`, `moderator`, `location`). Nazwy w interfejsie pochodzą z kluczy `category.nature`, `role.moderator` i `report.type.location`.
- **Wyszukiwanie w Explore.** Fraza pasuje do kodu kategorii i do jej nazwy w języku strony: „Góry” po polsku, „Mountains” po angielsku ([explore-filters.js](public/js/explore-filters.js#L173)).

### Czego się nie tłumaczy

- **Treści od użytkowników.** Tytuły i opisy spotów, bio, powody decyzji moderacji i opisy zgłoszeń wyświetlają się tak, jak je wpisano.
- **Nazwy własne.** Nazwa serwisu SpotScout i przypis „© OpenStreetMap” na mapie.
- **Komunikaty dla programisty.** Wpisy w logu (`error_log`), wyjątki programistyczne (np. `InvalidArgumentException` dla nieznanej roli) i komentarze w kodzie.

### Jak dodać tekst albo język

1. **Nowy tekst.** Dodaj klucz do obu katalogów i pobierz tekst:
   - w widoku przez `Lang::text()`;
   - w kontrolerze przez `$this->text()`;
   - w skrypcie przez `t()`. Klucz dla skryptu musi mieć prefiks `js.` albo `validation.`.
2. **Nowy język:**
   - dopisz jego kod do `Locale::SUPPORTED`;
   - dodaj liczbę form liczby mnogiej do `Translator::PLURAL_FORMS` i regułę do `pluralFormIndex()` w PHP i w [i18n.js](public/js/modules/i18n.js);
   - utwórz katalog `translations/<kod>.php` z tymi samymi kluczami. Przycisk w przełączniku pojawi się sam, bo widok tworzy przyciski z `Locale::SUPPORTED`.

### Kontrola tłumaczeń

Skrypt [bin/check-translations.php](bin/check-translations.php) sprawdza:

- **Katalogi:**
  - każdy język ma te same klucze i te same parametry;
  - teksty zależne od liczby mają właściwą liczbę form (polski 3, angielski 2).
- **Użycie kluczy:**
  - każdy klucz z kodu (PHP, JavaScript, SQL) istnieje w katalogu;
  - każdy klucz z katalogu jest używany;
  - skrypty przeglądarki używają tylko kluczy, które dostają.
- **Teksty na sztywno:**
  - w widokach: treść elementów oraz atrybuty `alt`, `title`, `placeholder`, `aria-label` i `data-label`;
  - w kodzie PHP w `src/` i w skryptach w `public/js`;
  - komunikaty dla programisty są pomijane.

Skanowanie kodu JavaScript dzieli z [bin/check-code-style.php](bin/check-code-style.php) lekser z [bin/lib/javascript-source.php](bin/lib/javascript-source.php), więc żaden z tych skryptów nie ma własnej kopii.

```bash
docker compose exec php php bin/check-translations.php
```

### Weryfikacja tłumaczeń

- **Kontrola [bin/check-translations.php](bin/check-translations.php):** 501 kluczy w obu językach, 106 sprawdzonych plików, 0 naruszeń.
- **Test tłumaczeń** (97 sprawdzeń na świeżych danych demo):
  - przełącznik: ciasteczko i jego flagi, powrót na tę samą stronę z parametrami, 403 bez tokenu, 400 dla nieznanego języka, 405 dla GET, odrzucone obce adresy powrotu, brak zgadywania języka z `Accept-Language`;
  - 16 stron gościa, użytkownika, moderatora i administratora w obu językach: `<html lang>` i tekst z właściwego katalogu, bez tekstu z drugiego;
  - walidacja na serwerze (rejestracja, logowanie, token CSRF, formularz spotu), strony błędów 400, 401, 403, 404 i 405 oraz błędy JSON w obu językach;
  - powiadomienie o zgłoszeniu: w bazie klucz i parametry, moderator z angielskim czyta je po angielsku, a administrator z polskim po polsku, z datą w formacie swojego języka;
  - e-maile w Mailpit: powitalny i o próbie rejestracji na zajęty adres, w języku osoby, która się rejestruje;
  - liczba mnoga dla 0, 1, 2, 4, 5, 12, 22, 25, 101 i 112;
  - migracja 26 na kopii starej tabeli: zamiana znanych szablonów, `notification.legacy` dla pozostałych, usunięcie kolumny `message` i ponowne uruchomienie bez błędu;
  - w przeglądarce: walidacja rejestracji i formularza spotu, licznik znaków, opis przełącznika motywu, stan paginacji, wyszukiwanie po nazwie kategorii, przełączanie z JavaScriptem i bez niego oraz forma słowa przy liczniku po oddaniu głosu.
- **Migawki stron.** Zapisałem 117 odpowiedzi aplikacji (te same scenariusze co w [Weryfikacji braku replikacji](#weryfikacja-braku-replikacji)) po polsku i po angielsku:
  - kody odpowiedzi są takie same jak na gałęzi `main`;
  - `<html lang>` zgadza się z językiem;
  - nie ma surowych kluczy ani błędów PHP.
  
  Na stronach angielskich nie ma tekstów z polskiego katalogu. Jedyny polski tekst to treść od użytkownika: powód odrzucenia spotu w danych demo.
- **Walidator W3C** (Nu HTML Checker 24.10.17): 104 strony HTML po polsku i 104 po angielsku. Wynik: 0 błędów, 0 ostrzeżeń.
- **Lighthouse (dostępność):** 13 stron w jasnym i ciemnym motywie, na telefonie i komputerze, w obu językach. Wszystkie 104 pomiary mają wynik 100.
- **Każdy commit osobno.** Każdy z 3 commitów z kodem nałożyłem po kolei na kod z gałęzi `main`. Pierwszy z nich nakładałem razem z migracją 26 i nowymi danymi demo, na świeżej bazie. Po każdym commicie aplikacja zwracała te same 117 odpowiedzi z tymi samymi kodami i bez błędów PHP. Między pierwszym a drugim commitem strony są już przetłumaczone, a skrypty przeglądarki pokazują jeszcze komunikaty po polsku.
- **Regresja.** Na świeżych środowiskach przechodzą wszystkie 23 zestawy testów projektu, razem z nowym testem tłumaczeń: 1366 sprawdzeń routingu, uprawnień, ról, sesji, formularzy, JavaScriptu, Fetch API, bazy danych, akcji na referencjach, Security Bingo i tłumaczeń. Testy, które sprawdzały teksty albo kolumnę `notifications.message`, porównują teraz polskie teksty z katalogu oraz klucz i parametry powiadomienia.
- **Jakość kodu:**
  - PHP-CS-Fixer: 0 z 76 plików do poprawy;
  - [bin/check-code-style.php](bin/check-code-style.php): 0 naruszeń w 142 plikach;
  - [bin/check-duplicates.php](bin/check-duplicates.php): 0 powtórzonych bloków w 139 plikach.

## Testy jednostkowe

Repozytorium zawiera 276 testów jednostkowych istotnej logiki backendu w 27 klasach. Testy korzystają z PHPUnit 12, a każdy obszar ma przypadki poprawne i błędne. Testy nie łączą się z bazą ani siecią i przechodzą w dowolnej kolejności.

### Uruchomienie

```bash
docker compose exec php composer install                         # raz, po pobraniu zmian (nowe środowisko ma pakiety z obrazu)
docker compose exec php composer test                            # wszystkie testy
docker compose exec php composer test -- --testdox               # lista testów z opisami
docker compose exec php composer test -- --filter SpotServiceTest  # jedna klasa
docker compose exec php composer test -- --order-by=random       # losowa kolejność
```

Oczekiwany wynik:

```text
OK (276 tests, 657 assertions)
```

PHPUnit jest zależnością deweloperską w [composer.json](composer.json). Dokładne wersje pakietów zapisuje [composer.lock](composer.lock), więc każdy uruchamia testy z tymi samymi wersjami. Konfiguracja jest w [phpunit.xml.dist](phpunit.xml.dist), a [Dockerfile](docker/php/Dockerfile) instaluje pakiety przy budowaniu obrazu.

### Co jest testowane

| Obszar | Klasa testów (przypadki) | Przypadki poprawne | Przypadki błędne |
|---|---|---|---|
| Reguły spotów | [SpotServiceTest](tests/Unit/Service/SpotServiceTest.php) (19) | spot administratora publikowany od razu; zdjęcia użytkownika czekają na moderację i powiadamiają moderatorów; autor dostaje powiadomienie z powodem | spot bez zdjęć odrzucony przed zapisem; po przekroczeniu limitu zdjęć pliki są usuwane, a błąd idzie dalej; spot albo zdjęcie usunięte w międzyczasie: `false` bez kasowania plików |
| Logowanie | [LoginThrottleTest](tests/Unit/Service/LoginThrottleTest.php) (7), [AuthenticatorTest](tests/Unit/Service/AuthenticatorTest.php) (5), [UserCredentialsTest](tests/Unit/Model/UserCredentialsTest.php) (3) | logowanie poniżej limitów; dobre hasło; stary hash przeliczony po zalogowaniu | blokada po limicie konta i IP z czasem odblokowania; złe hasło; nieznane konto |
| Routing i żądania | [RoutingTest](tests/Unit/RoutingTest.php) (15), [RequestGuardTest](tests/Unit/RequestGuardTest.php) (5) | parametr `{id}` jako `int`, HEAD obsługiwane jak GET, parametr tekstowy, poprawny UTF-8 | 404; 405 z nagłówkiem `Allow`; 400 dla `0`, `007` i liczby poza zakresem; bajty spoza UTF-8 w wartości i w nazwie pola |
| Adresy powrotu | [LocalPathTest](tests/Unit/Service/LocalPathTest.php) (15), [LoginRedirectTest](tests/Unit/Service/LoginRedirectTest.php) (9) | ścieżki tej aplikacji z parametrami | `//evil.com`, `https://…`, odwrotny ukośnik, nowa linia, za długi adres, powrót na stronę logowania |
| Zdjęcia | [ImageFileValidatorTest](tests/Unit/Service/ImageFileValidatorTest.php) (20), [LocalImageStorageTest](tests/Unit/Service/LocalImageStorageTest.php) (19), [AvatarServiceTest](tests/Unit/Service/AvatarServiceTest.php) (3) | JPEG i PNG, dokładnie 5 MB, dokładnie limit pikseli; losowa, niepowtarzalna nazwa także dla `../../evil.jpg`; usunięcie pliku; stary awatar usunięty po zapisie nowej ścieżki; lista plików zapisanych przez aplikację | pusty plik, 5 MB i 1 bajt, skrypt PHP jako `.jpg`, JPEG jako `.php`, PNG jako `.jpg`, GIF, SVG, 30000 × 30000 px; brak plików, 6 zdjęć, plik spoza formularza, nieudane przeniesienie; jeden zły plik usuwa zapisane wcześniej; błąd pliku albo bazy zostawia stary awatar; ścieżki poza katalogiem uploadów są pomijane |
| Zadanie cykliczne | [CleanupServiceTest](tests/Unit/Service/CleanupServiceTest.php) (7) | usuwa pliki bez odwołań starsze niż doba i zapisuje wynik; kolejność: blokada, zamknięcie przerwanych uruchomień, start, wynik, zwolnienie blokady; podgląd `--dry-run` niczego nie zmienia | trwające uruchomienie: `skipped` bez usuwania; plik, którego nie da się usunąć: `failed`, a pozostałe pliki są usuwane; błąd bazy zapisany jako `failed`; blokada zwolniona, nawet gdy nie da się zapisać wyniku |
| Wysyłka e-maili | [MailServiceTest](tests/Unit/Service/MailServiceTest.php) (9), [SmtpMailTransportTest](tests/Unit/Service/SmtpMailTransportTest.php) (12), [SmtpSettingsTest](tests/Unit/DTO/SmtpSettingsTest.php) (12) | odbiorca, język i link w wiadomości; HTML i zwykły tekst; STARTTLS przed logowaniem; TLS od początku połączenia | niedostępny serwer, złe hasło, odrzucony nadawca i odbiorca (błąd bez hasła w treści); adres z nową linią odrzucony przed połączeniem; HTML w nazwie użytkownika; błędne zmienne `MAIL_*` i `APP_URL` |
| Konfiguracja i sekrety | [EnvironmentTest](tests/Unit/EnvironmentTest.php) (22) | zmienna, liczba i numer portu; hasło ze zmiennej i z pliku `_FILE`, z końcem linii i ze spacjami | brak zmiennej albo hasła (błąd z nazwą zmiennej), port `65536`, limit `0`; zmienna i plik naraz (błąd bez hasła w treści), brak pliku, pusty plik |
| Modele | [UserTest](tests/Unit/Model/UserTest.php) (9), [SpotCategoryTest](tests/Unit/Model/SpotCategoryTest.php) (13), [SpotImageTest](tests/Unit/Model/SpotImageTest.php) (14), [ReportTest](tests/Unit/Model/ReportTest.php) (8), [SpotTest](tests/Unit/Model/SpotTest.php) (5) | role i uprawnienia, wybór kategorii, klucze zdjęć, typy zgłoszeń, niemutowalna kopia spotu | nieznana rola, nieznana kategoria, zły klucz zdjęcia i nieznany typ zgłoszenia |
| Tłumaczenia | [TranslatorTest](tests/Unit/I18n/TranslatorTest.php) (21), [LocaleTest](tests/Unit/I18n/LocaleTest.php) (8), [LangTest](tests/Unit/View/LangTest.php) (5) | parametry, liczba mnoga (3 formy po polsku, 2 po angielsku), formaty dat, escapowanie | brakujący klucz (zwraca sam klucz i zapisuje wpis w logu), nieobsługiwany język, zła wartość ciasteczka |
| Bezpieczeństwo widoków | [FormErrorsTest](tests/Unit/View/FormErrorsTest.php) (4), [JsonAndFormatTest](tests/Unit/View/JsonAndFormatTest.php) (4), [ContentSecurityPolicyTest](tests/Unit/ContentSecurityPolicyTest.php) (3) | atrybuty `aria-*` przy błędach, współrzędne, losowy nonce | escapowanie komunikatu; JSON bez znaków `<`, `>`, `&` i `'`; błąd przy niepoprawnym UTF-8; `script-src` bez `'unsafe-inline'` |

Repozytoriów (SQL) i kontrolerów nie testuję jednostkowo, bo to warstwa integracyjna z bazą i HTTP. Sprawdzają je scenariusze opisane w sekcjach o bazie danych, routingu i uprawnieniach.

### Izolacja i powtarzalność

- **Atrapy zamiast zależności.** Serwisy dostają zależności przez interfejsy, więc test podstawia atrapy:
  - `createMock()` sprawdza, czy i z jakimi argumentami wywołano metodę;
  - `createStub()` tylko zwraca wartości.

  ```php
  $notifications = $this->createMock(NotificationRepositoryInterface::class);
  $notifications->expects($this->once())->method('notifyModeratorsAboutPendingSpot')->with(7, 'Hala', 3);
  ```

- **Bez stanu zewnętrznego:**
  - testy nie łączą się z bazą ani siecią i nie używają sesji ani superglobali;
  - `SmtpMailTransportTest` używa prawdziwego PHPMailera, ale klasę połączenia (`SMTP`) zastępuje atrapa;
  - [RecordingController](tests/Support/RecordingController.php) zapisuje wywołane akcje i nie uruchamia sesji;
  - `LocalImageStorageTest` tworzy własny katalog tymczasowy przed każdym testem i usuwa go po teście. `is_uploaded_file()` i `move_uploaded_file()` działają tylko na plikach z żądania HTTP, więc w teście zastępują je funkcje z [upload-functions.php](tests/Support/upload-functions.php);
  - `LangTest` przywraca w `tearDown()` statyczne pole tłumacza.
- **Bez zależności od czasu.** Limit prób logowania dostaje liczby prób z repozytorium, więc test podaje je wprost zamiast czekać. Zadanie czyszczenia dostaje bieżący czas jako parametr, więc test sprawdza granicę doby co do sekundy.
- **Rygorystyczna konfiguracja.** Ostrzeżenie PHP, przestarzała funkcja, test bez asercji i wypisanie czegokolwiek w trakcie testu kończą przebieg błędem. Wpis w `error_log()` jest dozwolony tylko w teście, który deklaruje go przez `expectErrorLog()`, np. przy brakującym tłumaczeniu albo zablokowanym logowaniu.

### Jak dodać test

- **Miejsce i klasa.** Plik trafia do `tests/Unit` w katalogu odpowiadającym `src/`, np. `tests/Unit/Service/NazwaTest.php`. Klasa jest `final` i dziedziczy po `TestCase`.
- **Przypadki.** Każdy test ma przypadek poprawny i błędny. Podobne przypadki trafiają do dostawcy danych (`#[DataProvider]`), zamiast kopiować test. [ModelFactory](tests/Support/ModelFactory.php) tworzy modele z wartościami domyślnymi.
- **Jakość kodu testów.** Testy przechodzą przez PHP-CS-Fixer, [bin/check-code-style.php](bin/check-code-style.php) i [bin/check-duplicates.php](bin/check-duplicates.php), tak jak reszta kodu.

### Weryfikacja testów

- **Wynik.** `composer test`: 276 testów, 657 asercji, wszystkie przechodzą w kilka sekund. Najwięcej czasu zajmuje bcrypt w testach haseł.
- **Powtarzalność.** Uruchomiłem testy trzy razy w losowej kolejności (różne ziarna) i raz w kolejności odwrotnej. Za każdym razem wynik to 276/276.
- **Testy wykrywają błędy.** Wprowadziłem do kodu po kolei celowe błędy i po każdym przywróciłem oryginalny plik:

  | Celowy błąd | Wynik testów |
  |---|---|
  | polska liczba mnoga bez wyjątku dla 12–14 | 3 testy nie przechodzą |
  | `LocalPath` przyjmuje odwrotny ukośnik (`/\evil.com`) | 1 test nie przechodzi |
  | spot administratora też czeka na moderację | 1 test nie przechodzi |
  | limit prób logowania liczy o jedną próbę za dużo | 3 testy nie przechodzą |
  | `RequestGuard` nie sprawdza nazw pól | 1 test nie przechodzi |
  | `Translator::forLocale()` zapamiętuje nieobsługiwany język | 1 test nie przechodzi |
  | czyszczenie usuwa plik dopiero po ponad dobie (`>` zamiast `>=`) | 1 test nie przechodzi |
  | czyszczenie nie sprawdza odwołań z bazy | 1 test nie przechodzi |
  | plik, którego nie udało się usunąć, daje status `succeeded` | 1 test nie przechodzi |
  | czyszczenie nie zamyka przerwanych uruchomień | 1 test nie przechodzi |
  | lista plików uwzględnia dowiązania symboliczne | 1 test nie przechodzi |
  | usunięcie pliku, którego już nie ma, jest błędem | 1 test nie przechodzi |
  | lista plików pomija starszy format nazw `uniqid()` | 1 test nie przechodzi |
  | e-mail HTML z nazwą użytkownika bez `htmlspecialchars` | 1 test nie przechodzi |
  | logowanie do SMTP bez szyfrowania dozwolone | 1 test nie przechodzi |
  | `MAIL_HOST` z protokołem, portem albo listą serwerów dozwolony | 3 testy nie przechodzą |
  | pominięte STARTTLS albo logowanie do SMTP (dwa osobne błędy) | 2 testy i 1 test nie przechodzą |
  | wyjątek PHPMailera nie jest zamieniany na `RuntimeException` | 7 testów nie przechodzi |
  | domyślny limit czekania na serwer (300 s) | 1 test nie przechodzi |
  | zdjęcie bez limitu 5 MB albo z limitem przesuniętym o bajt (dwa osobne błędy) | po 1 teście nie przechodzi |
  | typ MIME zdjęcia nie jest sprawdzany | 1 test nie przechodzi |
  | zdjęcie bez limitu megapikseli | 2 testy nie przechodzą |
  | nazwa pliku zdjęcia z formularza zamiast losowej | 2 testy nie przechodzą |
  | zdjęcia zapisane przed błędnym plikiem zostają na dysku | 1 test nie przechodzi |
  | stary awatar usuwany przed zapisem nowej ścieżki w bazie | 2 testy nie przechodzą |
  | hasło w zmiennej i w pliku naraz dozwolone | 1 test nie przechodzi |
  | koniec linii z pliku zostaje w haśle | 3 testy nie przechodzą |
  | pusty plik z hasłem przechodzi | 2 testy nie przechodzą |
  | port bez górnej granicy 65535 | 1 test nie przechodzi |

  Usunięcie warunku `//` z `LocalPath` nie psuje żadnego testu. Ten sam adres odrzuca już sprawdzenie przez `parse_url()` (host w adresie), więc warunek jest zabezpieczeniem nadmiarowym.
- **Błąd znaleziony przy pisaniu testów.** `Translator::forLocale('de')` wczytywał katalog polski, ale zapamiętywał język `de`, więc `<html lang>` nie zgadzałby się z tekstami. Poprawiłem to: nieobsługiwany język zastępuje domyślny, także w `locale()`. Test `testUnsupportedLanguageFallsBackToTheDefaultCatalogAndLocale` pilnuje, żeby błąd nie wrócił.
- **Nowe środowisko.** Środowisko zbudowane od zera z nowego Dockerfile, ze świeżym wolumenem `vendor`, ma PHPMailer i PHPUnit bez ręcznej instalacji. `composer test` daje tam 276/276.
- **Jakość kodu.** PHP-CS-Fixer: 0 z 123 plików. `check-code-style`: 0 naruszeń w 190 plikach. `check-duplicates`: 0 powtórzonych bloków w 187 plikach.
- **Aplikacja po zmianach.** Na tym samym nowym środowisku test tłumaczeń (97 sprawdzeń stron, walidacji, błędów, powiadomień i e-maili w obu językach) przechodzi w całości, więc poprawka w `Translator` nie zmieniła działania aplikacji.

## Zadanie cykliczne (CRON)

Codziennie o 03:30 UTC usługa `scheduler` uruchamia [bin/cleanup.php](bin/cleanup.php). Skrypt usuwa dane, których aplikacja już nie potrzebuje. Wynik każdego uruchomienia trafia do tabeli `maintenance_runs` i do logu kontenera. Zadanie można bezpiecznie powtórzyć: ponowne uruchomienie usuwa tylko to, co nadal spełnia warunki, a dwa uruchomienia naraz są niemożliwe.

### Co zadanie czyści i dlaczego

| Dane | Skąd się biorą | Dlaczego je usuwać | Warunek usunięcia |
|---|---|---|---|
| Pliki zdjęć bez odwołania w bazie (`public/uploads/spots`, `public/uploads/avatars`) | Zdjęcie trafia na dysk przed zapisem rekordu. Plik bez rekordu zostaje, gdy żądanie zostanie przerwane albo zapis w bazie się nie uda. Zostaje też po usunięciu spotu albo zmianie awatara, gdy pliku nie dało się skasować (aplikacja zapisuje wtedy tylko wpis w logu). Do 12 grudnia 2026 zostawał po każdej zmianie awatara | Zajmują miejsce w wolumenie `uploads`, a nikt ich już nie zobaczy | Nazwa nadana przez aplikację: `spot_` albo `avatar_`, identyfikator i `.jpg`, `.jpeg` lub `.png`. Identyfikator to 32 znaki szesnastkowe albo starszy format `uniqid()`, np. `spot_6af1b5fb4ee4e5.14720217.jpg`, używany do 3 grudnia 2026. Plik jest starszy niż doba. Ścieżki nie ma w `spots.image_path`, `spot_images.image_path` ani `users.avatar_path` |
| Nieudane próby logowania (`login_attempts`) | Każda nieudana próba logowania ([limit prób](#limit-prób-logowania-i-dziennik)) | Limit sprawdza tylko ostatnie 15 minut. Starsze wiersze to niepotrzebne dane osobowe (adres IP, wpisany identyfikator), a zasada minimalizacji danych każe je usuwać | Starsze niż doba |
| Historia uruchomień (`maintenance_runs`) | To zadanie, przy każdym uruchomieniu | Tabela nie rośnie bez końca, a 90 dni wystarcza do wglądu w wyniki | Zakończone uruchomienia starsze niż 90 dni |

Wcześniej stare próby logowania usuwało każde nieudane logowanie dodatkowym `DELETE`. Teraz robi to zadanie, więc logowanie wykonuje mniej pracy.

### Harmonogram

- **Kiedy.** Domyślnie `30 3 * * *`, czyli codziennie o 03:30 UTC (04:30 zimą i 05:30 latem w Polsce), w porze najmniejszego ruchu. Kontener nie ma ustawionej strefy czasowej, więc harmonogram jest w UTC.
- **Dlaczego raz dziennie.** Pliki i próby logowania mają dobowy próg, więc częstsze uruchomienia nie usunęłyby niczego więcej. Pominięte uruchomienie (np. wyłączony komputer) też niczego nie psuje: następne usunie zaległe dane.
- **Zmiana.** Ustaw `CLEANUP_SCHEDULE` w `.env` (5 pól crona: minuta, godzina, dzień miesiąca, miesiąc, dzień tygodnia), np. `CLEANUP_SCHEDULE="0 */6 * * *"` (co 6 godzin), i uruchom `docker compose up -d scheduler`. Harmonogram z inną liczbą pól zatrzymuje kontener z komunikatem błędu, zamiast cicho nie uruchamiać zadania.

### Polecenie

```bash
docker compose exec php php bin/cleanup.php --dry-run    # podgląd: lista danych do usunięcia, bez żadnych zmian
docker compose exec -u www-data php php bin/cleanup.php  # uruchomienie ręczne, z tymi samymi uprawnieniami co cron
docker compose logs scheduler                            # uruchomienia z crona
```

| Kod wyjścia | Znaczenie |
|---|---|
| `0` | Zadanie wykonane albo pominięte, bo poprzednie uruchomienie jeszcze trwa |
| `1` | Błąd (np. brak połączenia z bazą) albo plik, którego nie udało się usunąć |
| `2` | Nieprawidłowe argumenty (`--help` wyświetla opis) |

Skrypt działa tylko z wiersza poleceń. Katalog `bin/` jest poza katalogiem publicznym serwera, a przy innym sposobie wywołania skrypt odpowiada 404.

### Jak działa harmonogram

Usługa `scheduler` w [docker-compose.yaml](docker-compose.yaml) używa tego samego obrazu, kodu, wolumenu `uploads` i zmiennych bazy co usługa `php`. Procesem głównym kontenera jest `crond` z BusyBox, który jest częścią obrazu Alpine, więc projekt nie ma nowych zależności. PHP-FPM zostaje jedynym procesem kontenera `php`.

Skrypt startowy [docker/cron/start-cron.sh](docker/cron/start-cron.sh):
1. sprawdza, czy `CLEANUP_SCHEDULE` ma 5 pól;
2. zapisuje zmienne środowiskowe kontenera do pliku dostępnego tylko dla roota (uprawnienia `600`), bo `crond` uruchamia zadania bez tych zmiennych;
3. tworzy crontab z jednym zadaniem i uruchamia `crond` na pierwszym planie.

```text
30 3 * * * . /run/spotscout-cron.env && su -s /bin/sh www-data -c "/usr/local/bin/php /app/bin/cleanup.php" > /proc/1/fd/1 2> /proc/1/fd/2
```

Zadanie działa jako `www-data`, z tymi samymi uprawnieniami co aplikacja. Jego wyjście trafia do logu kontenera (`docker compose logs scheduler`).

Kod zadania:
- [bin/cleanup.php](bin/cleanup.php) tylko łączy obiekty i wypisuje log;
- logikę ma [CleanupService](src/Service/CleanupService.php), który korzysta z repozytoriów i magazynu zdjęć przez interfejsy, więc testy jednostkowe podstawiają atrapy.

```text
CleanupService::run()
├─ blokada pg_try_advisory_lock            (zajęta: zapis "skipped" i koniec)
├─ przerwane uruchomienia: running → failed
├─ start: wiersz "running" w maintenance_runs
├─ login_attempts starsze niż doba
├─ pliki bez odwołań, starsze niż doba     (błąd jednego pliku nie przerywa pozostałych)
├─ maintenance_runs starsze niż 90 dni
└─ zapis statusu i wyniku, zwolnienie blokady
```

### Wynik i log

Każde uruchomienie wypisuje wiersze z czasem UTC w formacie `klucz=wartość`, wygodnym do przeszukiwania (`docker compose logs scheduler | grep status=failed`):

```text
scheduler-1  | [2026-12-08T20:01:02+00:00] cleanup deleted /uploads/spots/spot_9a9a9a9a9a9a9a9a9a9a9a9a9a9a9a9a.png
scheduler-1  | [2026-12-08T20:01:02+00:00] cleanup run=16 status=succeeded login_attempts=0 orphan_files=1 failed_files=0 old_runs=0
```

Ten sam wynik zostaje w tabeli `maintenance_runs` ([migracja 27](database/27-maintenance-runs.sql)):

```bash
docker compose exec db psql -U wdpai_user -d wdpai_db -c "SELECT id, status, started_at, finished_at, result FROM maintenance_runs ORDER BY id DESC LIMIT 5"
```

| Status | Znaczenie |
|---|---|
| `running` | Zadanie trwa. Wiersz, który został po przerwanym procesie, następne uruchomienie zmienia na `failed` z `"error": "interrupted"` |
| `succeeded` | Wszystkie kroki wykonane |
| `failed` | Błąd albo plik, którego nie udało się usunąć. `result` zawiera komunikat błędu (`error`) i listę takich plików (`failed_files`) |
| `skipped` | Pominięte, bo poprzednie uruchomienie jeszcze trwa (`"reason": "already_running"`) |

Przykładowy `result`:

```json
{"login_attempts_deleted": 3, "orphan_files_deleted": 2, "deleted_files": ["/uploads/avatars/avatar_b2b2…png", "/uploads/spots/spot_a1a1…jpg"], "failed_files": [], "old_runs_deleted": 1}
```

Ograniczenia `CHECK` w bazie pilnują poprawności historii: dozwolone statusy, czas zakończenia tylko dla zakończonych uruchomień i nie wcześniejszy niż start, wynik zawsze jako obiekt JSON.

### Bezpieczne ponowienie

- **Idempotentność.** Każdy krok usuwa tylko to, co w chwili uruchomienia spełnia warunki. Ponowne uruchomienie zaraz po poprzednim kończy się wynikiem `login_attempts=0 orphan_files=0`.
- **Jedno uruchomienie naraz.** Zadanie zakłada blokadę doradczą PostgreSQL (`pg_try_advisory_lock`). Drugie uruchomienie w tym samym czasie, np. ręczne w trakcie zadania z crona, zapisuje `skipped` i kończy się kodem 0. Blokada należy do połączenia z bazą, więc baza zwalnia ją sama także wtedy, gdy proces zostanie zabity.
- **Przerwane uruchomienie.** Wiersz `running` po przerwanym procesie następne uruchomienie (już z blokadą) oznacza jako `failed` z `"error": "interrupted"`, więc historia nie pokazuje zadania, które „trwa” w nieskończoność.
- **Błąd jednego pliku.** Plik, którego nie da się usunąć, trafia do logu i do `failed_files`, a zadanie usuwa pozostałe pliki i wykonuje kolejne kroki. Status to `failed` i kod 1, a następne uruchomienie spróbuje ponownie.
- **Błąd bazy.** Uruchomienie kończy się statusem `failed` z komunikatem błędu. Każdy krok to jedno polecenie SQL, więc krok wykonuje się w całości albo wcale.
- **Doba zapasu dla plików.** Plik bez odwołania w bazie może należeć do żądania, które właśnie zapisuje spot. Usuwane są tylko pliki starsze niż doba. Lista plików powstaje przed odczytem odwołań z bazy, więc plik zapisany w międzyczasie jest zawsze młodszy niż doba.
- **Tylko pliki aplikacji.** Zadanie pomija inne nazwy plików (np. dodane ręcznie), podkatalogi i dowiązania symboliczne. Nie rusza też zdjęć demonstracyjnych z `public/images/demo/`, bo są poza katalogiem uploadów. Usuwanie przechodzi przez `LocalImageStorage::delete()`, który odrzuca ścieżki wychodzące poza katalog uploadów.
- **Podgląd bez skutków.** `--dry-run` niczego nie usuwa i nie zapisuje historii, więc można go uruchomić w dowolnym momencie.

### Jak przetestować

Polecenia działają w PowerShell i w bashu. Na świeżym środowisku katalog uploadów jest pusty, bo zdjęcia demo leżą w `public/images/demo/`.

1. **Usługa działa.** `docker compose ps scheduler` pokazuje stan `running`, a `docker compose logs scheduler` wiersz `[scheduler] cleanup: harmonogram "30 3 * * *" (UTC)`.
2. **Plik testowy.** Utwórz plik bez odwołania w bazie z datą 1 stycznia 2025, czyli starszy niż doba:
   ```bash
   docker compose exec -u www-data php touch -d @1735689600 /app/public/uploads/spots/spot_abababababababababababababababab.jpg
   ```
3. **Podgląd.** `docker compose exec php php bin/cleanup.php --dry-run` wypisuje `cleanup would_delete /uploads/spots/spot_abab…jpg` i podsumowanie ze `status=dry_run`. Plik nadal istnieje.
4. **Czyszczenie.** `docker compose exec -u www-data php php bin/cleanup.php` wypisuje `cleanup deleted …` i `status=succeeded … orphan_files=1`.
5. **Ponowienie.** To samo polecenie jeszcze raz daje `orphan_files=0`, a w tabeli pojawia się drugi wiersz `succeeded` (zapytanie z sekcji [Wynik i log](#wynik-i-log)).
6. **Równoległe uruchomienie.** W jednym terminalu zajmij blokadę na 30 sekund:
   ```bash
   docker compose exec db psql -U wdpai_user -d wdpai_db -c "SELECT pg_advisory_lock(hashtextextended('spotscout.cleanup', 0)), pg_sleep(30)"
   ```
   W tym czasie w drugim terminalu uruchom czyszczenie (krok 4). Wynik to `cleanup status=skipped reason=already_running` i kod 0.
7. **Uruchomienie przez crond.** Utwórz plik testowy jak w kroku 2 i ustaw harmonogram co minutę.

   Bash:
   ```bash
   CLEANUP_SCHEDULE="* * * * *" docker compose up -d scheduler
   ```

   PowerShell:
   ```powershell
   $env:CLEANUP_SCHEDULE = "* * * * *"; docker compose up -d scheduler; Remove-Item Env:CLEANUP_SCHEDULE
   ```

   Po minucie `docker compose logs scheduler` pokazuje `cleanup deleted …` i `status=succeeded`. `docker compose up -d scheduler` przywraca harmonogram z `.env` albo domyślny.
8. **Testy jednostkowe.** `docker compose exec php composer test -- --filter "CleanupServiceTest|LocalImageStorageTest"`.

### Weryfikacja zadania cyklicznego

- **Testy jednostkowe.** 7 testów `CleanupServiceTest` i 4 nowe testy `LocalImageStorageTest`. Siedem celowych błędów w logice zadania wykrywa po jednym teście (tabela w sekcji [Weryfikacja testów](#weryfikacja-testów)).
- **Podgląd na bazie z historią.** Na środowisku, na którym aplikacja działała od listopada, `--dry-run` wskazał 38 plików bez odwołań, wszystkie w starszym formacie nazw `uniqid()`. Pominął 6 plików, do których odwołuje się baza. Nie zmienił przy tym plików ani tabel. Pierwsza wersja wzorca znała tylko obecny format nazw i nie znalazła tych plików, dlatego zadanie rozpoznaje oba formaty.
- **Scenariusz na świeżym środowisku demo (57 sprawdzeń, wszystkie przechodzą).**
  - Usługa `scheduler`: proces `crond`, domyślny crontab, plik zmiennych z uprawnieniami `600`, zadanie działa jako `www-data` z danymi połączenia.
  - Migracja 27 uruchomiona drugi raz bez błędu. Baza odrzuca nieznany status, `running` z czasem zakończenia, zakończenie bez czasu, zakończenie przed startem, wynik niebędący obiektem i niepoprawną nazwę zadania.
  - Pliki:
    - usunięte zostały 3 pliki bez odwołań, starsze niż doba: spotu, awatara i plik w starszym formacie nazw;
    - zostały pliki z odwołaniem w `spots`, `spot_images` i `users`, plik sprzed godziny, obce nazwy, plik z innego katalogu i zdjęcia demo.
  - Próby logowania: usunięte 3 starsze niż doba, została próba sprzed 5 minut.
  - Historia: usunięte uruchomienie sprzed 100 dni, zostało sprzed 89 dni, a przerwane `running` zmieniło się na `failed` z `interrupted`.
  - `--dry-run` pokazał dokładnie te same 3 pliki, 3 próby i 1 stare uruchomienie, nie zmieniając plików, tabel ani historii.
  - Drugie uruchomienie: `orphan_files=0`, kod 0.
  - Blokada zajęta w `psql`: `skipped`; po jej zwolnieniu: `succeeded`. Dwa procesy uruchomione jednocześnie: jeden `succeeded`, drugi `skipped`.
  - Brak połączenia z bazą i brak zmiennej środowiskowej: kod 1. Nieznany argument: kod 2. Niepoprawny harmonogram zatrzymuje kontener. Adres `/bin/cleanup.php` w przeglądarce: 404.
  - Harmonogram co minutę: `crond` uruchomił zadanie, które usunęło plik testowy i zapisało `succeeded` w tabeli i w logu kontenera.
- **Błąd pliku na prawdziwym dysku.** Katalog `uploads/spots` ustawiony tylko do odczytu: plik w nim trafił do `failed_files` (status `failed`, kod 1), a plik w `uploads/avatars` został usunięty. Po przywróceniu uprawnień ponowne uruchomienie usunęło pozostały plik i zakończyło się `succeeded`.
- **Eksport bazy.** `bin/check-database-export.sh` potwierdza, że [database-export.sql](database-export.sql) ma schemat migracji 01–27 (183 elementy) i aktualne dane demo.

## Wysyłka e-maili (SMTP)

Po rejestracji aplikacja wysyła e-mail przez [PHPMailer](https://github.com/PHPMailer/PHPMailer) 7.5. Dane serwera pocztowego pochodzą ze zmiennych środowiskowych. Lokalnie serwerem jest Mailpit: wiadomości nie wychodzą do internetu, a przeczytasz je w przeglądarce pod adresem http://localhost:8025. Awaria poczty nie blokuje rejestracji.

### Jakie wiadomości są wysyłane

| Wiadomość | Kiedy | Po co |
|---|---|---|
| Powitalna | Po założeniu konta | Potwierdza, że konto działa, przypomina, czym się zalogować, i prowadzi przyciskiem do strony logowania |
| O próbie rejestracji | Ktoś próbuje założyć konto na adres, który już ma konto | Ostrzega właściciela adresu. Strona tego nie pokazuje, żeby [nie ujawniać kont](#rejestracja-bez-ujawniania-kont) |

Każda wiadomość ma wersję HTML i tekstową oraz język interfejsu osoby, która wypełniła formularz (polski albo angielski). Teksty są w katalogach `translations/`, a wygląd w szablonie [message.html.php](public/views/emails/message.html.php).

### Jak działa wysyłka

```mermaid
flowchart LR
    controller["SecurityController"] -->|MailerInterface| service["MailService<br/>treść wiadomości"]
    service -->|"MailTransportInterface"| transport["SmtpMailTransport<br/>PHPMailer"]
    transport -->|SMTP| server["Mailpit albo<br/>zewnętrzny serwer"]
```

- [MailService](src/Service/MailService.php) układa treść: teksty z katalogu, link do aplikacji, HTML z szablonu przez [EmailTemplate](src/View/EmailTemplate.php). Nie wie, jak wiadomość zostanie dostarczona.
- [SmtpMailTransport](src/Service/SmtpMailTransport.php) to jedyna klasa, która używa PHPMailera. Ustawia szyfrowanie, logowanie i limity czasu.
- [SmtpSettings](src/DTO/SmtpSettings.php) przechowuje dane serwera i sprawdza je przy tworzeniu obiektu.

PHPMailer zastąpił własnego klienta SMTP z wcześniejszej wersji. Tamten nie obsługiwał logowania ani TLS i nie wysyłał nagłówków `Date` i `Message-ID`, więc nadawał się tylko do Mailpit.

### Dane serwera ze środowiska

Zmienne `MAIL_*` i `APP_URL` opisuje tabela w sekcji [Zmienne środowiskowe](#zmienne-środowiskowe). Lokalne wartości domyślne wskazują Mailpit, więc demo działa bez konfiguracji. Zewnętrzny serwer ustawisz w `.env`, np.:

```dotenv
APP_URL=https://spotscout.example.com
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_ENCRYPTION=starttls
MAIL_USERNAME=spotscout@example.com
MAIL_PASSWORD='hasło do serwera'
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME=SpotScout
```

Po zmianie uruchom `docker compose up -d php`. Hasło ze znakami specjalnymi (np. `$`, `#` albo spacja) zapisz w pojedynczym cudzysłowie, inaczej Docker Compose może je zmienić przy odczycie.

- **Hasło nie trafia do repozytorium ani do logu.** Lokalnie jest w pliku `.env`, którego Git nie śledzi, a na produkcji w [sekrecie](#konfiguracja-i-sekrety). Komunikaty błędów go nie zawierają, co sprawdzają testy.
- **Hasło nie idzie otwartym tekstem.** Logowanie wymaga `starttls` albo `tls`, a certyfikat serwera musi być zaufany. Bez tego wiadomość nie zostanie wysłana.
- **Link nie zależy od żądania.** Adres w wiadomości pochodzi z `APP_URL`, a nie z nagłówka `Host`, który może podać każdy. Inaczej ktoś mógłby wysłać cudzemu adresowi wiadomość z linkiem do własnej strony.

### Obsługa błędów wysyłki

| Sytuacja | Co widzi użytkownik | Co jest w logu (`docker compose logs php`) |
|---|---|---|
| Serwer niedostępny | Konto powstaje. Strona logowania pokazuje „Rejestracja zakończona, ale nie udało się wysłać e-maila.” | `Could not connect to SMTP host` i przyczyna |
| Serwer nie odpowiada | To samo, najpóźniej po 10 s czekania na jedną odpowiedź (domyślny limit PHPMailera to 300 s) | `Could not connect to SMTP host` |
| Złe dane logowania, niezaufany certyfikat, odrzucony odbiorca | To samo | Powód podany przez serwer, bez hasła |
| Błędna zmienna, np. `MAIL_ENCRYPTION=ssl`, `MAIL_PORT=abc`, login bez hasła | Strona 500 bez szczegółów | Nazwa zmiennej i dozwolone wartości |

`SmtpMailTransport` zamienia każdy błąd na `RuntimeException`. [SecurityController::sendRegistrationMail()](src/Controller/SecurityController.php#L269) zapisuje go w logu i przekierowuje z parametrem `mail=failed`. Błędna konfiguracja zatrzymuje aplikację od razu, żeby literówka w `.env` wyszła przy starcie, a nie przy pierwszej rejestracji.

### Jak przetestować e-maile

1. **Wiadomość powitalna.** Załóż konto na https://localhost:8443/register, np. z adresem `test@example.com`. Strona logowania pokaże „Sprawdź skrzynkę”. Otwórz http://localhost:8025, wybierz wiadomość i kliknij przycisk logowania. Zakładki *HTML* i *Text* pokazują obie wersje.
2. **Zajęty adres.** Wyloguj się i zarejestruj jeszcze raz z tym samym adresem, ale inną nazwą użytkownika. Strona odpowie tak samo, a w Mailpit pojawi się „SpotScout: próba rejestracji na Twój adres e-mail”.
3. **Drugi język.** Przełącz interfejs na EN w nagłówku i załóż kolejne konto. Wiadomość przyjdzie po angielsku.
4. **Awaria poczty.** Zatrzymaj Mailpit, załóż konto i sprawdź log:
   ```bash
   docker compose stop mailpit
   docker compose logs --tail 5 php
   docker compose start mailpit
   ```
   Strona pokaże, że e-maila nie udało się wysłać, a na nowe konto można się zalogować. Mailpit nie zapisuje wiadomości na stałe, więc po ponownym uruchomieniu skrzynka jest pusta.
5. **Testy jednostkowe.** `docker compose exec php composer test -- --filter "Mail|Smtp"`.

### Weryfikacja wysyłki e-maili

- **Testy jednostkowe.** 33 testy w trzech klasach (tabela w sekcji [Co jest testowane](#co-jest-testowane)). Dwanaście celowych błędów w kodzie poczty zostało wykrytych, najważniejsze są w sekcji [Weryfikacja testów](#weryfikacja-testów).
- **Scenariusz na świeżym środowisku demo (38 sprawdzeń, wszystkie przechodzą).** Prawdziwa rejestracja przez HTTP i prawdziwe serwery SMTP:
  - Mailpit z ustawieniami domyślnymi: obie wiadomości, obie wersje językowe, HTML i tekst, nagłówki `Date` i `Message-ID`. Link z wiadomości otwiera stronę logowania.
  - Nazwa użytkownika z kodem HTML jest zabezpieczona, a podrobiony nagłówek `Host` nie zmienia linku.
  - Mailpit zatrzymany: rejestracja kończy się z `mail=failed`, logowanie na nowe konto działa, log podaje przyczynę. Po uruchomieniu Mailpit wysyłka działa bez restartu aplikacji.
  - Drugi serwer z logowaniem i certyfikatem: wysyłka przez STARTTLS i przez TLS od początku połączenia. Hasło zawierało znaki `$` i `#`.
  - Złe hasło, niezaufany certyfikat i odrzucony odbiorca: `mail=failed`, powód w jednej linii logu, bez hasła.
  - Serwer, który przyjmuje połączenie i milczy: użytkownik dostaje odpowiedź po około 11 s.
  - Pięć błędnych konfiguracji: strona 500 bez szczegółów, nazwa zmiennej w logu.
- **Aktualizacja istniejącego środowiska.** Na starym wolumenie `php-vendor`, bez PHPMailera, strony działają, a błąd 500 daje tylko rejestracja. Po `docker compose exec php composer install` wysyłka działa.
- **Wygląd.** Wiadomość sprawdzona w przeglądarce przy szerokości 800 i 360 px: mieści się bez przewijania w poziomie.
- **Bezpieczeństwo pakietów.** `composer audit` nie zgłasza znanych podatności (12 grudnia 2026).

## Przesyłanie zdjęć

Użytkownik przesyła zdjęcia w trzech miejscach: przy dodawaniu spotu (od 1 do 5), do istniejącego spotu (do 5 własnych) i jako awatar. Serwer sprawdza każdy plik, zapisuje go pod losową nazwą w katalogu uploadów, a w bazie trzyma tylko względną ścieżkę.

```mermaid
flowchart LR
    form["Formularz<br/>pole typu file"] -->|"POST multipart"| tmp["Plik tymczasowy PHP"]
    tmp --> validator["ImageFileValidator<br/>rozmiar, typ, wymiary"]
    validator -->|"błąd: 400 i komunikat"| form
    validator --> storage["LocalImageStorage<br/>losowa nazwa"]
    storage -->|plik| volume["public/uploads/<br/>wolumen uploads"]
    storage -->|"/uploads/spots/spot_….jpg"| db[("PostgreSQL<br/>image_path")]
```

### Co sprawdza serwer

Pierwszy warunek sprawdza [LocalImageStorage](src/Service/LocalImageStorage.php#L181), a pozostałe [ImageFileValidator](src/Service/ImageFileValidator.php#L32), w tej kolejności:

| Warunek | Jak | Komunikat przy błędzie |
|---|---|---|
| Plik przyszedł w całości przez formularz | kod błędu uploadu i `is_uploaded_file()` | „Przesyłanie zdjęcia nie powiodło się.” |
| Plik nie jest pusty | `filesize()` | „Plik jest pusty. Wybierz inne zdjęcie.” |
| Najwyżej 5 MB | `filesize()` | „Zdjęcie musi mieć maksymalnie 5 MB.” |
| Rozszerzenie `.jpg`, `.jpeg` albo `.png`, a rzeczywisty typ MIME mu odpowiada | lista `ALLOWED_TYPES` i `finfo`, które czyta treść pliku | „Dozwolone są wyłącznie prawidłowe pliki JPEG i PNG.” |
| Plik ma nagłówek obrazu z wymiarami | `getimagesize()` | jak wyżej |
| Najwyżej 50 megapikseli | szerokość × wysokość z `getimagesize()` | „Zdjęcie może mieć maksymalnie 50 megapikseli.” |

- **Dane od klienta nie decydują.** Nagłówek `Content-Type` z formularza jest pomijany. Z nazwy pliku liczy się tylko rozszerzenie, i tylko jeśli jest na liście.
- **Limit wymiarów.** PNG 30000 × 30000 px w jednym kolorze ma około 100 KB, ale po rozpakowaniu zajmuje ponad 3 GB. Limit rozmiaru pliku by go przepuścił, a przeglądarka moderatora musiałaby go wyświetlić. Zdjęcia z aparatów 50 Mpx (do 8192 × 6144 px) mieszczą się w limicie.
- **Odpowiedź.** Formularz spotu i awatara wraca z kodem 400 i komunikatem, a formularz spotu zachowuje wpisane dane. Dodawanie zdjęć do istniejącego spotu przekierowuje na jego stronę z komunikatem.
- **Przeglądarka** sprawdza wcześniej liczbę, rozmiar i typ plików ([form-validation.js](public/js/modules/form-validation.js#L69)), ale tylko dla wygody użytkownika.

### Nazwa i miejsce zapisu

- **Losowa nazwa.** Plik nazywa się `spot_` albo `avatar_`, 32 losowe znaki szesnastkowe (`random_bytes(16)`) i rozszerzenie z listy. Nazwa z komputera użytkownika nie jest używana, więc `../../evil.jpg` nie wyjdzie poza katalog, a dwa pliki `foto.jpg` się nie nadpiszą.
- **Osobny katalog.** Pliki trafiają do `public/uploads/spots` i `public/uploads/avatars`. To wolumen Dockera `uploads`, a nie kod z repozytorium: Git pomija ten katalog, a serwer nginx ma go tylko do odczytu.
- **Bez wykonywania kodu.** Z adresów `/uploads/` nginx wydaje tylko pliki JPEG i PNG, a na resztę odpowiada 404 ([spotscout-app.conf](docker/nginx/snippets/spotscout-app.conf#L16)). Gdyby plik `.php` trafił tam inną drogą, nie zostanie wykonany. Nagłówek `X-Content-Type-Options: nosniff` nie pozwala też przeglądarce potraktować zdjęcia jako strony albo skryptu.
- **Wszystko albo nic.** Gdy jedno z kilku zdjęć jest błędne, zapisane wcześniej w tym samym żądaniu są usuwane, a spot nie powstaje.
- **Zmiana awatara.** [AvatarService](src/Service/AvatarService.php#L26) zapisuje nowy plik, potem ścieżkę w bazie, a na końcu usuwa stary plik. Przy błędzie użytkownik zostaje ze starym awatarem. Pliki, które mimo to zostaną bez odwołania, usuwa [zadanie cykliczne](#zadanie-cykliczne-cron).

### Co jest w bazie

Baza nie ma żadnej kolumny binarnej. Zdjęcie to względna ścieżka w kolumnie `VARCHAR(255)`:

| Kolumna | Zdjęcie | Przykład |
|---|---|---|
| `spots.image_path` | główne zdjęcie spotu | `/uploads/spots/spot_be59c906d18700efeb8f356c6cabc2f2.jpg` |
| `spot_images.image_path` | pozostałe zdjęcia galerii | `/uploads/spots/spot_299231b4d30242728bd5e56e278ae5d8.png` |
| `users.avatar_path` | awatar; `NULL` oznacza obrazek domyślny | `/uploads/avatars/avatar_ed5239c3c59611b55601a166c0bc08d1.jpg` |

Ścieżka jest zarazem adresem zdjęcia w przeglądarce. Nie zawiera domeny, więc po przeniesieniu aplikacji pod inny adres danych nie trzeba zmieniać. Spoty demonstracyjne wskazują ilustracje z repozytorium, np. `/images/demo/quarry-lake.svg`.

### Jak sprawdzić upload

Po pobraniu zmian przebuduj obrazy (`docker compose up --build -d`), bo konfiguracja nginx jest w obrazie.

1. **Poprawne zdjęcie.** Dodaj spot ze zdjęciem (konto `marek`, hasło `Demo1234!`). Zobacz ścieżkę w bazie i plik na dysku:
   ```bash
   docker compose exec db psql -U wdpai_user -d wdpai_db -c "SELECT id, title, image_path FROM spots ORDER BY id DESC LIMIT 1"
   docker compose exec php ls -l /app/public/uploads/spots
   ```
2. **Udawane zdjęcie.** Zapisz plik tekstowy pod nazwą `test.jpg` i dodaj go w formularzu. Przeglądarka go przepuści, bo rozszerzenie się zgadza, a serwer odpowie 400 z komunikatem „Dozwolone są wyłącznie prawidłowe pliki JPEG i PNG.” Kod odpowiedzi widać w narzędziach deweloperskich, w zakładce *Network*.
3. **Za duży plik.** Wybierz zdjęcie większe niż 5 MB. Komunikat pojawi się od razu pod polem.
4. **Zmiana awatara.** Zmień awatar dwa razy i sprawdź `docker compose exec php ls -l /app/public/uploads/avatars`. Każda zmiana podmienia plik, zamiast dodawać kolejny.
5. **PHP w katalogu uploadów.** Skopiuj tam plik PHP i otwórz https://localhost:8443/uploads/spots/test.php. Odpowiedź to 404. Potem usuń plik:
   ```bash
   docker compose exec php cp /app/public/index.php /app/public/uploads/spots/test.php
   docker compose exec php rm /app/public/uploads/spots/test.php
   ```
6. **Testy jednostkowe.** `docker compose exec php composer test -- --filter "Image|Avatar"`.

### Weryfikacja przesyłania zdjęć

- **Testy jednostkowe.** 28 nowych testów na prawdziwych, małych plikach (tabela w sekcji [Co jest testowane](#co-jest-testowane)). Piętnaście celowych błędów w kodzie uploadu zostało wykrytych, najważniejsze są w sekcji [Weryfikacja testów](#weryfikacja-testów).
- **Scenariusz na świeżym środowisku demo (59 sprawdzeń, wszystkie przechodzą).** Prawdziwe pliki wysłane przez HTTP:
  - 7 poprawnych awatarów, w tym plik o rozmiarze dokładnie 5 MB i nazwy `../../evil.jpg` oraz `shell.php.jpg`: za każdym razem powstaje nowy plik, a stary znika z dysku.
  - 11 błędnych plików, m.in. skrypt PHP jako `.jpg`, SVG ze skryptem, WebP jako `.png` i PNG 30000 × 30000 px: odpowiedź 400, właściwy komunikat, stary awatar zostaje.
  - Formularz spotu: 6 zdjęć, jedno złe wśród dobrych, brak pliku i zły token CSRF nie zostawiają pliku na dysku. Ścieżki w bazie odpowiadają plikom.
  - Serwer WWW: JPEG z kodem PHP w komentarzu jest wysyłany jako `image/jpeg`, a pliki `.php` i `.svg` wstawione ręcznie do katalogu uploadów dają 404.
  - Baza nie ma kolumn `bytea` ani `oid`, a log PHP nie zawiera ostrzeżeń.
- **Przeglądarka (9 sprawdzeń).** Komunikaty pod polem przed wysłaniem i po odpowiedzi serwera, zmiana awatara przez okno kadrowania, brak błędów skryptów.

### Ograniczenia

- **Zdjęcia nie są kodowane od nowa.** Serwer zapisuje plik bez zmian, żeby nie tracić jakości i nie zużywać pamięci na rozpakowanie dużych zdjęć. Zdjęcia spotów zachowują więc dane EXIF, także współrzędne GPS, jeśli zapisał je aparat. Awatar wysłany z profilu ich nie ma, bo przeglądarka rysuje go od nowa przy kadrowaniu.
- **Ucięty plik przejdzie.** `getimagesize()` czyta nagłówek obrazu, a nie wszystkie piksele. Zdjęcie z uszkodzoną końcówką zostanie zapisane i wyświetli się w części. Wychwyci to moderator.
- **Żądanie powyżej 32 MB** odrzuca nginx własną stroną 413. Pięć zdjęć po 5 MB mieści się w tym limicie, a większe pliki zatrzymuje wcześniej przeglądarka.

## Pierwsze konto administratora

Dane demonstracyjne zawierają już konto administratora (`admin`, hasło `Demo1234!`). Poniższa procedura dotyczy bazy bez danych demonstracyjnych, np. po wdrożeniu.

Nowe konta otrzymują rolę `user`. Aby utworzyć pierwszego administratora:

1. Uruchom aplikację i zarejestruj konto pod adresem https://localhost:8443/register.
2. W katalogu projektu uruchom polecenie, podając adres e-mail zarejestrowanego konta:

   ```bash
   docker compose exec php php bin/promote-first-admin.php admin@example.com
   ```

3. Zaloguj się na to konto. Panel administratora będzie dostępny w profilu.
4. W panelu administratora możesz nadawać pozostałym kontom role Użytkownik (`user`), Moderator (`moderator`) i Administrator (`admin`). Własnej roli administrator nie zmienia (patrz [Nadawanie ról](#nadawanie-ról)).

Polecenie działa tylko w CLI i tylko wtedy, gdy w bazie nie ma jeszcze administratora. Wymaga istniejącego konta. Nie tworzy użytkownika ani nie ustawia hasła. Jeśli administrator już istnieje, kolejne konta można awansować z panelu administratora.

## Deploy

**Adres publiczny:** brak. Aplikacja nie jest teraz wdrożona, a ta sekcja opisuje, jak to zrobić. Wdrożenie używa tych samych obrazów Dockera co środowisko lokalne i konfiguracji produkcyjnej z [docker-compose.prod.yaml](docker-compose.prod.yaml). Nie wymaga zmian w kodzie. Polecenia z tej sekcji wykonałem na czystym, symulowanym serwerze (patrz [Sprawdzenie instrukcji](#sprawdzenie-instrukcji)).

```mermaid
flowchart LR
    github["GitHub<br/>gałąź main"] -->|"git pull"| server
    user([Użytkownik]) -->|"https://domena"| server
    le["Let's Encrypt"] -->|"certyfikat HTTPS"| server
    subgraph vps["Serwer z Linuksem i Dockerem"]
        server["server<br/>nginx, porty 80 i 443"] --> php["php"]
        php --> db[("db<br/>wolumen pg-data")]
        php --> uploads[("zdjęcia<br/>wolumen uploads")]
        scheduler["scheduler"] --> db
    end
    php -->|"SMTP"| mail["Serwer pocztowy"]
```

### Wybór serwera

Projekt to cztery współpracujące kontenery i dwa wolumeny z trwałymi danymi, dlatego potrzebuje zwykłej maszyny wirtualnej z Dockerem. Hosting współdzielony PHP nie uruchomi plików Compose.

| Opcja | Koszt | Uwagi |
|---|---|---|
| [Azure for Students](https://azure.microsoft.com/en-us/free/students) | 100 USD na 12 miesięcy, bez karty | Dla studentów studiów dziennych z uczelnianym adresem e-mail. Maszyna może mieć darmową nazwę `nazwa.region.cloudapp.azure.com`, więc nie trzeba kupować domeny |
| Dowolny VPS, np. [Hetzner Cloud](https://www.hetzner.com/cloud/) | około 6 € miesięcznie (grudzień 2026) | Potrzebna własna domena |

Wymagania: Linux (np. Ubuntu 24.04 LTS), 1 procesor i co najmniej 1 GB pamięci, 10 GB dysku, publiczny adres IPv4. Potrzebne jest też konto SMTP u dostawcy poczty, bo konfiguracja produkcyjna wymaga prawdziwego serwera pocztowego.

### Pierwsze wdrożenie

Polecenia wykonuj na serwerze jako administrator (`sudo -i`). Zamiast `spotscout.example.com` wpisz swoją domenę.

**1. Serwer i domena**

- Zainstaluj Docker Engine z wtyczką Compose ([instrukcja dla Ubuntu](https://docs.docker.com/engine/install/ubuntu/)) oraz Git.
- W zaporze (na Azure: *Networking* maszyny) otwórz porty 22, 80 i 443. Inne porty nie są potrzebne: baza nie jest dostępna z internetu.
- W ustawieniach domeny dodaj rekord `A` z adresem IPv4 serwera. Nie dodawaj rekordu `AAAA`: połączenia IPv6 Docker może przekazać ze wspólnym adresem, a wtedy [limit prób logowania](#limit-prób-logowania-i-dziennik) liczyłby wszystkich razem.

**2. Kod z gałęzi `main`**

```bash
git clone https://github.com/AimBought/SpotScout.git /opt/spotscout
cd /opt/spotscout
```

**3. Konfiguracja**

Utwórz plik `/opt/spotscout/.env` bez haseł. Pozostałe zmienne mają wartości domyślne (patrz [Zmienne środowiskowe](#zmienne-środowiskowe)):

```dotenv
COMPOSE_FILE=docker-compose.yaml:docker-compose.prod.yaml:/etc/spotscout/compose.server.yaml
APP_PORT=80
APP_HTTPS_PORT=443
APP_URL=https://spotscout.example.com
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_ENCRYPTION=starttls
MAIL_USERNAME=spotscout@example.com
MAIL_FROM_ADDRESS=noreply@example.com
```

Hasła i ustawienia tego jednego serwera zapisz poza katalogiem projektu. Hasło bazy zostanie wylosowane:

```bash
install -d -m 700 /etc/spotscout
echo "POSTGRES_PASSWORD='$(openssl rand -hex 24)'" > /etc/spotscout/secrets.env
chmod 600 /etc/spotscout/secrets.env
```

Hasło SMTP dopisz w edytorze (`nano /etc/spotscout/secrets.env`), żeby nie trafiło do historii terminala. Pojedynczy cudzysłów chroni znaki specjalne, np. `$`:

```dotenv
MAIL_PASSWORD='hasło do serwera SMTP'
```

Ostatni plik sprawia, że kontenery wstają same po restarcie serwera:

```bash
cat > /etc/spotscout/compose.server.yaml <<'EOF'
services:
  server: {restart: unless-stopped}
  php: {restart: unless-stopped}
  scheduler: {restart: unless-stopped}
  db: {restart: unless-stopped}
EOF
```

**4. Certyfikat HTTPS**

[Certbot](https://certbot.eff.org/) pobiera darmowy certyfikat Let's Encrypt. Port 80 musi być wtedy wolny, dlatego ten krok jest przed startem aplikacji:

```bash
docker run --rm -p 80:80 -v /etc/letsencrypt:/etc/letsencrypt certbot/certbot \
  certonly --standalone --non-interactive --agree-tos -m admin@example.com -d spotscout.example.com
```

**5. Start aplikacji**

```bash
set -a; . /etc/spotscout/secrets.env; set +a     # hasła tylko w tej sesji terminala
docker compose up --build -d --wait
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/fullchain.pem server:/etc/nginx/certs/spotscout.crt
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/privkey.pem server:/etc/nginx/certs/spotscout.key
docker compose exec server nginx -s reload
docker compose exec php composer install --no-dev --optimize-autoloader     # usuwa PHPUnit z serwera
```

Pierwszy start tworzy pustą bazę i wykonuje wszystkie migracje. Kont demonstracyjnych nie ma.

**6. Konto administratora**

Zarejestruj konto na stronie i nadaj mu rolę (patrz [Pierwsze konto administratora](#pierwsze-konto-administratora)):

```bash
docker compose exec php php bin/promote-first-admin.php admin@example.com
```

**7. Odnawianie certyfikatu**

Certyfikat Let's Encrypt jest ważny najwyżej 90 dni. Skrypt uruchamiany co tydzień odnawia go, gdy zbliża się koniec ważności. Strona jest wtedy niedostępna przez kilka sekund, bo certbot potrzebuje portu 80:

```bash
cat > /etc/cron.weekly/spotscout-cert <<'EOF'
#!/bin/sh
cd /opt/spotscout || exit 1
docker compose stop server
docker run --rm -p 80:80 -v /etc/letsencrypt:/etc/letsencrypt certbot/certbot renew --no-random-sleep-on-renew
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/fullchain.pem server:/etc/nginx/certs/spotscout.crt
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/privkey.pem server:/etc/nginx/certs/spotscout.key
docker compose start server
EOF
chmod +x /etc/cron.weekly/spotscout-cert
```

Opcja `--no-random-sleep-on-renew` jest ważna: bez niej certbot uruchomiony z harmonogramu czeka losowo do 8 minut, a strona przez ten czas nie działa. Nieudane odnowienie nie wyłącza strony, bo nginx wstaje z poprzednim certyfikatem.

### Lista kontrolna po wdrożeniu

| Co | Jak sprawdzić | Oczekiwany wynik |
|---|---|---|
| Publiczny adres i certyfikat | `curl -I https://spotscout.example.com/login` z innego komputera | 200, bez ostrzeżenia o certyfikacie |
| Przekierowanie na HTTPS | `curl -I http://spotscout.example.com/login` | 301 na `https://` |
| Wersja z gałęzi `main` | `git fetch origin && git rev-parse HEAD origin/main` | dwa identyczne identyfikatory |
| Konfiguracja produkcyjna | `docker compose ps` | cztery usługi: `server`, `php`, `scheduler`, `db`. Porty publikuje tylko `server` |
| Baza i e-maile | rejestracja konta i logowanie | konto działa, wiadomość powitalna przychodzi |
| Uploady | dodanie spotu ze zdjęciem | zdjęcie wyświetla się także po restarcie serwera |
| Brak błędów | `docker compose logs php` | brak wpisów o błędach |

### Aktualizacja do nowej wersji

Zrób najpierw [kopię zapasową](#kopia-zapasowa-i-odtworzenie). Potem:

```bash
cd /opt/spotscout
git fetch origin
git diff --name-only HEAD origin/main -- database     # lista nowych migracji
git pull --ff-only
set -a; . /etc/spotscout/secrets.env; set +a
docker compose up --build -d --wait
docker compose exec php composer install --no-dev --optimize-autoloader
docker compose restart server                         # nginx zapamiętuje adres kontenera php
```

Docker wykonuje migracje tylko na pustej bazie. Każdą nową migrację z listy uruchom ręcznie, w kolejności numerów:

```bash
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/28-nazwa.sql'
```

### Kopia zapasowa i odtworzenie

Trwałe dane to baza i zdjęcia. Kopię przenieś poza serwer, np. poleceniem `scp`:

```bash
mkdir -p /var/backups/spotscout && cd /opt/spotscout
docker compose exec -T db pg_dump -U wdpai_user -d wdpai_db -Fc > /var/backups/spotscout/baza.dump
docker compose exec -T php tar -C /app/public -czf - uploads > /var/backups/spotscout/zdjecia.tar.gz
```

Odtworzenie **zastępuje obecną zawartość bazy**. Na nowym serwerze wykonaj najpierw kroki 1–5, a potem:

```bash
cd /opt/spotscout
set -a; . /etc/spotscout/secrets.env; set +a
docker compose stop server scheduler
docker compose exec -T db pg_restore -U wdpai_user -d wdpai_db --clean --if-exists --single-transaction < /var/backups/spotscout/baza.dump
docker compose exec -T php tar -C /app/public -xzf - < /var/backups/spotscout/zdjecia.tar.gz
docker compose start server scheduler
```

Usługa `scheduler` jest zatrzymana, żeby w trakcie odtwarzania nie usunęła zdjęć, do których baza jeszcze nie ma odwołań.

### Sprawdzenie instrukcji

Serwer zastąpił kontener z czystym Linuksem i własnym Dockerem, a stronę otwierał drugi kontener jako osobny komputer. Wykonałem na nim kroki 2–7, aktualizację i odtworzenie:

- **Certyfikat.** Wystawił go testowy serwer Let's Encrypt ([Pebble](https://github.com/letsencrypt/pebble)) po sprawdzeniu domeny przez port 80. Połączenie przechodzi weryfikację, a HTTP przekierowuje na HTTPS. Wymuszone odnowienie podmieniło certyfikat z przerwą 5 s.
- **Aplikacja.** Rejestracja, nadanie roli administratora, logowanie, panel i spot ze zdjęciem działają. W logu jest prawdziwy adres IP użytkownika, więc limit prób logowania działa osobno dla każdego.
- **Restart serwera.** Wszystkie kontenery wstały same, a hasła, baza i zdjęcia zostały.
- **Aktualizacja.** Nowy commit w `main` z dodatkową migracją pojawił się na stronie, a `git rev-parse` pokazał ten sam identyfikator na serwerze i w `main`.
- **Kopia.** Po usunięciu wszystkich wolumenów konto, spot i zdjęcie wróciły z kopii.
- **Mały serwer.** Budowanie wszystkich obrazów przy działającej aplikacji mieści się w limicie 1 GB pamięci.

### Ograniczenia wdrożenia

- **Nie sprawdziłem prawdziwej domeny, maszyny w chmurze ani zewnętrznego serwera SMTP.** Wysyłkę przez serwer z logowaniem i STARTTLS sprawdziłem osobno (patrz [Weryfikacja konfiguracji](#weryfikacja-konfiguracji)).
- **Aktualizacja jest ręczna i oznacza krótką przerwę.** Dla jednego serwera to wystarcza, więc nie dodawałem automatycznego wdrażania.
- **Nagłówek HSTS nie jest wysyłany** (powód i sposób włączenia: [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym)).

## Praca z Gitem

Repozytorium: https://github.com/AimBought/wdpai-project. Gałąź `main` zawiera zawsze aktualną, działającą wersję aplikacji.

### Przebieg zmiany

1. Z aktualnego `main` tworzona jest osobna gałąź dla jednej funkcji lub poprawki.
2. Zmiana trafia do kilku małych commitów, z których każdy opisuje jedną logiczną rzecz.
3. Gałąź jest wypychana na GitHuba i łączona z `main` przez Pull Request (merge commit zachowuje gałąź w historii).
4. Nic nie jest commitowane bezpośrednio na `main`.

Wszystkie zamknięte Pull Requesty: https://github.com/AimBought/wdpai-project/pulls?q=is%3Apr+is%3Aclosed

### Nazwy gałęzi

| Prefiks | Przeznaczenie | Przykład z historii |
|---|---|---|
| `feat/` (wcześniej `feature/`) | Nowa funkcja | `feature/spot-bookmarks`, `feat/cli-admin-promotion` |
| `fix/` | Poprawka błędu | `fix/router-id-validation` |
| `refactor/` | Zmiana struktury kodu bez zmiany działania | `refactor/controller-dependencies` |
| `docs/` | Dokumentacja | `docs/erd-diagram` |
| `style/` | Wygląd interfejsu | `style/views-improvements` |
| `chore/` | Konfiguracja, narzędzia, dane | `chore/consolidated-sql-export` |

### Komunikaty commitów

Komunikaty stosują konwencję [Conventional Commits](https://www.conventionalcommits.org/): `typ(zakres): opis` w trybie rozkazującym, np.:

```text
feat(bookmarks): implement spot bookmarking with async toggle and profile integration
fix(routing): validate path parameter ID range before casting to int
refactor(architecture): move upload, session and category logic out of controllers and views
docs(readme): add Mermaid ERD with cardinalities and ON DELETE rules
chore(db): add consolidated SQL export with current schema and safe demo data
```

### Zasady

- Jedna gałąź i jeden Pull Request na jedną funkcję lub poprawkę.
- Małe, logiczne commity zamiast jednego zbiorczego.
- Hasła i klucze tylko w pliku `.env` albo w menedżerze sekretów, nigdy w repozytorium (patrz [Konfiguracja i sekrety](#konfiguracja-i-sekrety)).

Historię zmian scalonych do `main` (jeden wpis na Pull Request) pokazuje polecenie:

```bash
git log --oneline --first-parent main
```
