# Konfiguracja i sekrety

[← README](../README.md) · Tabelę zmiennych środowiskowych zawiera sekcja [Zmienne środowiskowe](../README.md#zmienne-środowiskowe) w README.

Hasła nie są zapisane w kodzie ani w plikach Compose. Lokalnie podajesz je w pliku `.env`, którego Git nie śledzi. Na produkcji pochodzą ze środowiska wdrożenia albo z menedżera sekretów, a kontenery dostają je jako pliki.

- [Środowisko lokalne i produkcja](#środowisko-lokalne-i-produkcja)
- [Jak chronione są sekrety](#jak-chronione-są-sekrety)
- [Uruchomienie na produkcji](#uruchomienie-na-produkcji)
- [Zmiana hasła bazy](#zmiana-hasła-bazy)
- [Jak to sprawdzić](#jak-to-sprawdzić)
- [Weryfikacja konfiguracji](#weryfikacja-konfiguracji)
- [Ograniczenia konfiguracji](#ograniczenia-konfiguracji)

## Środowisko lokalne i produkcja

Usługi wspólne opisuje [docker-compose.yaml](../docker-compose.yaml). Różnice są w dwóch osobnych plikach:

| | Lokalnie | Produkcja |
|---|---|---|
| Plik | [docker-compose.override.yaml](../docker-compose.override.yaml), dołączany automatycznie przez `docker compose up` | [docker-compose.prod.yaml](../docker-compose.prod.yaml), podawany jawnie |
| Skąd są hasła | plik `.env` | zmienne środowiska wdrożenia, np. ustawione z menedżera sekretów |
| Jak trafiają do kontenera | zmienna, np. `POSTGRES_PASSWORD` | plik `/run/secrets/postgres_password`, wskazany przez `POSTGRES_PASSWORD_FILE` |
| Adres aplikacji i serwer SMTP | domyślnie `localhost` i Mailpit | wymagane, bez wartości domyślnych |
| pgAdmin, Mailpit, port bazy | dostępne na `127.0.0.1` | brak |
| Konta demo | tak | nie, zastępuje je pusty [no-demo-data.sql](../docker/db/no-demo-data.sql) |

W obu środowiskach brak hasła zatrzymuje start z nazwą brakującej zmiennej.

## Jak chronione są sekrety

- **Repozytorium.** [.gitignore](../.gitignore) pomija `.env` i jego odmiany (np. `.env.production`), katalog `secrets/` oraz klucze i certyfikaty (`*.pem`, `*.key`, `*.crt`, `*.p12`, `*.pfx`). Wyjątkiem jest `.env.example`, który zawiera nazwy wszystkich zmiennych, a w miejscu haseł `zmien_to_haslo`.
- **Obrazy Dockera.** [.dockerignore](../.dockerignore) pomija te same pliki, więc hasła nie trafiają do warstw obrazu.
- **Kod.** Konfigurację czyta klasa [Environment](../src/Environment.php):
  - `secret('POSTGRES_PASSWORD')` bierze hasło ze zmiennej albo z pliku wskazanego przez `POSTGRES_PASSWORD_FILE`. Tę samą zasadę stosuje obraz PostgreSQL;
  - ustawienie obu naraz, brak pliku i pusty plik to błąd, a nie cichy wybór jednej z wartości;
  - komunikat podaje nazwę zmiennej, nigdy hasło. Użytkownik widzi zwykłą stronę 500, a przyczyna jest w logu.
- **Produkcja.** Hasła w plikach nie pojawiają się w `docker inspect`, w `docker compose config` ani w zmiennych procesów.

## Uruchomienie na produkcji

Kroki od pustego serwera do działającej strony opisuje [instrukcja wdrożenia](deploy.md). Zwykła konfiguracja jest w pliku `.env` na serwerze, a hasła są zmiennymi środowiskowymi w procesie, który uruchamia Compose. Mogą pochodzić z pliku dostępnego tylko dla administratora serwera (tak robi instrukcja) albo z menedżera sekretów, np. Azure Key Vault:

```bash
export POSTGRES_PASSWORD="$(az keyvault secret show --vault-name <magazyn> --name postgres-password --query value -o tsv)"
export MAIL_PASSWORD="$(az keyvault secret show --vault-name <magazyn> --name mail-password --query value -o tsv)"
docker compose up --build -d
```

Inny menedżer sekretów wystarczy podstawić w miejsce polecenia `az`. Jeśli zapisuje hasła w plikach, w sekcji `secrets` zamiast `environment` podaj `file` ze ścieżką. Hasła muszą być ustawione przy `up` i `start`. Polecenia `ps`, `logs`, `exec`, `cp`, `stop` i `restart` ich nie wymagają.

## Zmiana hasła bazy

PostgreSQL zapisuje hasło przy tworzeniu bazy, więc sama zmiana w `.env` nie wystarczy. Dane zostają na miejscu:

1. Zmień hasło w bazie. Polecenie zapyta o nie dwa razy i nie zapisze go w historii terminala ani w logu bazy:

   ```bash
   docker compose exec db psql -U wdpai_user -d wdpai_db -c '\password'
   ```

2. Wpisz nowe hasło w `.env`, a na produkcji w menedżerze sekretów, i ustaw zmienne od nowa.
3. Odtwórz kontenery: `docker compose up -d --force-recreate`. Opcja `--force-recreate` jest potrzebna, bo Compose nie zauważa zmiany wartości sekretu.

Między krokami 1 i 3 strony korzystające z bazy odpowiadają błędem 500.

## Jak to sprawdzić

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

## Weryfikacja konfiguracji

- **Testy jednostkowe.** [EnvironmentTest](../tests/Unit/EnvironmentTest.php) ma 22 przypadki. Wprowadziłem do klasy 15 celowych błędów i testy wykryły wszystkie.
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

## Ograniczenia konfiguracji

- **Dawne hasła lokalne są w historii.** `wdpai_password` i `spotscout_local_admin` były wartościami domyślnymi do pracy na własnym komputerze. Nie przepisywałem historii, ale nic już ich nie używa, więc traktuj je jako publiczne.
- **Nie łączyłem projektu z prawdziwym Key Vault.** Scenariusz produkcyjny sprawdziłem ze zmiennymi środowiskowymi, które Compose zamienia na pliki. Polecenie `az` w opisie jest przykładem.
- **Produkcyjny certyfikat HTTPS trzeba dostarczyć osobno.** Bez niego serwer utworzy certyfikat self-signed. Jak uzyskać darmowy certyfikat Let's Encrypt, opisuje [instrukcja wdrożenia](deploy.md#pierwsze-wdrożenie).
- **Nie zapisuj haseł w `.env` na serwerze.** Katalog projektu jest podmontowany w kontenerach, więc procesy PHP mogłyby odczytać ten plik. Przeglądarka go nie pobierze: serwer odpowiada 403.
