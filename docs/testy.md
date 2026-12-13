# Testy jednostkowe

[← README](../README.md) · Uruchomienie testów i oczekiwany wynik opisuje sekcja [Testy](../README.md#testy) w README.

- [Co jest testowane](#co-jest-testowane)
- [Izolacja i powtarzalność](#izolacja-i-powtarzalność)
- [Jak dodać test](#jak-dodać-test)
- [Weryfikacja testów](#weryfikacja-testów)

## Co jest testowane

| Obszar | Klasa testów (przypadki) | Przypadki poprawne | Przypadki błędne |
|---|---|---|---|
| Reguły spotów | [SpotServiceTest](../tests/Unit/Service/SpotServiceTest.php) (19) | spot administratora publikowany od razu; zdjęcia użytkownika czekają na moderację i powiadamiają moderatorów; autor dostaje powiadomienie z powodem | spot bez zdjęć odrzucony przed zapisem; po przekroczeniu limitu zdjęć pliki są usuwane, a błąd idzie dalej; spot albo zdjęcie usunięte w międzyczasie: `false` bez kasowania plików |
| Logowanie | [LoginThrottleTest](../tests/Unit/Service/LoginThrottleTest.php) (7), [AuthenticatorTest](../tests/Unit/Service/AuthenticatorTest.php) (5), [UserCredentialsTest](../tests/Unit/Model/UserCredentialsTest.php) (3) | logowanie poniżej limitów; dobre hasło; stary hash przeliczony po zalogowaniu | blokada po limicie konta i IP z czasem odblokowania; złe hasło; nieznane konto |
| Routing i żądania | [RoutingTest](../tests/Unit/RoutingTest.php) (15), [RequestGuardTest](../tests/Unit/RequestGuardTest.php) (5) | parametr `{id}` jako `int`, HEAD obsługiwane jak GET, parametr tekstowy, poprawny UTF-8 | 404; 405 z nagłówkiem `Allow`; 400 dla `0`, `007` i liczby poza zakresem; bajty spoza UTF-8 w wartości i w nazwie pola |
| Adresy powrotu | [LocalPathTest](../tests/Unit/Service/LocalPathTest.php) (15), [LoginRedirectTest](../tests/Unit/Service/LoginRedirectTest.php) (9) | ścieżki tej aplikacji z parametrami | `//evil.com`, `https://…`, odwrotny ukośnik, nowa linia, za długi adres, powrót na stronę logowania |
| Zdjęcia | [ImageFileValidatorTest](../tests/Unit/Service/ImageFileValidatorTest.php) (20), [LocalImageStorageTest](../tests/Unit/Service/LocalImageStorageTest.php) (19), [AvatarServiceTest](../tests/Unit/Service/AvatarServiceTest.php) (3) | JPEG i PNG, dokładnie 5 MB, dokładnie limit pikseli; losowa, niepowtarzalna nazwa także dla `../../evil.jpg`; usunięcie pliku; stary awatar usunięty po zapisie nowej ścieżki; lista plików zapisanych przez aplikację | pusty plik, 5 MB i 1 bajt, skrypt PHP jako `.jpg`, JPEG jako `.php`, PNG jako `.jpg`, GIF, SVG, 30000 × 30000 px; brak plików, 6 zdjęć, plik spoza formularza, nieudane przeniesienie; jeden zły plik usuwa zapisane wcześniej; błąd pliku albo bazy zostawia stary awatar; ścieżki poza katalogiem uploadów są pomijane |
| Zadanie cykliczne | [CleanupServiceTest](../tests/Unit/Service/CleanupServiceTest.php) (7) | usuwa pliki bez odwołań starsze niż doba i zapisuje wynik; kolejność: blokada, zamknięcie przerwanych uruchomień, start, wynik, zwolnienie blokady; podgląd `--dry-run` niczego nie zmienia | trwające uruchomienie: `skipped` bez usuwania; plik, którego nie da się usunąć: `failed`, a pozostałe pliki są usuwane; błąd bazy zapisany jako `failed`; blokada zwolniona, nawet gdy nie da się zapisać wyniku |
| Wysyłka e-maili | [MailServiceTest](../tests/Unit/Service/MailServiceTest.php) (9), [SmtpMailTransportTest](../tests/Unit/Service/SmtpMailTransportTest.php) (12), [SmtpSettingsTest](../tests/Unit/DTO/SmtpSettingsTest.php) (12) | odbiorca, język i link w wiadomości; HTML i zwykły tekst; STARTTLS przed logowaniem; TLS od początku połączenia | niedostępny serwer, złe hasło, odrzucony nadawca i odbiorca (błąd bez hasła w treści); adres z nową linią odrzucony przed połączeniem; HTML w nazwie użytkownika; błędne zmienne `MAIL_*` i `APP_URL` |
| Konfiguracja i sekrety | [EnvironmentTest](../tests/Unit/EnvironmentTest.php) (22) | zmienna, liczba i numer portu; hasło ze zmiennej i z pliku `_FILE`, z końcem linii i ze spacjami | brak zmiennej albo hasła (błąd z nazwą zmiennej), port `65536`, limit `0`; zmienna i plik naraz (błąd bez hasła w treści), brak pliku, pusty plik |
| Modele | [UserTest](../tests/Unit/Model/UserTest.php) (9), [SpotCategoryTest](../tests/Unit/Model/SpotCategoryTest.php) (13), [SpotImageTest](../tests/Unit/Model/SpotImageTest.php) (14), [ReportTest](../tests/Unit/Model/ReportTest.php) (8), [SpotTest](../tests/Unit/Model/SpotTest.php) (5) | role i uprawnienia, wybór kategorii, klucze zdjęć, typy zgłoszeń, niemutowalna kopia spotu | nieznana rola, nieznana kategoria, zły klucz zdjęcia i nieznany typ zgłoszenia |
| Tłumaczenia | [TranslatorTest](../tests/Unit/I18n/TranslatorTest.php) (21), [LocaleTest](../tests/Unit/I18n/LocaleTest.php) (8), [LangTest](../tests/Unit/View/LangTest.php) (5) | parametry, liczba mnoga (3 formy po polsku, 2 po angielsku), formaty dat, escapowanie | brakujący klucz (zwraca sam klucz i zapisuje wpis w logu), nieobsługiwany język, zła wartość ciasteczka |
| Bezpieczeństwo widoków | [FormErrorsTest](../tests/Unit/View/FormErrorsTest.php) (4), [JsonAndFormatTest](../tests/Unit/View/JsonAndFormatTest.php) (4), [ContentSecurityPolicyTest](../tests/Unit/ContentSecurityPolicyTest.php) (3) | atrybuty `aria-*` przy błędach, współrzędne, losowy nonce | escapowanie komunikatu; JSON bez znaków `<`, `>`, `&` i `'`; błąd przy niepoprawnym UTF-8; `script-src` bez `'unsafe-inline'` |

Repozytoriów (SQL) i kontrolerów nie testuję jednostkowo, bo to warstwa integracyjna z bazą i HTTP. Sprawdzają je scenariusze opisane w sekcjach o bazie danych, routingu i uprawnieniach.

## Izolacja i powtarzalność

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
  - [RecordingController](../tests/Support/RecordingController.php) zapisuje wywołane akcje i nie uruchamia sesji;
  - `LocalImageStorageTest` tworzy własny katalog tymczasowy przed każdym testem i usuwa go po teście. `is_uploaded_file()` i `move_uploaded_file()` działają tylko na plikach z żądania HTTP, więc w teście zastępują je funkcje z [upload-functions.php](../tests/Support/upload-functions.php);
  - `LangTest` przywraca w `tearDown()` statyczne pole tłumacza.
- **Bez zależności od czasu.** Limit prób logowania dostaje liczby prób z repozytorium, więc test podaje je wprost zamiast czekać. Zadanie czyszczenia dostaje bieżący czas jako parametr, więc test sprawdza granicę doby co do sekundy.
- **Rygorystyczna konfiguracja.** Ostrzeżenie PHP, przestarzała funkcja, test bez asercji i wypisanie czegokolwiek w trakcie testu kończą przebieg błędem. Wpis w `error_log()` jest dozwolony tylko w teście, który deklaruje go przez `expectErrorLog()`, np. przy brakującym tłumaczeniu albo zablokowanym logowaniu.

## Jak dodać test

- **Miejsce i klasa.** Plik trafia do `tests/Unit` w katalogu odpowiadającym `src/`, np. `tests/Unit/Service/NazwaTest.php`. Klasa jest `final` i dziedziczy po `TestCase`.
- **Przypadki.** Każdy test ma przypadek poprawny i błędny. Podobne przypadki trafiają do dostawcy danych (`#[DataProvider]`), zamiast kopiować test. [ModelFactory](../tests/Support/ModelFactory.php) tworzy modele z wartościami domyślnymi.
- **Jakość kodu testów.** Testy przechodzą przez PHP-CS-Fixer, [bin/check-code-style.php](../bin/check-code-style.php) i [bin/check-duplicates.php](../bin/check-duplicates.php), tak jak reszta kodu.

## Weryfikacja testów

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
