# SpotScout

SpotScout to platforma dla fotografów i filmowców do odkrywania i udostępniania lokacji zdjęciowych. Użytkownicy dodają miejsca na mapie razem ze zdjęciami i kategoriami, a moderatorzy weryfikują je przed publikacją.

- **Repozytorium:** https://github.com/AimBought/SpotScout
- **Szybki start:** skopiuj `.env.example` do `.env`, ustaw w nim hasła i uruchom `docker compose up --build -d`. Aplikacja działa pod adresem https://localhost:8443 ([Uruchomienie przez Docker](#uruchomienie-przez-docker)).
- **Konta demo:** `admin`, `moderator`, `ola` i `marek`, każde z hasłem `Demo1234!` ([Konta demonstracyjne](#konta-demonstracyjne)).

README zawiera informacje wymagane w dokumentacji projektu. Szczegółowe opisy i sposób sprawdzenia każdego obszaru są w katalogu [docs/](docs) (spis na końcu: [Dokumentacja szczegółowa](#dokumentacja-szczegółowa)).

## Spis treści

- [Autorzy i zakres odpowiedzialności](#autorzy-i-zakres-odpowiedzialności)
- [Opis problemu i główne funkcje](#opis-problemu-i-główne-funkcje)
- [Zrzuty ekranu](#zrzuty-ekranu)
- [Architektura](#architektura)
- [Diagram ERD bazy danych](#diagram-erd-bazy-danych)
- [Routing / endpointy](#routing--endpointy)
- [Uruchomienie przez Docker](#uruchomienie-przez-docker)
- [Zmienne środowiskowe](#zmienne-środowiskowe)
- [Import bazy i dane demonstracyjne](#import-bazy-i-dane-demonstracyjne)
- [Testy](#testy)
- [Raport WCAG](#raport-wcag)
- [Security Bingo](#security-bingo)
- [Zadanie CRON i wysyłka e-mail](#zadanie-cron-i-wysyłka-e-mail)
- [Deploy](#deploy)
- [Dokumentacja szczegółowa](#dokumentacja-szczegółowa)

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

Każda decyzja moderacji trafia do autora jako powiadomienie w aplikacji, razem z powodem. Jak role są zapisane i jak pokazać je na osobnych kontach, opisuje sekcja [Role użytkowników](docs/logowanie-i-role.md#role-użytkowników).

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

Scenariusz przechodzi cały główny proces na gotowych kontach demonstracyjnych. Najpierw uruchom aplikację według [Uruchomienie przez Docker](#uruchomienie-przez-docker). Przy pierwszym starcie baza dostaje [dane demonstracyjne](#import-bazy-i-dane-demonstracyjne): konta wszystkich ról, 15 spotów, zgłoszenia i powiadomienia. Wszystkie konta mają hasło `Demo1234!`. Jeśli w trakcie scenariusza chcesz pokazywać zapytania SQL wykonywane przez aplikację, przed startem przygotuj podgląd logu według [Podgląd zapytań na żywo](docs/baza-danych.md#podgląd-zapytań-na-żywo). W krokach 1–4 log pokaże kolejno logowanie, dodanie spotu, akceptację i upvote.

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
8. **Baza danych.** Widok `spot_overview`, wyzwalacz `spots_set_updated_at` i transakcje pokazuje [Pokaz podczas demo](docs/baza-danych.md#pokaz-podczas-demo): log zapytań przy Explore, konsola SQL i edycja spotu. Akcje kluczy obcych (`CASCADE`, `SET NULL`, `RESTRICT`) pokazuje [pokaz w sekcji Akcje na referencjach](docs/baza-danych.md#pokaz-akcji-na-referencjach).

## Zrzuty ekranu

| Widok | Telefon (390 px) | Tablet (820 px) | Komputer (1440 px) |
|---|---|---|---|
| Explore | <img src="docs/screenshots/explore-phone.jpg" alt="Explore na telefonie" width="160"> | <img src="docs/screenshots/explore-tablet.jpg" alt="Explore na tablecie" width="220"> | <img src="docs/screenshots/explore-desktop.jpg" alt="Explore na komputerze" width="320"> |
| Szczegóły spotu | <img src="docs/screenshots/spot-details-phone.jpg" alt="Szczegóły spotu na telefonie" width="160"> | <img src="docs/screenshots/spot-details-tablet.jpg" alt="Szczegóły spotu na tablecie" width="220"> | <img src="docs/screenshots/spot-details-desktop.jpg" alt="Szczegóły spotu na komputerze" width="320"> |
| Dodawanie spotu | <img src="docs/screenshots/add-spot-phone.jpg" alt="Dodawanie spotu na telefonie" width="160"> | <img src="docs/screenshots/add-spot-tablet.jpg" alt="Dodawanie spotu na tablecie" width="220"> | <img src="docs/screenshots/add-spot-desktop.jpg" alt="Dodawanie spotu na komputerze" width="320"> |
| Profil | <img src="docs/screenshots/profile-phone.jpg" alt="Profil na telefonie" width="160"> | <img src="docs/screenshots/profile-tablet.jpg" alt="Profil na tablecie" width="220"> | <img src="docs/screenshots/profile-desktop.jpg" alt="Profil na komputerze" width="320"> |
| Panel moderatora | <img src="docs/screenshots/moderation-phone.jpg" alt="Panel moderatora na telefonie" width="160"> | <img src="docs/screenshots/moderation-tablet.jpg" alt="Panel moderatora na tablecie" width="220"> | <img src="docs/screenshots/moderation-desktop.jpg" alt="Panel moderatora na komputerze" width="320"> |

Pliki są w [docs/screenshots/](docs/screenshots): sam widok bez przewijania, dane demonstracyjne, jasny motyw.

Układ każdego widoku na telefonie, tablecie i komputerze opisuje [Responsywność](docs/wyglad.md#responsywność).

## Architektura

SpotScout to aplikacja w czystym PHP 8.3, bez frameworka, zbudowana według wzorca MVC. Każde żądanie HTTP trafia przez nginx do jednego punktu wejścia, `public/index.php` (wzorzec Front Controller). Ten plik tworzy obiekty, rejestruje trasy i przekazuje żądanie do routera.

### Warstwy

| Warstwa | Katalog | Odpowiedzialność | Zależy od |
|---|---|---|---|
| Front Controller | `public/index.php`, `config.php` | Konfiguracja (obsługa błędów, start sesji), tworzenie obiektów i wstrzykiwanie zależności, rejestracja tras | Wszystkich warstw, bo tylko tu powstają obiekty |
| Routing | `src/Routing.php` | Dopasowanie metody HTTP i ścieżki (wzorzec `{id}` zamieniany na wyrażenie regularne), walidacja parametrów, wywołanie akcji kontrolera | Kontrolerów |
| Kontrolery | `src/Controller/` | Obsługa żądania: odczyt i walidacja danych wejściowych, sprawdzenie uprawnień, wywołanie serwisów i repozytoriów, wybór odpowiedzi (widok, JSON albo przekierowanie) | Serwisów i interfejsów repozytoriów, modeli, widoków |
| Serwisy | `src/Service/` | Reguły biznesowe i logika spoza pojedynczego żądania: `SpotService` (publikacja, moderacja, usuwanie i zgłoszenia spotów, powiadomienia), `ModerationQueue` (kolejka moderacji dla paneli), `UserSession` (sesja, tożsamość, CSRF, komunikaty flash), `Authenticator` (sprawdzanie haseł i ich hashe), `LoginRedirect` (bezpieczny adres powrotu po zalogowaniu), `LocalImageStorage` (zapis i usuwanie zdjęć), `ImageFileValidator` (reguły dla przesłanego zdjęcia), `AvatarService` (zmiana awatara), `MailService` (treść e-maili), `SmtpMailTransport` (wysyłka przez PHPMailer), `NotificationViewDataProvider` (powiadomienia w nagłówku) | Interfejsów repozytoriów i serwisów, modeli |
| Repozytoria | `src/Repository/` | Jedyne miejsce z SQL: parametryzowane zapytania PDO, transakcje, mapowanie wierszy na modele, zamiana błędów bazy na wyjątki domenowe. Każde implementuje swój interfejs (szczegóły: [Baza danych PostgreSQL](docs/baza-danych.md#baza-danych-postgresql)). | Modeli, DTO, połączenia PDO (`src/Database.php`) |
| Modele, DTO i wyjątki | `src/Model/`, `src/DTO/`, `src/Exception/` | Niemutowalne obiekty domeny z zachowaniem (`Spot`, `User`, `Report`, `Notification`, enum `SpotCategory`), obiekty danych `readonly` (`SpotInputDTO`, `MailMessage`, `SmtpSettings`) i wyjątki domenowe | Niczego |
| Widoki | `public/views/`, `src/View/` | Wyłącznie prezentacja: szablony `.html.php` ze wspólnymi fragmentami w `partials/` (patrz [Szablony widoków i HTML](docs/architektura.md#szablony-widoków-i-html)), każda wypisywana wartość zabezpieczona `htmlspecialchars` | Danych przekazanych przez kontroler |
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

### Technologie

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (PHP-FPM), bez frameworka, autoloader Composera (PSR-4) |
| Baza danych | PostgreSQL 16 |
| Frontend | HTML, CSS (tokeny w zmiennych CSS, Flexbox, Grid, czcionka Inter), JavaScript (moduły ES, Fetch API, Constraint Validation API), Leaflet 1.9.4 z mapami OpenStreetMap |
| Serwer HTTP | Nginx |
| Poczta | PHPMailer 7.5 (SMTP), lokalnie ze skrzynką testową Mailpit |
| Konteneryzacja | Docker Compose |

Obiektowość i interfejsy (diagram klas), strukturę katalogów, szablony widoków i mechanizmy PHP opisuje [docs/architektura.md](docs/architektura.md).

## Diagram ERD bazy danych

Diagram przedstawia schemat PostgreSQL tworzony przez migracje z katalogu [database/](database). Plik [database-export.sql](database-export.sql) tworzy dokładnie taki sam schemat. Zgodność obu źródeł z diagramem sprawdzono przez porównanie katalogu bazy: tabel, kolumn, typów, wartości domyślnych, sposobu nadawania identyfikatorów, kluczy, ograniczeń i indeksów. Diagram pokazuje tabele. Widok `spot_overview` (odczyt danych spotu) i wyzwalacz `spots_set_updated_at` na tabeli `spots` opisuje sekcja [Widoki, wyzwalacze, funkcje i transakcje](docs/baza-danych.md#widoki-wyzwalacze-funkcje-i-transakcje).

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
- `login_attempts` (nieudane próby logowania, [limit prób](docs/bezpieczenstwo.md#limit-prób-logowania-i-dziennik)) zapisuje wpisany identyfikator, a nie konto, więc działa tak samo dla nieistniejących kont;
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

Ograniczenia `CHECK` i `UNIQUE`, klucze obce z akcjami `ON DELETE` i `ON UPDATE`, model danych z normalizacją oraz widok, wyzwalacz i transakcje opisuje [docs/baza-danych.md](docs/baza-danych.md).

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
git clone https://github.com/AimBought/SpotScout.git
cd SpotScout
cp .env.example .env          # potem wpisz w .env własne hasła zamiast zmien_to_haslo
docker compose up --build -d
```

W Windows PowerShell zamiast `cp` użyj `Copy-Item .env.example .env`. Plik `.env` jest potrzebny do startu, bo projekt nie ma domyślnych haseł. Ustaw je przed pierwszym uruchomieniem: baza zapamiętuje hasło przy tworzeniu (późniejszą zmianę opisuje [Zmiana hasła bazy](docs/konfiguracja.md#zmiana-hasła-bazy)).

Pierwsze uruchomienie buduje obrazy i tworzy bazę, co może potrwać kilka minut. Stan kontenerów sprawdzisz poleceniem `docker compose ps`. Usługa `db` powinna mieć stan `healthy`, a pozostałe `running`. Healthcheck bazy łączy się przez TCP (`pg_isready -h 127.0.0.1`), tak jak aplikacja, więc stan `healthy` pojawia się dopiero po migracjach i załadowaniu danych demo. Kontener `php` startuje po nim, a aplikacja od pierwszego żądania ma działające połączenie z bazą.

| Co | Adres |
|---|---|
| Aplikacja | https://localhost:8443 (adres http://localhost:8080 przekierowuje na HTTPS) |
| Mailpit (podgląd wysłanych e-maili) | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |
| PostgreSQL z hosta (np. DBeaver) | `localhost:5433` |

Baza startuje z danymi demonstracyjnymi. Zaloguj się na jedno z [kont demo](#konta-demonstracyjne), np. `ola` z hasłem `Demo1234!`.

Przy pierwszym wejściu przeglądarka ostrzeże o certyfikacie, bo jest to certyfikat self-signed utworzony lokalnie przy pierwszym starcie kontenera. W Chrome i Edge wybierz „Zaawansowane”, potem „Przejdź do localhost”. W Firefoksie wybierz „Zaawansowane”, potem „Akceptuję ryzyko”. Wyjątek zostaje zapamiętany, bo certyfikat leży w wolumenie `tls-certs` i nie zmienia się przy kolejnych startach. Jak użyć zaufanego certyfikatu bez ostrzeżenia, opisuje [HTTPS w środowisku lokalnym](docs/bezpieczenstwo.md#https-w-środowisku-lokalnym).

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

`docker compose down -v` usuwa także wolumeny, czyli bazę i wszystkie przesłane zdjęcia. Wolumeny, inicjalizację bazy i migracje, połączenie z pgAdmin, sieć kontenerów i rozwiązywanie problemów opisuje [docs/docker.md](docs/docker.md).

## Zmienne środowiskowe

Konfiguracja lokalna znajduje się w pliku `.env`, który tworzysz z szablonu [.env.example](.env.example). Plik `.env` nie trafia do repozytorium. Hasła do bazy i pgAdmin są wymagane: bez nich Docker Compose nie uruchomi projektu i poda nazwę brakującej zmiennej. Pozostałe zmienne mają lokalne wartości domyślne w plikach Compose. Sama aplikacja nie ma żadnych wartości domyślnych: [config.php](config.php) czyta ustawienia wyłącznie ze środowiska. Zasady przechowywania haseł i uruchomienie na produkcji opisuje sekcja [Konfiguracja i sekrety](docs/konfiguracja.md).

| Zmienna | Domyślnie (lokalnie) | Usługa | Opis |
|---|---|---|---|
| `APP_PORT` | `8080` | `server` | Port hosta dla HTTP (przekierowanie na HTTPS) |
| `APP_HTTPS_PORT` | `8443` | `server` | Port hosta, pod którym działa aplikacja przez HTTPS. Trafia też do adresu przekierowania |
| `APP_FORCE_HTTPS` | `true` | `server` | `true`: HTTP przekierowuje na HTTPS. `false`: HTTP też obsługuje aplikację (np. testy automatyczne) |
| `CLEANUP_SCHEDULE` | `30 3 * * *` | `scheduler` | Harmonogram [zadania cyklicznego](#zadanie-cykliczne-cron): 5 pól crona, czas UTC (domyślnie codziennie o 03:30) |
| `LOGIN_MAX_FAILURES_PER_ACCOUNT` | `5` | `php`, `scheduler` | Nieudane logowania na parę konto i adres IP, po których logowanie jest blokowane (patrz [Limit prób logowania i dziennik](docs/bezpieczenstwo.md#limit-prób-logowania-i-dziennik)) |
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
| `POSTGRES_LOG_STATEMENT` | `none` | `db` | Logowanie zapytań SQL: `none`, `ddl`, `mod` albo `all` (patrz [Podgląd zapytań na żywo](docs/baza-danych.md#podgląd-zapytań-na-żywo)) |
| `MAILPIT_PORT` | `8025` | `mailpit` | Port hosta panelu WWW Mailpit |
| `PGADMIN_DEFAULT_EMAIL` | `admin@example.com` | `pgadmin-wdpai` | Login do pgAdmin. Musi być poprawnym adresem e-mail; pgAdmin odrzuca domeny specjalne, np. `.local` |
| `PGADMIN_DEFAULT_PASSWORD` | **brak, wymagane** | `pgadmin-wdpai` | Hasło do pgAdmin, co najmniej 6 znaków |
| `PGADMIN_PORT` | `5050` | `pgadmin-wdpai` | Port hosta panelu pgAdmin |

PostgreSQL odczytuje `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD` tylko przy tworzeniu bazy. Hasło zmienisz później bez utraty danych (patrz [Zmiana hasła bazy](docs/konfiguracja.md#zmiana-hasła-bazy)). Zmiana nazwy bazy albo użytkownika wymaga odtworzenia wolumenu `pg-data`.

Pliki Compose dla środowiska lokalnego i produkcji, ochronę haseł i zmianę hasła bazy opisuje [docs/konfiguracja.md](docs/konfiguracja.md).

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

Aplikacja działa na bazie z Dockera. Ta baza ma dokładnie te same dane co import eksportu, co potwierdza skrypt z sekcji [Sprawdzenie eksportu](docs/baza-danych.md#sprawdzenie-eksportu). Żeby wrócić do czystych danych demo, odtwórz bazę: `docker compose down -v`, a potem `docker compose up -d`. To polecenie usuwa wszystkie dane z lokalnej bazy i przesłane zdjęcia.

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

Bezpieczeństwo danych demonstracyjnych i skrypt sprawdzający zgodność eksportu z migracjami opisuje [docs/baza-danych.md](docs/baza-danych.md#dane-demonstracyjne-i-eksport).

## Testy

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

Testowane obszary: reguły spotów i moderacji, logowanie i limit prób, routing i walidacja żądań, adresy powrotu, przesyłanie zdjęć, zadanie cykliczne, wysyłka e-maili, konfiguracja i sekrety, modele, tłumaczenia oraz zabezpieczenia widoków. Tabelę przypadków poprawnych i błędnych dla każdej klasy, izolację testów i sposób dodawania nowych opisuje [docs/testy.md](docs/testy.md).

### Kontrola jakości kodu

```bash
docker compose exec php php bin/check-code-style.php     # długość linii i funkcji, białe znaki
docker compose exec php php bin/check-duplicates.php     # powtórzenia kodu
docker compose exec php php bin/check-translations.php   # kompletność katalogów tłumaczeń, brak tekstów na sztywno
docker run --rm -v "${PWD}:/code" -w /code ghcr.io/php-cs-fixer/php-cs-fixer:3.95-php8.3 check   # formatowanie PSR-12
bash bin/check-database-export.sh                         # zgodność eksportu bazy z migracjami
```

Zasady, których pilnują skrypty, opisują [docs/jakosc-kodu.md](docs/jakosc-kodu.md) (styl, formatowanie i powtórzenia), [docs/tlumaczenia.md](docs/tlumaczenia.md#kontrola-tłumaczeń) i [docs/baza-danych.md](docs/baza-danych.md#sprawdzenie-eksportu).

## Raport WCAG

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

Lighthouse wymienia też 10 punktów do ręcznego sprawdzenia, m.in. obsługę klawiaturą, logiczną kolejność fokusu, brak pułapek fokusu i punkty orientacyjne (landmarks). Sprawdzają je własne testy opisane w [Weryfikacji dostępności](docs/dostepnosc.md#weryfikacja-dostępności). Strona błędu 404 nie ma wyniku, bo Lighthouse nie mierzy stron zwracających kod błędu HTTP. Ją też sprawdzają własne testy.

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

Pozostałe wymagania WCAG (obsługa klawiaturą, widoczny fokus, alternatywy obrazów, etykiety formularzy, kontrast), znane ograniczenia i własne testy opisuje [docs/dostepnosc.md](docs/dostepnosc.md).

## Security Bingo

Wszystkie 25 pól karty Security Bingo jest zaznaczonych. Kolumna „Sprawdzenie” opisuje, co zweryfikował automatyczny test na działającej aplikacji (sekcja [Weryfikacja Security Bingo](docs/bezpieczenstwo.md#weryfikacja-security-bingo)).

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
| C4 | Sprawdzenie, czy e-mail jest już w bazie | Unikalny indeks `LOWER(email)`. Zajęty adres daje tę samą odpowiedź co rejestracja, a właściciel adresu dostaje e-mail o próbie ([opis](docs/bezpieczenstwo.md#rejestracja-bez-ujawniania-kont)) | [SecurityController::register()](src/Controller/SecurityController.php#L253), [MailService::sendAccountExistsEmail()](src/Service/MailService.php#L46) | Ten sam status, `Location` i treść. Konto nie powstaje. E-mail do właściciela w Mailpit. Mediana czasu zajęty/nowy: 0,87 i 1,31 w dwóch przebiegach (po 4 próby, w granicach szumu) |
| D4 | Escapowanie danych w widokach (XSS) | `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` w każdym widoku, `textContent` w JavaScripcie. Do tego Content-Security-Policy z nonce | [spot-card.html.php](public/views/partials/spot-card.html.php), [site-header.js](public/js/site-header.js#L32), [ContentSecurityPolicy](src/ContentSecurityPolicy.php#L33) | Nazwa `<script>alert("xss")</script>` wyświetla się jako tekst. Żadna z 17 stron nie zgłasza naruszeń CSP, a wstrzyknięty skrypt jest blokowany |
| E4 | Brak stack trace w produkcji | `display_errors = Off`, `ErrorHandler` pokazuje stronę 500, szczegóły trafiają do logu. `expose_php = Off` i `server_tokens off` ukrywają wersje | [docker/php/Dockerfile](docker/php/Dockerfile), [ErrorHandler](src/ErrorHandler.php#L24) | Strona 404 bez śladu stosu i ścieżek. Brak `X-Powered-By`, nagłówek `Server: nginx` bez wersji |
| A5 | Sensowne kody HTTP | 400, 401, 403, 404, 405, 409, 429 (tabela kodów w sekcji [Routing / endpointy](#routing--endpointy)) | [AppController](src/Controller/AppController.php#L121) | Każdy kod sprawdzony na prawdziwej trasie |
| B5 | Hasło nie trafia do widoków | Po błędzie formularz zwraca nazwę i e-mail, nigdy hasło. Hash jest tylko w `UserCredentials` używanym przy logowaniu | [SecurityController](src/Controller/SecurityController.php#L60) | Hasło z nieudanego logowania i rejestracji nie występuje w odpowiedzi |
| C5 | Z bazy tylko minimalne dane o użytkowniku | Logowanie pobiera `id` i `password_hash`, pozostałe zapytania pobierają konto bez hasha. Nigdzie nie ma `SELECT *` | [UserRepository::findById()](src/Repository/UserRepository.php#L39) | `password_hash` pobiera tylko zapytanie logowania |
| D5 | Poprawne wylogowanie | Czyszczenie danych sesji, wygaszenie ciasteczka, `session_destroy()` (szczegóły w [Wylogowaniu](docs/logowanie-i-role.md#wylogowanie)) | [UserSession::logout()](src/Service/UserSession.php#L109) | Po wylogowaniu stary identyfikator daje 401 |
| E5 | Log nieudanych logowań (bez haseł) | Wpis w logu PHP przy każdej nieudanej i zablokowanej próbie: identyfikator w cudzysłowie (znaki sterujące zakodowane) i adres IP | [LoginThrottle::recordFailure()](src/Service/LoginThrottle.php#L60) | Wpisy obecne, bez hasła. Znak nowej linii w identyfikatorze nie tworzy fałszywego wpisu |

Wybrane zabezpieczenia (HTTPS, limit prób logowania, nagłówki i Content-Security-Policy, przesyłanie zdjęć, autoryzacja), świadomie pominięte elementy i automatyczną weryfikację opisuje [docs/bezpieczenstwo.md](docs/bezpieczenstwo.md). Logowanie, sesję, role i uprawnienia opisuje [docs/logowanie-i-role.md](docs/logowanie-i-role.md).

## Zadanie CRON i wysyłka e-mail

### Zadanie cykliczne (CRON)

Codziennie o 03:30 UTC usługa `scheduler` uruchamia [bin/cleanup.php](bin/cleanup.php). Skrypt usuwa dane, których aplikacja już nie potrzebuje. Wynik każdego uruchomienia trafia do tabeli `maintenance_runs` i do logu kontenera. Zadanie można bezpiecznie powtórzyć: ponowne uruchomienie usuwa tylko to, co nadal spełnia warunki, a dwa uruchomienia naraz są niemożliwe.

#### Co zadanie czyści i dlaczego

| Dane | Skąd się biorą | Dlaczego je usuwać | Warunek usunięcia |
|---|---|---|---|
| Pliki zdjęć bez odwołania w bazie (`public/uploads/spots`, `public/uploads/avatars`) | Zdjęcie trafia na dysk przed zapisem rekordu. Plik bez rekordu zostaje, gdy żądanie zostanie przerwane albo zapis w bazie się nie uda. Zostaje też po usunięciu spotu albo zmianie awatara, gdy pliku nie dało się skasować (aplikacja zapisuje wtedy tylko wpis w logu). Do 12 grudnia 2026 zostawał po każdej zmianie awatara | Zajmują miejsce w wolumenie `uploads`, a nikt ich już nie zobaczy | Nazwa nadana przez aplikację: `spot_` albo `avatar_`, identyfikator i `.jpg`, `.jpeg` lub `.png`. Identyfikator to 32 znaki szesnastkowe albo starszy format `uniqid()`, np. `spot_6af1b5fb4ee4e5.14720217.jpg`, używany do 3 grudnia 2026. Plik jest starszy niż doba. Ścieżki nie ma w `spots.image_path`, `spot_images.image_path` ani `users.avatar_path` |
| Nieudane próby logowania (`login_attempts`) | Każda nieudana próba logowania ([limit prób](docs/bezpieczenstwo.md#limit-prób-logowania-i-dziennik)) | Limit sprawdza tylko ostatnie 15 minut. Starsze wiersze to niepotrzebne dane osobowe (adres IP, wpisany identyfikator), a zasada minimalizacji danych każe je usuwać | Starsze niż doba |
| Historia uruchomień (`maintenance_runs`) | To zadanie, przy każdym uruchomieniu | Tabela nie rośnie bez końca, a 90 dni wystarcza do wglądu w wyniki | Zakończone uruchomienia starsze niż 90 dni |

#### Harmonogram

- **Kiedy.** Domyślnie `30 3 * * *`, czyli codziennie o 03:30 UTC (04:30 zimą i 05:30 latem w Polsce), w porze najmniejszego ruchu. Kontener nie ma ustawionej strefy czasowej, więc harmonogram jest w UTC.
- **Dlaczego raz dziennie.** Pliki i próby logowania mają dobowy próg, więc częstsze uruchomienia nie usunęłyby niczego więcej. Pominięte uruchomienie (np. wyłączony komputer) też niczego nie psuje: następne usunie zaległe dane.
- **Zmiana.** Ustaw `CLEANUP_SCHEDULE` w `.env` (5 pól crona: minuta, godzina, dzień miesiąca, miesiąc, dzień tygodnia), np. `CLEANUP_SCHEDULE="0 */6 * * *"` (co 6 godzin), i uruchom `docker compose up -d scheduler`. Harmonogram z inną liczbą pól zatrzymuje kontener z komunikatem błędu, zamiast cicho nie uruchamiać zadania.

#### Polecenie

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

#### Jak przetestować

Polecenia działają w PowerShell i w bashu. Na świeżym środowisku katalog uploadów jest pusty, bo zdjęcia demo leżą w `public/images/demo/`.

1. **Usługa działa.** `docker compose ps scheduler` pokazuje stan `running`, a `docker compose logs scheduler` wiersz `[scheduler] cleanup: harmonogram "30 3 * * *" (UTC)`.
2. **Plik testowy.** Utwórz plik bez odwołania w bazie z datą 1 stycznia 2025, czyli starszy niż doba:
   ```bash
   docker compose exec -u www-data php touch -d @1735689600 /app/public/uploads/spots/spot_abababababababababababababababab.jpg
   ```
3. **Podgląd.** `docker compose exec php php bin/cleanup.php --dry-run` wypisuje `cleanup would_delete /uploads/spots/spot_abab…jpg` i podsumowanie ze `status=dry_run`. Plik nadal istnieje.
4. **Czyszczenie.** `docker compose exec -u www-data php php bin/cleanup.php` wypisuje `cleanup deleted …` i `status=succeeded … orphan_files=1`.
5. **Ponowienie.** To samo polecenie jeszcze raz daje `orphan_files=0`, a w tabeli pojawia się drugi wiersz `succeeded` (zapytanie z sekcji [Wynik i log](docs/cron.md#wynik-i-log)).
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

Uruchamianie zadania w kontenerze, wynik i log, bezpieczne ponowienie oraz weryfikację opisuje [docs/cron.md](docs/cron.md).

### Wysyłka e-maili (SMTP)

Po rejestracji aplikacja wysyła e-mail przez [PHPMailer](https://github.com/PHPMailer/PHPMailer) 7.5. Dane serwera pocztowego pochodzą ze zmiennych środowiskowych. Lokalnie serwerem jest Mailpit: wiadomości nie wychodzą do internetu, a przeczytasz je w przeglądarce pod adresem http://localhost:8025. Awaria poczty nie blokuje rejestracji.

#### Jakie wiadomości są wysyłane

| Wiadomość | Kiedy | Po co |
|---|---|---|
| Powitalna | Po założeniu konta | Potwierdza, że konto działa, przypomina, czym się zalogować, i prowadzi przyciskiem do strony logowania |
| O próbie rejestracji | Ktoś próbuje założyć konto na adres, który już ma konto | Ostrzega właściciela adresu. Strona tego nie pokazuje, żeby [nie ujawniać kont](docs/bezpieczenstwo.md#rejestracja-bez-ujawniania-kont) |

Każda wiadomość ma wersję HTML i tekstową oraz język interfejsu osoby, która wypełniła formularz (polski albo angielski). Teksty są w katalogach `translations/`, a wygląd w szablonie [message.html.php](public/views/emails/message.html.php).

#### Jak przetestować e-maile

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

Budowę wysyłki, konfigurację zewnętrznego serwera SMTP, obsługę błędów i weryfikację opisuje [docs/poczta.md](docs/poczta.md).

## Deploy

**Adres publiczny:** brak. Aplikacja nie jest teraz wdrożona. Instrukcja wdrożenia jest w [docs/deploy.md](docs/deploy.md). Wdrożenie używa tych samych obrazów Dockera co środowisko lokalne i konfiguracji produkcyjnej z [docker-compose.prod.yaml](docker-compose.prod.yaml), więc nie wymaga zmian w kodzie.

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

Przebieg wdrożenia:

1. Maszyna wirtualna z Linuksem i Dockerem (np. z Azure for Students albo dowolny VPS) i domena wskazująca na jej adres.
2. Kod z gałęzi `main` w `/opt/spotscout`. Hasła w pliku `/etc/spotscout/secrets.env` poza katalogiem projektu, z hasłem bazy wylosowanym przy instalacji.
3. Certyfikat HTTPS z Let's Encrypt (certbot) i jego cotygodniowe odnawianie.
4. Start aplikacji z konfiguracją produkcyjną i utworzenie pierwszego konta administratora.
5. Aktualizacja do nowej wersji (`git pull` i ponowny start) oraz kopia zapasowa bazy i zdjęć.

Wszystkie kroki wykonałem na czystym, symulowanym serwerze (patrz [Sprawdzenie instrukcji](docs/deploy.md#sprawdzenie-instrukcji)).

## Dokumentacja szczegółowa

| Plik | Zawartość |
|---|---|
| [docs/architektura.md](docs/architektura.md) | Obiektowość i interfejsy, struktura katalogów, szablony widoków i HTML, PHP w projekcie |
| [docs/frontend.md](docs/frontend.md) | JavaScript (moduły, zdarzenia, DOM, walidacja w przeglądarce) i Fetch API |
| [docs/wyglad.md](docs/wyglad.md) | Design (tokeny CSS, paleta, typografia, komponenty), responsywność, motyw jasny i ciemny |
| [docs/dostepnosc.md](docs/dostepnosc.md) | Spełnienie wymagań WCAG 2.2 AA, znane ograniczenia i testy dostępności |
| [docs/baza-danych.md](docs/baza-danych.md) | PostgreSQL w aplikacji, model danych i normalizacja, ograniczenia, widok, wyzwalacz i transakcje, akcje na referencjach, eksport bazy |
| [docs/docker.md](docs/docker.md) | Sieć kontenerów, wolumeny, inicjalizacja bazy i migracje, pgAdmin, rozwiązywanie problemów |
| [docs/konfiguracja.md](docs/konfiguracja.md) | Konfiguracja lokalna i produkcyjna, sekrety, zmiana hasła bazy |
| [docs/logowanie-i-role.md](docs/logowanie-i-role.md) | Logowanie, sesja, wylogowanie, role, uprawnienia, pierwsze konto administratora |
| [docs/bezpieczenstwo.md](docs/bezpieczenstwo.md) | Zabezpieczenia z Security Bingo, przesyłanie zdjęć |
| [docs/tlumaczenia.md](docs/tlumaczenia.md) | Tłumaczenia PL i EN, przełącznik języka, kontrola katalogów |
| [docs/jakosc-kodu.md](docs/jakosc-kodu.md) | Brak replikacji kodu, czystość i przejrzystość kodu |
| [docs/testy.md](docs/testy.md) | Zakres testów jednostkowych, izolacja, dodawanie testów |
| [docs/cron.md](docs/cron.md) | Zadanie cykliczne: działanie, wynik i log, ponowienie |
| [docs/poczta.md](docs/poczta.md) | Wysyłka e-maili: budowa, konfiguracja SMTP, obsługa błędów |
| [docs/deploy.md](docs/deploy.md) | Wdrożenie na serwer krok po kroku, aktualizacja, kopia zapasowa |
| [docs/git.md](docs/git.md) | Praca z Gitem: gałęzie, commity, Pull Requesty |
