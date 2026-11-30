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

## Pierwsze konto administratora

Nowe konta otrzymują rolę `user`. Aby utworzyć pierwszego administratora:

1. Uruchom aplikację i zarejestruj konto pod adresem http://localhost:8080/register.
2. W katalogu projektu uruchom polecenie, podając adres e-mail zarejestrowanego konta:

   ```bash
   docker compose exec php php bin/promote-first-admin.php admin@example.com
   ```

3. Zaloguj się na to konto. Panel administratora będzie dostępny w profilu.
4. W panelu administratora możesz nadawać pozostałym kontom role `user`, `moderator` i `admin`.

Polecenie działa tylko w CLI i tylko wtedy, gdy w bazie nie ma jeszcze administratora. Wymaga istniejącego konta; nie tworzy użytkownika ani nie ustawia hasła. Jeśli administrator już istnieje, kolejne konta można awansować z panelu administratora.

PostgreSQL zapisuje dane w nazwanym wolumenie `pg-data`, a autoloader PHP w wolumenie `php-vendor`. Zwykłe `docker compose down` zachowuje dane. Nie używaj `docker compose down -v`, jeśli chcesz zachować bazę. Po pierwszym podłączeniu nowego wolumenu Postgres inicjalizuje pustą bazę; jeśli masz dane z wcześniejszego uruchomienia bez nazwanego wolumenu, zrób ich kopię i przenieś je przed przełączeniem.

## Struktura projektu

Krótki opis najważniejszych katalogów.

## Zasady developmentu

- Branch dla każdej funkcji.
- Małe, logiczne commity.
- Sekrety wyłącznie w .env.

## Autorzy

- Imię i nazwisko — zakres odpowiedzialności
