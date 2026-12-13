# Bezpieczeństwo

[← README](../README.md) · Tabelę wszystkich 25 pól Security Bingo z dowodami zawiera sekcja [Security Bingo](../README.md#security-bingo) w README.

- [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym)
- [Limit prób logowania i dziennik](#limit-prób-logowania-i-dziennik)
- [Rejestracja bez ujawniania kont](#rejestracja-bez-ujawniania-kont)
- [Nagłówki bezpieczeństwa i Content-Security-Policy](#nagłówki-bezpieczeństwa-i-content-security-policy)
- [Bezpieczny upload](#bezpieczny-upload)
- [Autoryzacja po stronie serwera](#autoryzacja-po-stronie-serwera)
- [Świadomie pominięte](#świadomie-pominięte)
- [Przesyłanie zdjęć](#przesyłanie-zdjęć)
- [Weryfikacja Security Bingo](#weryfikacja-security-bingo)

## HTTPS w środowisku lokalnym

- **Przekierowanie.** `http://localhost:8080` odpowiada `301` na `https://localhost:8443` z tą samą ścieżką. Port HTTPS po stronie hosta pochodzi z `APP_HTTPS_PORT`, bo nginx w kontenerze go nie zna.
- **Certyfikat.** Przy pierwszym starcie kontenera `server` skrypt [05-spotscout-self-signed-cert.sh](../docker/nginx/05-spotscout-self-signed-cert.sh) tworzy certyfikat self-signed dla `localhost` i `127.0.0.1` (ważny 825 dni) i zapisuje go w wolumenie `tls-certs`. Klucza nie ma w repozytorium ani w obrazie.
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

## Limit prób logowania i dziennik

| Sytuacja | Odpowiedź |
|---|---|
| Nieudana próba | 401 i wspólny komunikat. Wiersz w `login_attempts` (identyfikator małymi literami, IP, czas) i wpis w logu PHP |
| 5 nieudanych prób dla pary identyfikator i IP w 15 minut | Kolejne próby dla tej pary: 429, `Retry-After` i komunikat „Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za N min.”. Hasło nie jest sprawdzane, nawet poprawne |
| 20 nieudanych prób z jednego IP w 15 minut (różne konta) | 429 dla wszystkich logowań z tego adresu (zgadywanie haseł do wielu kont) |
| Zablokowana próba | Wpis w logu, ale bez wiersza w tabeli, więc blokada nie przedłuża się przy kolejnych próbach |
| Udane logowanie | Usuwa nieudane próby tej pary |

- **Konto nie jest zdradzane.** Limit liczy się po wpisanym identyfikatorze, więc nieistniejące konto jest blokowane dokładnie tak samo.
- **Właściciel konta nie zostanie zablokowany przez obcego.** Para z adresem IP sprawia, że atakujący z innego adresu nie zablokuje logowania właścicielowi.
- **Dane w tabeli.** Tabela `login_attempts` nie ma klucza obcego do `users` i nie przechowuje haseł. Wiersze starsze niż doba usuwa codzienne [zadanie cykliczne](../README.md#zadanie-cykliczne-cron), więc żądanie logowania nie wykonuje dodatkowego `DELETE`.
- **Konfiguracja.** Wartości zmienisz zmiennymi `LOGIN_MAX_FAILURES_PER_ACCOUNT`, `LOGIN_MAX_FAILURES_PER_IP` i `LOGIN_FAILURE_WINDOW_MINUTES`.

Wpisy w logu PHP (`docker compose logs php`):

```text
[SpotScout] Nieudane logowanie: identyfikator="ola", IP=172.18.0.1
[SpotScout] Logowanie zablokowane (limit prób): identyfikator="ola", IP=172.18.0.1, odblokowanie za 888 s
```

Adres IP pochodzi z `REMOTE_ADDR`. W Dockerze wszystkie połączenia z hosta mają adres bramy sieci Dockera. Za dodatkowym serwerem proxy trzeba w nginx włączyć moduł `real_ip`, inaczej wszyscy użytkownicy mieliby wspólny limit IP.

## Rejestracja bez ujawniania kont

- **Zajęty adres e-mail.** Odpowiedź jest taka sama jak po założeniu konta: przekierowanie na `/login?registered=1&mail=sent` i komunikat „Registration complete. Check your inbox”. Czas odpowiedzi też jest podobny, bo w obu przypadkach jest hash hasła, próba zapisu i wysyłka e-maila. Właściciel adresu dostaje wiadomość „SpotScout: próba rejestracji na Twój adres e-mail” z informacją, że konto już istnieje.
- **Zajęta nazwa użytkownika** jest zgłaszana wprost. Nazwy są publiczne (profile, autorzy spotów), więc nic nie zdradzają.
- **Kolejność sprawdzeń.** Nazwa jest sprawdzana przed zapisem, więc odpowiedź o nazwie nie zależy od tego, czy e-mail istnieje.

## Nagłówki bezpieczeństwa i Content-Security-Policy

| Nagłówek | Wartość | Po co | Gdzie |
|---|---|---|---|
| `Content-Security-Policy` | `default-src 'self'`; `script-src 'self' https://unpkg.com 'nonce-…'`; `style-src 'self' https://unpkg.com 'unsafe-inline'`; `img-src 'self' data: blob: https://unpkg.com https://*.tile.openstreetmap.org`; `connect-src 'self'`; `object-src 'none'`; `base-uri 'self'`; `form-action 'self'`; `frame-ancestors 'none'` | Wstrzyknięty skrypt się nie wykona: dopuszczone są tylko własne pliki, Leaflet z unpkg i skrypt motywu z jednorazowym nonce. `'unsafe-inline'` w `style-src` dotyczy atrybutów `style` z adresem zdjęcia (kafelki spotów) | [ContentSecurityPolicy](../src/ContentSecurityPolicy.php#L33), wysyłany w [public/index.php](../public/index.php#L49) |
| `X-Content-Type-Options` | `nosniff` | Przeglądarka nie zgaduje typu pliku, np. nie uruchomi przesłanego pliku jako skryptu | [security-headers.conf](../docker/nginx/snippets/security-headers.conf) |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Inne witryny nie dostają ścieżki ani parametrów adresu | [security-headers.conf](../docker/nginx/snippets/security-headers.conf) |
| `X-Frame-Options` | `DENY` | Strony nie da się osadzić w ramce (clickjacking), także w starszych przeglądarkach | [security-headers.conf](../docker/nginx/snippets/security-headers.conf) |
| `Server` | `nginx` (bez wersji) | `server_tokens off` | [default.conf.template](../docker/nginx/default.conf.template#L6) |
| `X-Powered-By` | brak | `expose_php = Off` | [docker/php/Dockerfile](../docker/php/Dockerfile) |

Nagłówki z nginx dotyczą każdej odpowiedzi, także plików statycznych i błędów (`always`).

## Bezpieczny upload

Zanim plik trafi na dysk, serwer sprawdza jego rozmiar, rozszerzenie, typ MIME odczytany z treści i wymiary obrazu, niezależnie od przeglądarki. Plik dostaje losową nazwę (`random_bytes`) z rozszerzeniem z listy, więc nie da się nadpisać innego pliku ani zapisać `.php`. Gdyby taki plik pojawił się w katalogu uploadów inną drogą, nginx go nie wykona. Reguły, komunikaty i sposób sprawdzenia opisuje sekcja [Przesyłanie zdjęć](#przesyłanie-zdjęć).

## Autoryzacja po stronie serwera

Każda chroniona akcja zaczyna się od `requireLogin()` albo `requireRole()` w [AppController](../src/Controller/AppController.php#L121). Ukrycie przycisku w widoku niczego nie zabezpiecza. Macierz uprawnień wszystkich tras opisuje sekcja [Uprawnienia użytkowników](logowanie-i-role.md#uprawnienia-użytkowników).

## Świadomie pominięte

| Pomysł | Dlaczego nie |
|---|---|
| Singleton `UserRepository` | Pole D1 dopuszcza DI, które jest lepsze: zależność widać w konstruktorze i łatwo ją podmienić w teście |
| Atrybuty `AllowMethods` przy akcjach | Router już przypisuje metodę do trasy i zwraca 405 z nagłówkiem `Allow` |
| `SameSite=Strict` | Wejście z linku na innej stronie wylogowywałoby użytkownika. Przed CSRF chronią tokeny w formularzach |
| CAPTCHA, Cloudflare | Limit prób (A4) wystarcza lokalnie. Przy wdrożeniu można dodać ochronę przed botami po stronie usługi |
| HSTS lokalnie | Opis w [HTTPS w środowisku lokalnym](#https-w-środowisku-lokalnym) |
| Weryfikacja adresu e-mail i reset hasła | Aplikacja nie ma tych procesów |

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

Pierwszy warunek sprawdza [LocalImageStorage](../src/Service/LocalImageStorage.php#L181), a pozostałe [ImageFileValidator](../src/Service/ImageFileValidator.php#L32), w tej kolejności:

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
- **Przeglądarka** sprawdza wcześniej liczbę, rozmiar i typ plików ([form-validation.js](../public/js/modules/form-validation.js#L69)), ale tylko dla wygody użytkownika.

### Nazwa i miejsce zapisu

- **Losowa nazwa.** Plik nazywa się `spot_` albo `avatar_`, 32 losowe znaki szesnastkowe (`random_bytes(16)`) i rozszerzenie z listy. Nazwa z komputera użytkownika nie jest używana, więc `../../evil.jpg` nie wyjdzie poza katalog, a dwa pliki `foto.jpg` się nie nadpiszą.
- **Osobny katalog.** Pliki trafiają do `public/uploads/spots` i `public/uploads/avatars`. To wolumen Dockera `uploads`, a nie kod z repozytorium: Git pomija ten katalog, a serwer nginx ma go tylko do odczytu.
- **Bez wykonywania kodu.** Z adresów `/uploads/` nginx wydaje tylko pliki JPEG i PNG, a na resztę odpowiada 404 ([spotscout-app.conf](../docker/nginx/snippets/spotscout-app.conf#L16)). Gdyby plik `.php` trafił tam inną drogą, nie zostanie wykonany. Nagłówek `X-Content-Type-Options: nosniff` nie pozwala też przeglądarce potraktować zdjęcia jako strony albo skryptu.
- **Wszystko albo nic.** Gdy jedno z kilku zdjęć jest błędne, zapisane wcześniej w tym samym żądaniu są usuwane, a spot nie powstaje.
- **Zmiana awatara.** [AvatarService](../src/Service/AvatarService.php#L26) zapisuje nowy plik, potem ścieżkę w bazie, a na końcu usuwa stary plik. Przy błędzie użytkownik zostaje ze starym awatarem. Pliki, które mimo to zostaną bez odwołania, usuwa [zadanie cykliczne](../README.md#zadanie-cykliczne-cron).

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

- **Testy jednostkowe.** 28 nowych testów na prawdziwych, małych plikach (tabela w sekcji [Co jest testowane](testy.md#co-jest-testowane)). Piętnaście celowych błędów w kodzie uploadu zostało wykrytych, najważniejsze są w sekcji [Weryfikacja testów](testy.md#weryfikacja-testów).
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

## Weryfikacja Security Bingo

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
