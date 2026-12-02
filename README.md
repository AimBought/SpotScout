# SpotScout

SpotScout to platforma dla fotografów i filmowców do odkrywania i udostępniania lokacji zdjęciowych. Użytkownicy dodają miejsca na mapie razem ze zdjęciami i kategoriami, a moderatorzy weryfikują je przed publikacją.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona startowa | Krótki opis funkcji |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (PHP-FPM) |
| Baza danych | PostgreSQL 16 |
| Serwer HTTP | Nginx |
| Poczta (lokalnie) | Mailpit |
| Konteneryzacja | Docker Compose |

## Uruchomienie przez Docker

### Wymagania

- Docker z wtyczką Compose v2 (polecenie `docker compose`): Docker Desktop na Windows i macOS albo Docker Engine na Linuksie.
- Git.
- Wolne porty `8080`, `5433`, `8025` i `5050`. Każdy z nich można zmienić w `.env` (patrz [Zmienne środowiskowe](#zmienne-środowiskowe)).

### Szybki start

```bash
git clone https://github.com/AimBought/wdpai-project.git
cd wdpai-project
cp .env.example .env
docker compose up --build -d
```

W Windows PowerShell zamiast `cp` użyj `Copy-Item .env.example .env`.

Pierwsze uruchomienie buduje obrazy i tworzy bazę, co może potrwać kilka minut. Stan kontenerów sprawdzisz poleceniem `docker compose ps`. Usługa `db` powinna mieć stan `healthy`, a pozostałe `running`.

| Co | Adres |
|---|---|
| Aplikacja | http://localhost:8080 |
| Mailpit (podgląd wysłanych e-maili) | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |
| PostgreSQL z hosta (np. DBeaver) | `localhost:5433` |

### Usługi i porty

| Usługa | Obraz | Port hosta → kontenera | Rola |
|---|---|---|---|
| `server` | `nginx:1.31.10-alpine3.24` ([docker/nginx](docker/nginx)) | `8080 → 80` | Serwer HTTP. Wydaje pliki statyczne z `public/`, a żądania PHP przekazuje do `php:9000` |
| `php` | `php:8.3.37-fpm-alpine3.24` ([docker/php](docker/php)) | brak (port `9000` tylko w sieci Dockera) | Aplikacja (PHP-FPM, `pdo_pgsql`, Composer) |
| `db` | `postgres:16.16-alpine3.24` ([docker/db](docker/db)) | `5433 → 5432` | Baza danych PostgreSQL |
| `mailpit` | `axllent/mailpit:v1.34.0` | `8025 → 8025` (SMTP `1025` tylko w sieci Dockera) | Testowy serwer SMTP ze skrzynką WWW |
| `pgadmin-wdpai` | `dpage/pgadmin4:9.19.0` | `5050 → 80` | Panel administracyjny bazy |

Wszystkie usługi należą do sieci `pg-network` i łączą się po nazwach usług, a nie przez `localhost`:

```mermaid
flowchart LR
    browser([Przeglądarka]) -->|"localhost:8080"| server
    subgraph pg-network
        server["server<br/>nginx"] -->|"php:9000 (FastCGI)"| php["php<br/>PHP-FPM 8.3"]
        php -->|"db:5432"| db[("db<br/>PostgreSQL 16")]
        php -->|"mailpit:1025 (SMTP)"| mailpit["mailpit"]
        pgadmin["pgadmin-wdpai"] -->|"db:5432"| db
    end
```

Kod aplikacji jest podmontowany z katalogu projektu (`.:/app`), więc zmiany w plikach PHP, widokach, CSS i JS widać od razu, bez przebudowy obrazu.

### Wolumeny i trwałość danych

| Wolumen | Gdzie jest montowany | Zawartość |
|---|---|---|
| `pg-data` | `db:/var/lib/postgresql/data` | Dane PostgreSQL |
| `uploads` | `php:/app/public/uploads` (zapis), `server:/app/public/uploads` (odczyt) | Zdjęcia spotów (`spots/`) i awatary (`avatars/`) |
| `php-vendor` | `php:/app/vendor` | Autoloader Composera wygenerowany podczas budowania obrazu |

Przy każdym starcie kontener `php` tworzy katalogi `uploads/spots` i `uploads/avatars` i ustawia ich właściciela na `www-data`. Dzięki temu upload działa także na Linuksie, gdzie podmontowane pliki projektu należą do użytkownika hosta.

- `docker compose down` zatrzymuje i usuwa kontenery, ale **dane zostają** w wolumenach.
- `docker compose down -v` usuwa także wolumeny, czyli **bazę i wszystkie przesłane zdjęcia**. Używaj go tylko wtedy, gdy chcesz zacząć od zera.

### Inicjalizacja bazy danych

Przy pierwszym uruchomieniu, gdy wolumen `pg-data` jest pusty, PostgreSQL wykonuje w kolejności alfabetycznej pliki z katalogu [database/](database):

- migracje `01-…` – `16-…`, które tworzą schemat;
- `test-spots-50.sql`, który dodaje 50 przykładowych spotów.

Przy kolejnych startach skrypty nie są wykonywane ponownie. Aby odtworzyć bazę od zera, uruchom `docker compose down -v`, a potem `docker compose up -d`.

### Połączenie pgAdmin z bazą

1. Otwórz http://localhost:5050 i zaloguj się danymi z `PGADMIN_DEFAULT_EMAIL` i `PGADMIN_DEFAULT_PASSWORD`.
2. Dodaj serwer (*Register → Server*). Na karcie *Connection* wpisz host `db`, port `5432`, a jako bazę, użytkownika i hasło wartości `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD`.

pgAdmin działa wewnątrz sieci Dockera, dlatego łączy się z `db:5432`, a nie z `localhost:5433`.

### Przydatne polecenia

```bash
docker compose ps                                      # stan kontenerów
docker compose logs -f php                             # logi PHP (tu trafiają błędy aplikacji)
docker compose exec db psql -U wdpai_user -d wdpai_db  # konsola SQL
docker compose exec php composer dump-autoload         # po dodaniu nowej klasy lub przestrzeni nazw
docker compose down                                    # zatrzymanie (dane zostają)
```

### Rozwiązywanie problemów

- **`port is already allocated`.** Port jest zajęty przez inny program. Zmień `APP_PORT`, `POSTGRES_PORT`, `MAILPIT_PORT` lub `PGADMIN_PORT` w `.env` i uruchom ponownie `docker compose up -d`.
- **Zmiany w `composer.json` nie działają.** Katalog `vendor` leży w wolumenie `php-vendor`, który nie odświeża się przy przebudowie obrazu. Uruchom `docker compose exec php composer dump-autoload`.
- **pgAdmin nie odpowiada zaraz po starcie.** Przy pierwszym uruchomieniu inicjalizuje się 1–2 minuty, mimo że kontener ma już stan `running`.
- **Kontener pgAdmin kończy pracę z błędem `does not appear to be a valid email address`.** Ustaw w `PGADMIN_DEFAULT_EMAIL` zwykły adres, np. `admin@example.com`.
- **Zmiany w `database/` nie są widoczne.** Skrypty inicjalizacyjne działają tylko na pustej bazie (patrz [Inicjalizacja bazy danych](#inicjalizacja-bazy-danych)).

## Zmienne środowiskowe

Konfiguracja znajduje się w pliku `.env`, który tworzysz z szablonu `.env.example`. Plik `.env` nie trafia do repozytorium. Każda zmienna ma też wartość domyślną w `docker-compose.yaml`, więc projekt uruchomi się nawet bez `.env`. Wartości z `.env.example` służą wyłącznie do lokalnego developmentu.

| Zmienna | Domyślnie | Usługa | Opis |
|---|---|---|---|
| `APP_PORT` | `8080` | `server` | Port hosta, pod którym działa aplikacja |
| `POSTGRES_PORT` | `5433` | `db` | Port hosta do połączeń z bazą spoza Dockera |
| `POSTGRES_HOST` | `db` | `php` | Nazwa usługi bazy w sieci Dockera |
| `POSTGRES_INTERNAL_PORT` | `5432` | `php` | Port bazy w sieci Dockera |
| `POSTGRES_DB` | `wdpai_db` | `db`, `php` | Nazwa bazy danych |
| `POSTGRES_USER` | `wdpai_user` | `db`, `php` | Użytkownik bazy danych |
| `POSTGRES_PASSWORD` | `wdpai_password` | `db`, `php` | Hasło do bazy danych |
| `MAILPIT_PORT` | `8025` | `mailpit` | Port hosta panelu WWW Mailpit |
| `PGADMIN_DEFAULT_EMAIL` | `admin@example.com` | `pgadmin-wdpai` | Login do pgAdmin. Musi być poprawnym adresem e-mail; pgAdmin odrzuca domeny specjalne, np. `.local` |
| `PGADMIN_DEFAULT_PASSWORD` | `spotscout_local_admin` | `pgadmin-wdpai` | Hasło do pgAdmin |
| `PGADMIN_PORT` | `5050` | `pgadmin-wdpai` | Port hosta panelu pgAdmin |

Zmienne `POSTGRES_DB`, `POSTGRES_USER` i `POSTGRES_PASSWORD` są odczytywane tylko przy tworzeniu bazy. Zmiana po pierwszym uruchomieniu wymaga odtworzenia wolumenu `pg-data`.

## Pierwsze konto administratora

Nowe konta otrzymują rolę `user`. Aby utworzyć pierwszego administratora:

1. Uruchom aplikację i zarejestruj konto pod adresem http://localhost:8080/register.
2. W katalogu projektu uruchom polecenie, podając adres e-mail zarejestrowanego konta:

   ```bash
   docker compose exec php php bin/promote-first-admin.php admin@example.com
   ```

3. Zaloguj się na to konto. Panel administratora będzie dostępny w profilu.
4. W panelu administratora możesz nadawać pozostałym kontom role `user`, `moderator` i `admin`.

Polecenie działa tylko w CLI i tylko wtedy, gdy w bazie nie ma jeszcze administratora. Wymaga istniejącego konta. Nie tworzy użytkownika ani nie ustawia hasła. Jeśli administrator już istnieje, kolejne konta można awansować z panelu administratora.

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Imię i nazwisko — zakres odpowiedzialności
