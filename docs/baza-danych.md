# Baza danych

[← README](../README.md) · Diagram ERD zawiera sekcja [Diagram ERD bazy danych](../README.md#diagram-erd-bazy-danych) w README.

- [Baza danych PostgreSQL](#baza-danych-postgresql)
- [Model danych i normalizacja](#model-danych-i-normalizacja)
- [Ograniczenia CHECK i UNIQUE](#ograniczenia-check-i-unique)
- [Widoki, wyzwalacze, funkcje i transakcje](#widoki-wyzwalacze-funkcje-i-transakcje)
- [Akcje na referencjach](#akcje-na-referencjach)
- [Dane demonstracyjne i eksport](#dane-demonstracyjne-i-eksport)

## Baza danych PostgreSQL

Wszystkie dane aplikacji są w PostgreSQL 16 (usługa `db`). SQL występuje wyłącznie w repozytoriach w [src/Repository/](../src/Repository).

### Konfiguracja połączenia

Dane połączenia nie są zapisane w kodzie. Trafiają z pliku `.env` do PDO w czterech krokach:

1. Plik `.env` ustawia `POSTGRES_HOST`, `POSTGRES_INTERNAL_PORT`, `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD`. Wzór jest w [.env.example](../.env.example), a sam `.env` nie trafia do repozytorium.
2. Docker Compose przekazuje te wartości kontenerom `db`, `php` i `scheduler`. Na produkcji hasło trafia do nich jako plik (patrz [Konfiguracja i sekrety](konfiguracja.md)).
3. [config.php](../config.php) czyta je przez klasę [Environment](../src/Environment.php). Nie ma tam wartości domyślnych. Brak zmiennej albo hasła kończy się błędem z jej nazwą, a nieprawidłowy port błędem walidacji.
4. [public/index.php](../public/index.php) przekazuje ustawienia do konstruktora [Database](../src/Database.php), który otwiera połączenie PDO.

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
- Mapowanie powtarzające się w kilku zapytaniach jest w jednym miejscu: `mapRowToSpot()`, `mapRowToImageContribution()` i `mapRowToRemovedImage()` w [SpotRepository.php](../src/Repository/SpotRepository.php).
- Modele są niemutowalne: pola ustawia konstruktor, a odczyt odbywa się przez gettery.
- Dane nowego spotu trafiają do repozytorium jako [SpotInputDTO](../src/DTO/SpotInputDTO.php), a nie jako tablica `$_POST`.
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
| Logowanie | [UserRepository::findCredentialsByEmailOrName()](../src/Repository/UserRepository.php#L21) | `SELECT id, password_hash FROM users WHERE LOWER(email) = LOWER(:email) OR LOWER(name) = LOWER(:name) …` |
| Lista spotów w Explore | [SpotRepository::findAll()](../src/Repository/SpotRepository.php#L35) | `SELECT s.* FROM spot_overview s WHERE s.status = 'approved' ORDER BY s.id` (widok dodaje autora, kategorie, liczbę głosów i zdjęcie kafelka) |
| Dodanie spotu | [SpotRepository::save()](../src/Repository/SpotRepository.php#L177) | Transakcja: `INSERT INTO spots (…) VALUES (:title, …) RETURNING id`, potem zapis kategorii |
| Upvote | [SpotRepository::toggleUpvote()](../src/Repository/SpotRepository.php#L132) | Transakcja: `SELECT … FOR UPDATE`, `DELETE FROM spot_upvotes …`, a gdy głosu nie było: `INSERT … ON CONFLICT DO NOTHING` |
| Akceptacja spotu przez moderatora | [SpotRepository::approve()](../src/Repository/SpotRepository.php#L298) | `UPDATE spots SET status = 'approved', rejection_reason = NULL WHERE id = :id AND status = 'pending'` (datę zmiany ustawia wyzwalacz) |
| Akceptacja zdjęcia | [SpotRepository::moderateImageContribution()](../src/Repository/SpotRepository.php#L278) | `WITH updated AS (UPDATE spot_images SET status = :status … RETURNING …) SELECT … FROM updated si JOIN spots s …` |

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
- ustawienie `ATTR_EMULATE_PREPARES => false` w [Database.php](../src/Database.php), dzięki któremu wartości idą do bazy osobno;
- metodę `mapRowTo…()`, która zamienia wiersz z bazy na model.

#### Po demo

Ustaw w `.env` z powrotem `POSTGRES_LOG_STATEMENT=none` i uruchom `docker compose up -d db`. Podgląd logu zamkniesz klawiszami `Ctrl+C`.

#### Gdy podgląd nie działa

- **W logu nie ma zapytań.** Zmiana w `.env` działa dopiero po `docker compose up -d db`. Sprawdź wartość poleceniem `SHOW log_statement` z przygotowania.
- **Kontener `db` nie startuje po zmianie.** Dozwolone wartości to `none`, `ddl`, `mod` i `all`. Przyczynę pokaże `docker compose logs db`.
- **Podgląd pokazuje stare wpisy.** Uruchom go z `--tail 0`, wtedy widać tylko zapytania wykonane od tej chwili.

## Model danych i normalizacja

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
- **1NF.** Każda kolumna przechowuje jedną wartość. Listy, czyli kategorie spotu i zdjęcia wskazane w zgłoszeniu, są osobnymi tabelami. Wcześniejsze kolumny z listami, `spots.category` i `reports.proposed_photo_keys`, usunęły migracje 17 i 21. Wynik zadania `maintenance_runs.result` (obiekt JSON, np. z listą usuniętych plików) to zapis do wglądu, jak wpis w logu: aplikacja czyta go w całości i nie wyszukuje ani nie łączy po jego elementach. Tak samo parametry powiadomienia `notifications.message_params` (np. tytuł spotu i powód decyzji) są odczytywane w całości, żeby złożyć tekst w języku czytającego.
- **2NF.** Tabele z kluczem złożonym (`spot_categories`, `spot_bookmarks`, `spot_upvotes`) poza kluczem mają najwyżej datę dodania. Ta data zależy od całej pary, czyli od tego, kiedy dany użytkownik zapisał dany spot. Żadna kolumna nie zależy tylko od części klucza.
- **3NF.** Kolumny zależą wyłącznie od klucza swojej tabeli. Nazwa autora, tytuł spotu i nazwa kategorii są pobierane przez `JOIN`, a nie kopiowane. Liczba głosów jest liczona w zapytaniu (`COUNT(*)` z `spot_upvotes`), a nie zapisywana w `spots`, więc nie może się rozjechać z faktycznymi głosami.

**Świadome decyzje projektowe:**
- **Zdjęcie główne w `spots.image_path`, galeria w `spot_images`.** Zdjęcie główne jest obowiązkową częścią zgłoszenia spotu i przechodzi moderację razem z nim. Zdjęcia galerii mają własnego autora i osobną moderację. Każde zdjęcie jest zapisane dokładnie w jednym miejscu, więc dane nie są dublowane.
- **Powiadomienie jako klucz tekstu i parametry.** `notifications` przechowuje klucz z katalogu tłumaczeń (`message_key`) i parametry (`message_params`), a zdanie powstaje przy wyświetleniu w języku czytającego (patrz [Powiadomienia w języku czytającego](tlumaczenia.md#powiadomienia-w-języku-czytającego)). Tytuł spotu w parametrach to zapis z chwili zdarzenia, podobnie jak w e-mailu. Gdy spot później zmieni nazwę, stare powiadomienie celowo pokazuje dawny tytuł, więc nie jest to anomalia aktualizacji.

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

## Ograniczenia CHECK i UNIQUE

**Ograniczenia CHECK i UNIQUE** pilnują poprawności danych także wtedy, gdy ktoś zapisuje je z pominięciem aplikacji (np. przez `psql`):
- dozwolone wartości: rola użytkownika, statusy spotu, zdjęcia i zgłoszenia, typ zgłoszenia;
- niepuste teksty: nazwa użytkownika, tytuł spotu, nazwa kategorii, opis zgłoszenia;
- powiadomienie: klucz tekstu w formacie `notification.nazwa`, a parametry zawsze jako obiekt JSON;
- długości zgodne z walidacją w aplikacji: bio do 500 znaków, opis spotu do 2000, powód odrzucenia do 1000, opis zgłoszenia do 2000;
- współrzędne spotu i proponowana lokalizacja: obie puste albo obie podane i w zakresie geograficznym;
- proponowaną lokalizację mają wyłącznie zgłoszenia typu `location`, a każde takie zgłoszenie ją ma;
- e-mail i nazwa użytkownika są unikalne bez względu na wielkość liter (indeksy na `LOWER(email)` i `LOWER(name)`), bo obie wartości służą jako login.

Działanie każdego ograniczenia sprawdzono w testach: odrzuca błędne dane i przyjmuje poprawne.

## Widoki, wyzwalacze, funkcje i transakcje

Baza ma widok, funkcję PL/pgSQL i wyzwalacz utworzone przez migrację [23-spot-overview-and-updated-at-trigger.sql](../database/23-spot-overview-and-updated-at-trigger.sql). Te same obiekty są w [database-export.sql](../database-export.sql#L219). Repozytoria używają też transakcji. Każdy mechanizm rozwiązuje konkretny problem aplikacji:

| Mechanizm | Obiekt | Problem, który rozwiązuje | Gdzie działa |
|---|---|---|---|
| Widok | `spot_overview` | To samo zapytanie o spot (autor, kategorie, liczba głosów, zdjęcie kafelka) było skopiowane w 8 metodach i kopie się rozjechały: zapisane spoty na profilu pokazywały 0 głosów. | Explore, strona spotu, profil, zapisane spoty, profil publiczny, panel wyróżnionego spotu, kolejka moderacji, zgłoszenia |
| Funkcja PL/pgSQL | `set_updated_at()` | Datę zmiany spotu (`updated_at`) aplikacja wpisywała ręcznie w 7 zapytaniach `UPDATE`. Usunięcie zdjęcia głównego przez moderatora ją zmieniało, a przez autora już nie. | Wywołuje ją wyzwalacz |
| Wyzwalacz | `spots_set_updated_at` | Uruchamia funkcję przy każdej faktycznej zmianie spotu, także zrobionej poza aplikacją (psql, pgAdmin). | Każdy `UPDATE spots` |
| Wyzwalacz i funkcja (migracja 24) | `spots_delete_cover_report_photos`, `delete_cover_report_photos()` | Wskazanie zdjęcia głównego w zgłoszeniu nie ma klucza obcego, więc wyzwalacz usuwa je jak `ON DELETE CASCADE` (sekcja [Akcje na referencjach](#akcje-na-referencjach)). | Usunięcie albo zmiana zdjęcia głównego |
| Transakcje | 8 metod repozytoriów | Operacje złożone z kilku zapytań wykonują się w całości albo wcale. | Głos, dodanie i edycja spotu, dodanie zdjęć, zgłoszenie, role kont |

### Widok `spot_overview`

[Definicja w migracji 23](../database/23-spot-overview-and-updated-at-trigger.sql#L8). Widok zwraca kolumny tabeli `spots` i dokłada do nich:

| Kolumna | Skąd |
|---|---|
| `author_name`, `author_avatar_path` | `LEFT JOIN users`: spot może nie mieć autora |
| `categories` | `json_agg` nazw z `spot_categories` i `categories`, alfabetycznie; `[]`, gdy spot nie ma kategorii |
| `upvote_count` | `COUNT(*)` z `spot_upvotes` |
| `preview_image_path` | zdjęcie główne, a gdy go nie ma, najstarsze zatwierdzone zdjęcie z galerii |

Widok nie filtruje statusu, bo ten sam spot widzą różne osoby: Explore pokazuje tylko zatwierdzone, autor na profilu widzi wszystkie swoje, a moderator oczekujące. Warunki widoczności zostają w repozytorium:

| Metoda | Warunek dodany do widoku |
|---|---|
| [SpotRepository::findAll()](../src/Repository/SpotRepository.php#L35) | `status = 'approved'` |
| [find()](../src/Repository/SpotRepository.php#L40) | `id = :id`. O tym, czy oczekujący spot można pokazać, decyduje kontroler. |
| [findFeaturedSpot()](../src/Repository/SpotRepository.php#L45) | `status = 'approved'`, sortowanie po `upvote_count` |
| [findByUserId()](../src/Repository/SpotRepository.php#L54), [findApprovedByUserId()](../src/Repository/SpotRepository.php#L63) | autor, w drugiej metodzie tylko zatwierdzone |
| [findBookmarkedByUserId()](../src/Repository/SpotRepository.php#L73) | złączenie z `spot_bookmarks`, tylko zatwierdzone |
| [findPendingSpots()](../src/Repository/SpotRepository.php#L201), [findPendingImageContributionGroups()](../src/Repository/SpotRepository.php#L214) | kolejka moderacji: oczekujące spoty albo zdjęcia |
| [ReportRepository::findByStatus()](../src/Repository/ReportRepository.php#L102) | złączenie ze zgłoszeniami (tytuł, autor i kategorie spotu) |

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

Kategorie są w osobnej tabeli, więc ich zmiana nie zmienia wiersza spotu. [replaceSpotCategories()](../src/Repository/SpotRepository.php#L673) usuwa i dodaje tylko różnicę między starym a nowym zestawem kategorii i zwraca informację, czy coś się zmieniło. Tylko wtedy [touchSpot()](../src/Repository/SpotRepository.php#L704) zmienia wiersz spotu, a datę ustawia wyzwalacz.

Aplikacja nie wyświetla jeszcze daty zmiany. Wartość jest w bazie i w modelu `Spot` (`getUpdatedAt()`).

### Transakcje w repozytoriach

| Metoda | Zapytania w jednej transakcji | Co by się stało bez transakcji |
|---|---|---|
| [SpotRepository::save()](../src/Repository/SpotRepository.php#L177) | `INSERT INTO spots … RETURNING id`, zapis kategorii | Spot bez kategorii, gdy zapis kategorii się nie uda |
| [updateMetadata()](../src/Repository/SpotRepository.php#L454) | `UPDATE spots`, zapis kategorii | Nowy tytuł ze starymi kategoriami |
| [updateCategories()](../src/Repository/SpotRepository.php#L430) | `SELECT … FOR UPDATE`, zapis kategorii | Dwie równoczesne zmiany kategorii tego samego spotu mieszają się |
| [toggleUpvote()](../src/Repository/SpotRepository.php#L132) | `SELECT … FOR UPDATE`, `DELETE` albo `INSERT` w `spot_upvotes` | Podwójne kliknięcie mogłoby dodać i od razu usunąć głos w złej kolejności |
| [addImageContribution()](../src/Repository/SpotRepository.php#L246) | `SELECT … FOR UPDATE`, liczenie zdjęć, `INSERT INTO spot_images` | Dwa równoczesne żądania przekroczyłyby limit 5 własnych zdjęć |
| [ReportRepository::create()](../src/Repository/ReportRepository.php#L33) | `INSERT INTO reports`, `INSERT INTO report_photos` | Zgłoszenie zdjęcia bez wskazanych zdjęć |
| [UserRepository::promoteFirstAdminByEmail()](../src/Repository/UserRepository.php#L50) | `LOCK TABLE users`, liczenie administratorów, `UPDATE users` | Dwa równoczesne wywołania utworzyłyby dwóch „pierwszych” administratorów |
| [UserRepository::changeRoleAsAdmin()](../src/Repository/UserRepository.php#L139) | `SELECT … FOR UPDATE` obu kont, `UPDATE users` | Dwóch administratorów odbierających sobie nawzajem role zostawiłoby system bez administratora |

Schemat transakcji jest w jednym miejscu, w [Repository::transaction()](../src/Repository/Repository.php#L28): `beginTransaction()`, operacja przekazana jako funkcja, `commit()`, a przy wyjątku `rollBack()` i ponowne zgłoszenie wyjątku. Metody z tabeli przekazują do niej tylko swoje zapytania.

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

Baza ma 14 kluczy obcych. Każdy ma wybrane zachowanie przy usuwaniu wiersza, na który wskazuje (`ON DELETE`), i przy zmianie jego klucza (`ON UPDATE`). Zapytania aplikacji łączą powiązane tabele przez `JOIN`. Tabela `login_attempts` celowo nie ma klucza obcego (opis w [Limicie prób logowania i dzienniku](bezpieczenstwo.md#limit-prób-logowania-i-dziennik)).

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

**Zdjęcie główne w zgłoszeniu.** Zdjęcie główne nie jest wierszem `spot_images`, więc w `report_photos` wskazuje je `spot_image_id = NULL`. Żaden klucz obcy nie usunie takiego wskazania. Robi to wyzwalacz [spots_delete_cover_report_photos](../database/24-report-reference-actions.sql#L37) z funkcją [delete_cover_report_photos()](../database/24-report-reference-actions.sql#L21): gdy zdjęcie główne zostaje usunięte albo zmienione, usuwa jego wskazania w zgłoszeniach tego spotu, tak jak `ON DELETE CASCADE` dla zdjęć z galerii. Wcześniej zgłoszenie zdjęcia głównego i zdjęcia z galerii po usunięciu zdjęcia głównego przez autora kończyło się przy rozwiązaniu błędem 409.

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

- **Pliki zdjęć.** Kaskada usuwa wiersze, ale nie pliki na dysku. [SpotService::delete()](../src/Service/SpotService.php#L223) najpierw zbiera ścieżki zdjęć spotu ([findImagePaths()](../src/Repository/SpotRepository.php#L416)), potem usuwa spot (kaskada w bazie), a na końcu pliki. [LocalImageStorage::delete()](../src/Service/LocalImageStorage.php#L89) usuwa tylko pliki z katalogu `/uploads/`.
- **Usunięcie zgłoszonego spotu.** [deleteReportedSpot()](../src/Controller/ModerationController.php#L130) nie zmienia statusu zgłoszenia, bo zgłoszenie znika razem ze spotem. Wcześniejszy kod oznaczał je jako rozwiązane przed usunięciem. Przy nieudanym usunięciu zostawało „rozwiązane” zgłoszenie przy istniejącym spocie.
- **Zgłoszenie usuniętego konta.** Kolejka moderacji pokazuje je z podpisem „Użytkownik”. [rejectReport()](../src/Controller/ModerationController.php#L148) nie wysyła wtedy powiadomienia o odrzuceniu, bo nie ma odbiorcy.
- **Usuwanie konta.** Aplikacja nie ma tej funkcji. Akcje kluczy wskazujących `users` działają tylko przy ręcznym `DELETE FROM users`, np. przez administratora bazy. Takie usunięcie nie kasuje plików zdjęć z dysku. To ograniczenie do rozwiązania razem z funkcją usuwania konta.

### `JOIN` w zapytaniach

Zasada: `INNER JOIN` tam, gdzie klucz obcy z `NOT NULL` gwarantuje dopasowanie. `LEFT JOIN` tam, gdzie kolumna może być pusta (`SET NULL` albo spot bez autora). `INNER JOIN` w tych miejscach zgubiłby wiersze.

| Zapytanie | Złączenie | Dlaczego taki rodzaj |
|---|---|---|
| [Widok `spot_overview`](../database/23-spot-overview-and-updated-at-trigger.sql#L8) | `spots LEFT JOIN users`, w podzapytaniu `spot_categories JOIN categories` | Spot może nie mieć autora. Każde przypisanie kategorii ma kategorię (`NOT NULL`). |
| [findBookmarkedByUserId()](../src/Repository/SpotRepository.php#L73) | `spot_bookmarks JOIN spot_overview` | Zakładka zawsze wskazuje istniejący spot |
| [findPendingImageContribution()](../src/Repository/SpotRepository.php#L233), [moderateImageContribution()](../src/Repository/SpotRepository.php#L278), [findOwnUnpublishedImages()](../src/Repository/SpotRepository.php#L356) | `spot_images JOIN spots LEFT JOIN users` | Zdjęcie zawsze należy do spotu, ale autor zdjęcia może być pusty (`SET NULL`) |
| [findPendingImageContributionGroups()](../src/Repository/SpotRepository.php#L214) | `spot_overview JOIN spot_images LEFT JOIN users` | Jak wyżej, z danymi spotu z widoku |
| [findGalleryImages()](../src/Repository/SpotRepository.php#L331) | `spot_images LEFT JOIN users` | Galeria pokazuje też zdjęcia bez autora |
| [ReportRepository::findByStatus()](../src/Repository/ReportRepository.php#L102) | `reports JOIN spot_overview LEFT JOIN users` | Zgłoszenie zawsze ma spot. Zgłaszający może być pusty: przy `INNER JOIN` zgłoszenie usuniętego konta zniknęłoby z kolejki. |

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

## Dane demonstracyjne i eksport

Konta i zawartość danych demonstracyjnych oraz import eksportu opisuje sekcja [Import bazy i dane demonstracyjne](../README.md#import-bazy-i-dane-demonstracyjne) w README.

### Bezpieczeństwo danych

- Wszystkie dane są fikcyjne. Adresy e-mail należą do domeny `.example`, zarezerwowanej na przykłady (RFC 2606), więc nie trafią do żadnej prawdziwej skrzynki.
- Tabela `users` zawiera tylko hashe bcrypt jawnego hasła demo. Plik nie zawiera haseł do bazy, kluczy, tokenów ani wartości z `.env`.
- Ilustracje zostały przygotowane dla projektu, więc nie naruszają praw autorskich osób trzecich.
- W historii repozytorium żaden plik `.sql` nie zawierał adresu e-mail, hasha hasła ani danych kont.
- Konta demo mają publicznie znane hasło, dlatego służą wyłącznie do lokalnego uruchomienia i prezentacji. Konfiguracja produkcyjna ([docker-compose.prod.yaml](../docker-compose.prod.yaml)) ich nie ładuje. Utwórz wtedy administratora według sekcji [Pierwsze konto administratora](logowanie-i-role.md#pierwsze-konto-administratora).

### Sprawdzenie eksportu

Skrypt [bin/check-database-export.sh](../bin/check-database-export.sh) uruchamia tymczasowy kontener PostgreSQL z tego samego obrazu co usługa `db` i buduje w nim dwie bazy: z migracji i danych demo oraz z importu eksportu. Następnie porównuje je i sprawdza bezpieczeństwo pliku. Porównanie schematu obejmuje kolumny, ograniczenia, indeksy, komentarze oraz definicje widoków, funkcji i wyzwalaczy. Nie dotyka bazy z Docker Compose. Uruchomisz go w Git Bash, WSL, Linuksie albo macOS:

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
