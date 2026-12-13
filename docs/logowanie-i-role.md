# Logowanie, sesja, role i uprawnienia

[← README](../README.md)

- [Logowanie i sesja](#logowanie-i-sesja)
- [Sesja użytkownika](#sesja-użytkownika)
- [Wylogowanie](#wylogowanie)
- [Role użytkowników](#role-użytkowników)
- [Uprawnienia użytkowników](#uprawnienia-użytkowników)
- [Pierwsze konto administratora](#pierwsze-konto-administratora)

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
| Dane z bazy | Zapytanie parametryzowane po e-mailu albo nazwie, `LOWER()` po obu stronach. Do logowania pobierany jest tylko identyfikator i hash | [UserRepository::findCredentialsByEmailOrName()](../src/Repository/UserRepository.php#L21) |
| Hasło bez tekstu jawnego | Przy rejestracji `password_hash()` (bcrypt z solą), przy logowaniu `password_verify()`. Hash jest w osobnym obiekcie `UserCredentials`, więc nie trafia do widoków ani do sesji. `#[\SensitiveParameter]` ukrywa hasło w śladach stosu | [Authenticator](../src/Service/Authenticator.php#L29), [UserCredentials](../src/Model/UserCredentials.php#L28) |
| Bezpieczny komunikat | „Nieprawidłowa nazwa użytkownika, adres e-mail lub hasło.” ze statusem 401, bez względu na to, czy konto istnieje. Wpisany e-mail lub nazwa wraca do pola, hasło nie | [SecurityController::login()](../src/Controller/SecurityController.php#L60) |
| Ten sam czas odpowiedzi | Dla nieznanego konta `password_hash()` o tym samym koszcie co sprawdzenie hasła, więc po czasie nie da się poznać, czy konto istnieje | [Authenticator::authenticate()](../src/Service/Authenticator.php#L29) |
| Aktualne hashe | `password_needs_rehash()` po udanym logowaniu. Gdy PHP zmieni domyślny algorytm albo koszt (np. PHP 8.4 podnosi koszt bcrypt z 10 do 12), hash zapisze się ponownie | [UserCredentials::needsRehash()](../src/Model/UserCredentials.php#L32) |
| CSRF | Token w formularzu porównywany przez `hash_equals()`. Zły albo brakujący token daje 403 | [UserSession::isCsrfTokenValid()](../src/Service/UserSession.php) |
| Przejęcie sesji (session fixation) | `session_regenerate_id(true)` przy logowaniu. Tryb ścisły (`session.use_strict_mode`): PHP nie przyjmuje identyfikatora sesji, którego sam nie utworzył | [UserSession::start()](../src/Service/UserSession.php#L55), [login()](../src/Service/UserSession.php#L96) |
| Ciasteczko i czas sesji | `__Host-spotscout_session` z `HttpOnly`, `SameSite=Lax` i `Secure` (aplikacja działa przez HTTPS). Zalogowanie wygasa po 60 minutach bezczynności albo 12 godzinach (szczegóły w [Sesji użytkownika](#sesja-użytkownika)) | [UserSession::start()](../src/Service/UserSession.php#L55) |
| Odtworzenie tożsamości | W sesji jest tylko identyfikator użytkownika. Dane i rola są wczytywane z bazy przy każdym żądaniu, więc zmiana roli działa od razu, a sesja usuniętego konta wygasa. Strony chronione mają `Cache-Control: no-store` | [UserSession](../src/Service/UserSession.php), [AppController::requireLogin()](../src/Controller/AppController.php) |
| Wylogowanie | Tylko `POST /logout` z tokenem CSRF. Czyści dane sesji, wygasza ciasteczko i niszczy sesję po stronie serwera (szczegóły w [Wylogowaniu](#wylogowanie)) | [UserSession::logout()](../src/Service/UserSession.php#L109) |
| Limit prób i dziennik | Po 5 nieudanych próbach dla pary konto i adres IP albo 20 z jednego adresu IP logowanie jest blokowane na 15 minut (429 z `Retry-After`). Każda nieudana i zablokowana próba trafia do logu PHP bez hasła (szczegóły w [Limicie prób logowania i dzienniku](bezpieczenstwo.md#limit-prób-logowania-i-dziennik)) | [LoginThrottle](../src/Service/LoginThrottle.php) |
| Długość danych | Identyfikator do 255 znaków, hasło do 4096 znaków. Dłuższe dane dają 400 bez sprawdzania hasła | [SecurityController::login()](../src/Controller/SecurityController.php#L144) |

### Przekierowanie po zalogowaniu

- Po udanym logowaniu serwer odpowiada `302` (wzorzec Post/Redirect/Get), więc odświeżenie strony nie wysyła formularza ponownie. Domyślny cel to `/explore`.
- Użytkownik wraca na stronę, która wymagała logowania. Adres powrotu przekazuje parametr `next`:
  - link „Zaloguj się” na stronie 401 (np. `/login?next=/profile`);
  - link „Log in” w nagłówku i w dolnej nawigacji na stronach dostępnych dla gości (np. ze szczegółów spotu);
  - link w komunikacie „Sesja wygasła” po żądaniu Fetch.

  Formularz przenosi `next` w ukrytym polu, także po błędnej próbie.
- Zalogowany użytkownik, który otworzy `/login`, trafia od razu na adres z `next` albo do `/explore`.
- [LoginRedirect](../src/Service/LoginRedirect.php) przyjmuje tylko ścieżki tej aplikacji, żeby link logowania nie mógł przenieść na obcą stronę (otwarte przekierowanie):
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

Sesję obsługuje wyłącznie [UserSession](../src/Service/UserSession.php): to jedyna klasa, która czyta i zapisuje `$_SESSION`. Sesja trzyma użytkownika zalogowanego między podstronami. Uprawnienia zawsze pochodzą z bazy danych, nigdy od klienta.

### Cykl życia sesji

| Moment | Co się dzieje |
|---|---|
| Każde żądanie | [start()](../src/Service/UserSession.php#L55) ustawia parametry ciasteczka i wznawia sesję. Gdy w sesji jest użytkownik, [expireIfNeeded()](../src/Service/UserSession.php#L172) sprawdza limity czasu i zapisuje czas żądania, a [refreshFromDatabase()](../src/Service/UserSession.php#L227) wczytuje z bazy dane i rolę |
| Logowanie | [login()](../src/Service/UserSession.php#L96): nowy identyfikator sesji (`session_regenerate_id(true)`, stary jest usuwany), zapis `user_id` oraz czasów zalogowania i ostatniego żądania, nowy token CSRF |
| 60 minut bez żądań | Zalogowanie wygasa: sesja dostaje nowy identyfikator i traci użytkownika oraz token CSRF. Strona chroniona odpowiada 401 z komunikatem „Sesja wygasła po 60 minutach bezczynności. Zaloguj się ponownie.” (dla Fetch ten sam komunikat w JSON), a formularz logowania pokazuje go raz |
| 12 godzin od zalogowania | To samo, nawet przy ciągłej aktywności. Komunikat: „Sesja wygasła 12 godzin po zalogowaniu.” |
| Wylogowanie | [logout()](../src/Service/UserSession.php#L109), tylko `POST /logout` z tokenem CSRF: czyści dane sesji, wygasza ciasteczko i niszczy sesję na serwerze (patrz [Wylogowanie](#wylogowanie)) |
| Usunięcie konta | Przy następnym żądaniu `refreshFromDatabase()` nie znajduje użytkownika, więc usuwa go z sesji i nadaje nowy identyfikator |

PHP sam usuwa stare pliki sesji tylko losowo (domyślnie przy 1% żądań) i nie sprawdza ich wieku przy odczycie. Dlatego limity czasu liczy aplikacja, a `session.gc_maxlifetime` jest ustawione na 60 minut, żeby PHP nie usunął aktywnej sesji wcześniej.

W pliku sesji (na serwerze) są tylko: `user_id`, `logged_in_at`, `last_activity`, token CSRF i jednorazowe komunikaty. Nie ma tam roli, adresu e-mail ani hasła.

### Ciasteczko i ustawienia PHP

| Ustawienie | Wartość | Po co |
|---|---|---|
| Nazwa | `__Host-spotscout_session` (HTTPS); `spotscout_session` tylko przy HTTP bez przekierowania (`APP_FORCE_HTTPS=false`, np. testy) | Domyślne `PHPSESSID` zdradza technologię. Prefiks `__Host-` sprawia, że przeglądarka przyjmie ciasteczko tylko z `Secure`, `Path=/` i bez `Domain`, więc nie da się go podłożyć z innej subdomeny ani przez HTTP |
| `HttpOnly` | tak | JavaScript (np. wstrzyknięty skrypt) nie odczyta identyfikatora sesji |
| `SameSite` | `Lax` | Ciasteczko nie jest wysyłane przy żądaniach POST i Fetch wysyłanych z innych witryn, tylko przy zwykłym przejściu linkiem (GET). Tokeny CSRF dodatkowo chronią formularze |
| `Secure` | tak (przez HTTPS) | Identyfikator nie przejdzie niezaszyfrowanym połączeniem. Aplikacja domyślnie działa przez HTTPS, a HTTP przekierowuje (patrz [HTTPS w środowisku lokalnym](bezpieczenstwo.md#https-w-środowisku-lokalnym)) |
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

Przycisk w nagłówku (na telefonie w profilu) wysyła `POST /logout` z tokenem CSRF. Obsługują to [SecurityController::logout()](../src/Controller/SecurityController.php#L308) i [UserSession::logout()](../src/Service/UserSession.php#L109).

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
- **Wstecz z pamięci podręcznej HTTP.** Nie działa, bo strony mają `Cache-Control: no-store`: chronione strony z [requireLogin()](../src/Controller/AppController.php#L121), a pozostałe z domyślnych nagłówków sesji PHP. Przycisk Wstecz pobiera więc stronę z serwera, który widzi już gościa: `/profile` daje 401 „Zaloguj się, aby kontynuować”, a szczegóły spotu wyświetlają się bez menu konta.
- **Wstecz z bfcache.** Przeglądarka może przywrócić całą stronę z pamięci (bfcache) w stanie z chwili jej opuszczenia.
  - Chrome 158 wpuszcza do bfcache także strony z `no-store`. Po wylogowaniu nie przywraca ich tylko dlatego, że zmieniło się ciasteczko `HttpOnly` (w CDP powód `CacheControlNoStoreHTTPOnlyCookieModified`).
  - To heurystyka jednej przeglądarki, więc aplikacja ma własne zabezpieczenie. [site-header.js](../public/js/site-header.js#L224) wczytuje ponownie stronę zalogowanego użytkownika, którą przeglądarka przywróciła z bfcache (zdarzenie `pageshow` z `persisted`). O dostępie decyduje wtedy serwer. Strony gościa nie są przeładowywane.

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

Pełna lista operacji jest w [Funkcjach według ról](../README.md#funkcje-według-ról) i w [Macierzy uprawnień](#macierz-uprawnień).

### Zapis w bazie

- **Kolumna i ograniczenia.** `users.role` ma typ `VARCHAR(20) NOT NULL DEFAULT 'user'` i ograniczenie `CHECK (role IN ('user', 'moderator', 'admin'))` ([07-user-roles.sql](../database/07-user-roles.sql)). Baza odrzuci inną wartość także wtedy, gdy ktoś zapisuje dane z pominięciem aplikacji.
- **Dlaczego kolumna, a nie osobna tabela ról.** Konto ma jedną rolę, a zbiór ról jest mały i stały, więc kolumna wystarcza. Tabela ról z relacją wiele-do-wielu miałaby sens, gdyby role tworzono w trakcie działania aplikacji albo konto mogło mieć kilka ról naraz.

### Mapowanie w backendzie

- **Jedna lista ról.** [User::ROLES](../src/Model/User.php#L21) to jedyna lista ról w PHP: kod z bazy i klucz tłumaczenia nazwy w interfejsie (`role.user`, `role.moderator`, `role.admin`). Korzystają z niej:
  - walidacja w [AdminPanelController::changeRole()](../src/Controller/AdminPanelController.php#L43) i w repozytorium;
  - lista wyboru w panelu administratora.

  Konstruktor `User` odrzuca rolę spoza tej listy.
- **Metody modelu.** Uprawnienia sprawdzają metody `isAdmin()`, `isModerator()`, `isStaff()` (moderator albo administrator) i `hasRole()`. Widoki nie porównują nazw ról jako tekstu. Dostają wynik tych metod od kontrolera, np. `currentUserIsStaff`.
- **Kontrolery.** Żądanie bez wymaganej roli zatrzymuje [requireRole()](../src/Controller/AppController.php#L145): gość dostaje 401, zła rola 403 (patrz [Uprawnienia użytkowników](#uprawnienia-użytkowników)).
- **Rola zawsze z bazy.** Rola nie jest zapisana w sesji ani w ciasteczku. [UserSession](../src/Service/UserSession.php#L227) wczytuje ją z bazy przy każdym żądaniu. Dlatego zmiana roli działa od następnego wczytania strony, bez ponownego logowania.

### Nadawanie ról

- **Rejestracja** zawsze tworzy konto z rolą `user`. Pole `role` dopisane do formularza jest ignorowane.
- **Panel administratora.** Administrator zmienia role w zakładce „Użytkownicy” (`POST /admin/role`). Po zapisie widzi komunikat, np. „Zmieniono rolę użytkownika marek na: Moderator.”
- **Własna rola.** Administrator nie może zmienić własnej roli. W jego wierszu nie ma formularza, a ręczne wywołanie trasy kończy się kodem 403 i komunikatem „Nie możesz zmienić własnej roli. Może to zrobić inny administrator.” Dzięki temu jedyny administrator nie odbierze sobie dostępu do panelu.
- **Zmiana w transakcji.** [changeRoleAsAdmin()](../src/Repository/UserRepository.php#L139) blokuje wiersze obu kont (`SELECT … FOR UPDATE`) i jeszcze raz sprawdza w bazie, czy osoba zmieniająca rolę nadal jest administratorem. Wiersze są blokowane zawsze w kolejności `id`, więc dwie transakcje nie zakleszczą się. Gdy dwóch administratorów odbiera sobie role w tej samej chwili, druga zmiana czeka na pierwszą i dostaje 403. W bazie zawsze zostaje co najmniej jeden administrator.
- **Błędne dane:** nieznana rola daje 400 z listą dozwolonych ról, nieistniejące konto 404, a brak tokenu CSRF 403.

### Prezentacja ról na osobnych kontach

Wszystkie konta mają hasło `Demo1234!` (patrz [Konta demonstracyjne](../README.md#konta-demonstracyjne)). Żeby mieć dwa konta zalogowane jednocześnie, użyj drugiej przeglądarki albo okna prywatnego.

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

Rola każdej trasy jest też w kolumnie „Dostęp” w [Liście tras](../README.md#lista-tras).

### Jak serwer sprawdza uprawnienia

1. **Najpierw tożsamość i rola.** Każda chroniona akcja zaczyna się od [requireLogin()](../src/Controller/AppController.php#L121) albo [requireRole()](../src/Controller/AppController.php#L145), jeszcze przed sprawdzeniem tokenu CSRF i odczytem danych. Rola pochodzi z bazy (patrz [Sesja użytkownika](#sesja-użytkownika)).
2. **Potem konkretny obiekt.** Akcja wczytuje spot, zdjęcie albo zgłoszenie i sprawdza, czy użytkownik jest właścicielem lub członkiem zespołu moderacji. Przykłady:
   - [SpotController::edit()](../src/Controller/SpotController.php#L135) i [canView()](../src/Controller/SpotController.php#L342);
   - [deleteImage()](../src/Controller/SpotController.php#L222);
   - [ModerationController::validatedPendingSpot()](../src/Controller/ModerationController.php#L228) (moderator nie zatwierdzi własnego spotu);
   - [validatedReport()](../src/Controller/ModerationController.php#L266).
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
