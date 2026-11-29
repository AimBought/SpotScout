# Nazwa projektu

Jedno zdanie: jaki problem rozwiązujemy, dla kogo i w jaki sposób.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona startowa | Krótki opis funkcji |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 |
| Serwer HTTP | Nginx |
| Konteneryzacja | Docker Compose |

## Szybki start

```bash
docker compose up --build -d
```

Po sklonowaniu projektu przejdź do jego katalogu. Ustawienia domyślne pozwalają uruchomić lokalną wersję od razu. Jeśli chcesz użyć pliku konfiguracyjnego, skopiuj bezpieczny szablon zmiennych:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

W systemach macOS/Linux użyj `cp -n .env.example .env`. Wartości w szablonie służą wyłącznie do lokalnego developmentu. Compose ma ustawienia domyślne dla środowiska developerskiego, więc samo `docker compose up --build -d` działa również bez pliku `.env`.

Aplikacja: http://localhost:8080

Panel pgAdmin: http://localhost:5050

Mailpit: http://localhost:8025

PostgreSQL zapisuje dane w nazwanym wolumenie `pg-data`, a autoloader PHP w wolumenie `php-vendor`. Zwykłe `docker compose down` zachowuje dane. Nie używaj `docker compose down -v`, jeśli chcesz zachować bazę. Po pierwszym podłączeniu nowego wolumenu Postgres inicjalizuje pustą bazę; jeśli masz dane z wcześniejszego uruchomienia bez nazwanego wolumenu, zrób ich kopię i przenieś je przed przełączeniem.

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Imię i nazwisko — zakres odpowiedzialności
