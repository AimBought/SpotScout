# Tłumaczenia

[← README](../README.md)

Interfejs działa po polsku (język domyślny) i po angielsku. Przełącznik „PL | EN” w nagłówku zmienia język wszystkich tekstów: stron, walidacji w przeglądarce i na serwerze, komunikatów błędów (także w odpowiedziach JSON), powiadomień i e-maili. Kontrolery, widoki i skrypty nie zawierają tekstów interfejsu. Wszystkie teksty pochodzą z katalogów w [translations/](../translations).

| Widok | Polski | Angielski |
|---|---|---|
| Explore po zalogowaniu | <img src="translations/explore-pl.jpg" alt="Strona Explore po polsku: nagłówek Odkrywaj lokalizacje, przełącznik języka z zaznaczonym PL" width="380"> | <img src="translations/explore-en.jpg" alt="Ta sama strona Explore po angielsku: nagłówek Explore locations, zaznaczony EN" width="380"> |
| Rejestracja z błędami walidacji | <img src="translations/register-errors-pl.jpg" alt="Formularz rejestracji na telefonie z komunikatami błędów po polsku" width="380"> | <img src="translations/register-errors-en.jpg" alt="Ten sam formularz z komunikatami błędów po angielsku" width="380"> |

- [Katalog tłumaczeń](#katalog-tłumaczeń)
- [Skąd każda warstwa bierze tekst](#skąd-każda-warstwa-bierze-tekst)
- [Przełącznik języka](#przełącznik-języka)
- [Walidacja i komunikaty błędów](#walidacja-i-komunikaty-błędów)
- [Powiadomienia w języku czytającego](#powiadomienia-w-języku-czytającego)
- [Liczby, daty i nazwy z bazy](#liczby-daty-i-nazwy-z-bazy)
- [Czego się nie tłumaczy](#czego-się-nie-tłumaczy)
- [Jak dodać tekst albo język](#jak-dodać-tekst-albo-język)
- [Kontrola tłumaczeń](#kontrola-tłumaczeń)
- [Weryfikacja tłumaczeń](#weryfikacja-tłumaczeń)

## Katalog tłumaczeń

- **Dwa pliki, te same klucze.** [translations/pl.php](../translations/pl.php) i [translations/en.php](../translations/en.php) to tablice PHP „klucz → tekst”. Mają po 501 kluczy w 20 sekcjach, w tej samej kolejności.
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

## Skąd każda warstwa bierze tekst

| Warstwa | Jak pobiera tekst | Przykład |
|---|---|---|
| Front Controller | Tworzy jednego tłumacza dla żądania: [Translator::forLocale()](../src/I18n/Translator.php#L30) z językiem z [Locale::fromCookie()](../src/I18n/Locale.php#L30) | [public/index.php](../public/index.php#L54) |
| Widoki | [Lang::text()](../src/View/Lang.php#L35) zwraca tekst zabezpieczony przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Są też `Lang::plural()`, `Lang::category()`, `Lang::dateTime()` i `Lang::message()` | `<?= Lang::text('auth.login_heading') ?>` |
| Kontrolery | [AppController::text()](../src/Controller/AppController.php#L61) zwraca tekst komunikatu. Błąd HTTP przekazuje do [abort()](../src/Controller/AppController.php#L86) tylko klucz, a tekst w języku użytkownika składa `ErrorController` | `$this->abort(404, 'error.spot_not_found')` |
| Serwisy i repozytoria | Nie znają języka osoby, która przeczyta komunikat. Przekazują dalej [Message](../src/I18n/Message.php) (klucz i parametry) albo [UserFacingException](../src/Exception/UserFacingException.php#L14) | `new Message('notification.spot_rejected', ['title' => …, 'reason' => …])` |
| E-maile | [MailService](../src/Service/MailService.php) dostaje tłumacza przez konstruktor i przekazuje do szablonu gotowe teksty | wiadomość powitalna w języku osoby, która się rejestruje |
| Skrypty | Strona dostaje blok danych `i18n-messages` z kluczami `js.*` i `validation.*` ([document-end.html.php](../public/views/partials/document-end.html.php#L24)). Moduł [i18n.js](../public/js/modules/i18n.js) udostępnia `t()` i `tPlural()` | `t('validation.title_length', {max})` |

## Przełącznik języka

- **Formularz w nagłówku.** Przełącznik ([header.html.php](../public/views/partials/header.html.php#L194)) stoi razem z przełącznikiem motywu przy prawej krawędzi nagłówka i zajmuje niewiele miejsca: na telefonie 320 px logo, dzwonek, motyw i język mieszczą się w jednym wierszu. To zwykły formularz `POST /language` z tokenem CSRF i przyciskami PL i EN, więc działa także bez JavaScriptu. Bieżący język ma `aria-current="true"`.
- **Dostępność.** Przycisk ma atrybut `lang` swojego języka. Jego nazwa dla czytnika ekranu to „PL (polski)” albo „EN (English)”, więc zawiera widoczny tekst (WCAG 2.5.3).
- **Zapamiętanie wyboru.** [LanguageController::change()](../src/Controller/LanguageController.php#L28) przyjmuje tylko obsługiwany język, w innym przypadku odpowiada 400. Wybór zapisuje w ciasteczku `spotscout_lang` ([Locale::remember()](../src/I18n/Locale.php#L39)):
  - ważnym rok;
  - z flagami `HttpOnly` i `SameSite=Lax`, a przez HTTPS także `Secure`.
- **Powrót na tę samą stronę.** Po zmianie języka serwer wraca na stronę z parametrami, np. `/spot/details/1?x=1`. Przyjmuje tylko ścieżki tej aplikacji ([LocalPath](../src/Service/LocalPath.php)). Adresy `//evil.com`, `https://evil.com` i sam `/language` kończą się powrotem na `/`.
- **Bez zgadywania języka.** Aplikacja nie czyta nagłówka `Accept-Language`. Bez ciasteczka zawsze obowiązuje polski, więc ta sama strona wygląda tak samo w każdej przeglądarce, dopóki użytkownik sam nie zmieni języka.
- **Atrybut `lang`.** `<html lang>` zawsze ma język tekstów strony. Zniknęły też polskie wstawki z `lang="pl"` na angielskich stronach logowania.

## Walidacja i komunikaty błędów

- **Te same klucze na serwerze i w przeglądarce.** Na przykład `validation.title_length` sprawdza [SpotController](../src/Controller/SpotController.php) i [spot-form.js](../public/js/modules/spot-form.js). Komunikat jest identyczny niezależnie od tego, która strona go pokazała.
- **Błędy HTTP.** Strony błędów 400–429 i strona 500 są w wybranym języku. Odpowiedzi JSON (`{"error": "…"}`) dla Fetch API też.
- **Pozostałe komunikaty serwera:**
  - wygasły token CSRF;
  - limit prób logowania (429);
  - wygaśnięcie sesji: `UserSession` zapisuje w sesji klucz i parametry, a tekst powstaje przy wyświetleniu.
- **Błędy zdjęć.** [LocalImageStorage](../src/Service/LocalImageStorage.php) zgłasza `UserFacingException` z kluczem komunikatu, a kontroler pokazuje go w formularzu. Inne wyjątki, np. błąd bazy, nie trafiają do widoku.

## Powiadomienia w języku czytającego

Powiadomienie czyta inna osoba niż ta, która je spowodowała, i może używać innego języka. Dlatego baza zapisuje klucz tekstu i parametry, a nie gotowe zdanie ([migracja 26](../database/26-notification-message-keys.sql)):

- **Kolumny.** `message_key` to klucz z katalogu, np. `notification.pending_report`. `message_params` to obiekt JSONB z parametrami, np. tytułem spotu i powodem decyzji.
- **Tekst przy wyświetleniu.** Zdanie powstaje dopiero przy wyświetleniu: w nagłówku, na stronie powiadomień i w odpowiedzi `GET /notifications/unread`. Na przykład moderator z interfejsem po angielsku widzi „New report for the spot “Wiadukt kolejowy nad Bobrem” is awaiting moderation. (#4)”, a administrator z polskim widzi to samo powiadomienie po polsku. Data też ma format języka czytającego.
- **Istniejące wiersze.** Migracja zamienia stare zdania z 16 znanych szablonów (polskich i angielskich) na klucz i parametry. Tekst spoza szablonów zostaje bez zmian jako parametr klucza `notification.legacy`.
- **Ograniczenia w bazie i idempotentność.** Ograniczenia `CHECK` pilnują formatu klucza i tego, że parametry są obiektem JSON. Migrację można uruchomić ponownie.
- **Bez duplikatów.** To samo powiadomienie (klucz i parametry) nie trafia do moderatora dwa razy.

## Liczby, daty i nazwy z bazy

- **Liczba mnoga.** [Translator::plural()](../src/I18n/Translator.php#L71) i `tPlural()` w JavaScripcie mają te same reguły: 1 głos, 2–4 głosy (także 22–24), 5–21 głosów (także 12–14). Po oddaniu głosu skrypt zmienia też słowo przy liczniku.
- **Daty.** Format daty jest w katalogu: `format.date` i `format.datetime`. Po polsku to „08.12.2026 12:13”, po angielsku „Dec 8, 2026, 12:13 PM”.
- **Kategorie, role i typy zgłoszeń.** Kody w bazie i adresach URL się nie zmieniają (`Nature`, `moderator`, `location`). Nazwy w interfejsie pochodzą z kluczy `category.nature`, `role.moderator` i `report.type.location`.
- **Wyszukiwanie w Explore.** Fraza pasuje do kodu kategorii i do jej nazwy w języku strony: „Góry” po polsku, „Mountains” po angielsku ([explore-filters.js](../public/js/explore-filters.js#L173)).

## Czego się nie tłumaczy

- **Treści od użytkowników.** Tytuły i opisy spotów, bio, powody decyzji moderacji i opisy zgłoszeń wyświetlają się tak, jak je wpisano.
- **Nazwy własne.** Nazwa serwisu SpotScout i przypis „© OpenStreetMap” na mapie.
- **Komunikaty dla programisty.** Wpisy w logu (`error_log`), wyjątki programistyczne (np. `InvalidArgumentException` dla nieznanej roli) i komentarze w kodzie.

## Jak dodać tekst albo język

1. **Nowy tekst.** Dodaj klucz do obu katalogów i pobierz tekst:
   - w widoku przez `Lang::text()`;
   - w kontrolerze przez `$this->text()`;
   - w skrypcie przez `t()`. Klucz dla skryptu musi mieć prefiks `js.` albo `validation.`.
2. **Nowy język:**
   - dopisz jego kod do `Locale::SUPPORTED`;
   - dodaj liczbę form liczby mnogiej do `Translator::PLURAL_FORMS` i regułę do `pluralFormIndex()` w PHP i w [i18n.js](../public/js/modules/i18n.js);
   - utwórz katalog `translations/<kod>.php` z tymi samymi kluczami. Przycisk w przełączniku pojawi się sam, bo widok tworzy przyciski z `Locale::SUPPORTED`.

## Kontrola tłumaczeń

Skrypt [bin/check-translations.php](../bin/check-translations.php) sprawdza:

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

Skanowanie kodu JavaScript dzieli z [bin/check-code-style.php](../bin/check-code-style.php) lekser z [bin/lib/javascript-source.php](../bin/lib/javascript-source.php), więc żaden z tych skryptów nie ma własnej kopii.

```bash
docker compose exec php php bin/check-translations.php
```

## Weryfikacja tłumaczeń

- **Kontrola [bin/check-translations.php](../bin/check-translations.php):** 501 kluczy w obu językach, 106 sprawdzonych plików, 0 naruszeń.
- **Test tłumaczeń** (97 sprawdzeń na świeżych danych demo):
  - przełącznik: ciasteczko i jego flagi, powrót na tę samą stronę z parametrami, 403 bez tokenu, 400 dla nieznanego języka, 405 dla GET, odrzucone obce adresy powrotu, brak zgadywania języka z `Accept-Language`;
  - 16 stron gościa, użytkownika, moderatora i administratora w obu językach: `<html lang>` i tekst z właściwego katalogu, bez tekstu z drugiego;
  - walidacja na serwerze (rejestracja, logowanie, token CSRF, formularz spotu), strony błędów 400, 401, 403, 404 i 405 oraz błędy JSON w obu językach;
  - powiadomienie o zgłoszeniu: w bazie klucz i parametry, moderator z angielskim czyta je po angielsku, a administrator z polskim po polsku, z datą w formacie swojego języka;
  - e-maile w Mailpit: powitalny i o próbie rejestracji na zajęty adres, w języku osoby, która się rejestruje;
  - liczba mnoga dla 0, 1, 2, 4, 5, 12, 22, 25, 101 i 112;
  - migracja 26 na kopii starej tabeli: zamiana znanych szablonów, `notification.legacy` dla pozostałych, usunięcie kolumny `message` i ponowne uruchomienie bez błędu;
  - w przeglądarce: walidacja rejestracji i formularza spotu, licznik znaków, opis przełącznika motywu, stan paginacji, wyszukiwanie po nazwie kategorii, przełączanie z JavaScriptem i bez niego oraz forma słowa przy liczniku po oddaniu głosu.
- **Migawki stron.** Zapisałem 117 odpowiedzi aplikacji (te same scenariusze co w [Weryfikacji braku replikacji](jakosc-kodu.md#weryfikacja-braku-replikacji)) po polsku i po angielsku:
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
  - [bin/check-code-style.php](../bin/check-code-style.php): 0 naruszeń w 142 plikach;
  - [bin/check-duplicates.php](../bin/check-duplicates.php): 0 powtórzonych bloków w 139 plikach.
