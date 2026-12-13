# JavaScript i Fetch API

[← README](../README.md)

- [JavaScript w projekcie](#javascript-w-projekcie)
- [Fetch API (AJAX)](#fetch-api-ajax)

## JavaScript w projekcie

JavaScript w przeglądarce odpowiada za:

- walidację formularzy;
- filtrowanie i paginację listy spotów;
- mapy, galerie i okna dialogowe;
- kadrowanie awatara;
- komunikację z serwerem przez Fetch API.

Nie ma bundlera ani zależności z npm. Jedyna biblioteka to Leaflet z CDN, używany do map.

### Moduły

Kod jest podzielony na moduły ES (`<script type="module">`), które przeglądarka obsługuje natywnie. Każda strona ładuje jeden plik wejściowy. Plik wejściowy importuje potrzebne moduły wspólne z [public/js/modules/](../public/js/modules) i łączy je z elementami strony. Moduły nie tworzą zmiennych globalnych i zawsze działają w trybie strict. Dane z PHP trafiają do skryptu przez `<script type="application/json">` i [readPageData()](../public/js/modules/page-data.js#L6).

| Moduł wspólny | Odpowiada za | Używają |
|---|---|---|
| [form-validation.js](../public/js/modules/form-validation.js) | walidacja formularzy, wspólny wygląd komunikatów, liczenie znaków jak `mb_strlen`, reguła długości z limitem z atrybutu `maxlength` (`maxLengthRule()`), sprawdzanie zdjęć | wszystkie formularze |
| [map.js](../public/js/modules/map.js) | mapa z kafelkami OpenStreetMap, wybór lokalizacji kliknięciem, klawiszem Enter (środek widoku) albo wpisanymi współrzędnymi, pinezka z fokusem nad innymi, odczyt i sprawdzenie współrzędnych | dodawanie i edycja spotu, szczegóły, zgłoszenie, Explore, panel moderacji |
| [dialog.js](../public/js/modules/dialog.js) | otwieranie i zamykanie okien `<dialog>`, potwierdzenie przed usunięciem | szczegóły spotu, profil, edycja, panel moderacji |
| [carousel.js](../public/js/modules/carousel.js) | przewijanie zdjęć w kółko | galeria spotu, galerie i podgląd w panelu moderacji |
| [spot-form.js](../public/js/modules/spot-form.js) | formularz spotu (`initSpotForm()`: licznik znaków, mapa zsynchronizowana z polami współrzędnych, walidacja) i reguły nazwy, opisu, kategorii, lokalizacji oraz powodu od moderacji | dodawanie i edycja spotu, szczegóły spotu, rozwiązywanie zgłoszeń kategorii |
| [char-counter.js](../public/js/modules/char-counter.js) | licznik znaków pól z `maxlength` | dodawanie i edycja spotu, opis profilu |
| [page-data.js](../public/js/modules/page-data.js) | odczyt danych przekazanych przez widok PHP | Explore, szczegóły spotu, profil, panel moderacji |
| [http.js](../public/js/modules/http.js) | żądania Fetch API z odpowiedzią JSON: limit czasu, anulowanie, komunikaty dla statusów HTTP | upvote, zakładki, powiadomienia |
| [action-feedback.js](../public/js/modules/action-feedback.js) | stan ładowania przycisku i komunikat o wyniku żądania | upvote, zakładki, powiadomienia |
| [toggle-button.js](../public/js/modules/toggle-button.js) | przełącznik spotu przez Fetch API: jedna obsługa formularza (delegacja zdarzeń, stan ładowania, komunikaty) i stan przycisku z etykiet `data-*` | upvote, zakładki |

| Plik strony | Strona | Zachowanie |
|---|---|---|
| [register.js](../public/js/register.js), [login.js](../public/js/login.js) | rejestracja, logowanie | walidacja formularza |
| [explore.js](../public/js/explore.js) | Explore | łączy [explore-map.js](../public/js/explore-map.js) (pinezki), [explore-filters.js](../public/js/explore-filters.js) (wyszukiwanie, kategorie, minimalna liczba głosów, sortowanie, promień od punktu na mapie) i [explore-pagination.js](../public/js/explore-pagination.js) (strony kart) |
| [add-spot.js](../public/js/add-spot.js), [edit-spot.js](../public/js/edit-spot.js) | dodawanie i edycja spotu | wspólny `initSpotForm()`: wybór lokalizacji na mapie albo przez wpisanie współrzędnych (pinezka podąża za polami), licznik znaków, walidacja; dodawanie sprawdza też zdjęcia, edycja powód zmian i usuwanie zdjęć |
| [spot-details.js](../public/js/spot-details.js) | szczegóły spotu | galeria i podgląd, zgłoszenie z mapą proponowanej lokalizacji, usuwanie zdjęć, dodawanie zdjęć z limitem 5 własnych |
| [profile.js](../public/js/profile.js) | profil | edycja opisu, kadrowanie awatara na `<canvas>` (przeciąganie i powiększenie), potwierdzenie usunięcia spotu |
| [admin-moderation.js](../public/js/admin-moderation.js) | panele administratora i moderatora | mapy oczekujących spotów i zgłoszeń, galerie z podglądem, walidacja powodów i wiadomości |
| [upvotes.js](../public/js/upvotes.js), [bookmarks.js](../public/js/bookmarks.js), [site-header.js](../public/js/site-header.js), [theme.js](../public/js/theme.js) | wiele stron | upvote, zakładki i powiadomienia przez Fetch API, wysokość nagłówka, ponowne wczytanie strony przywróconej przyciskiem Wstecz, przełącznik motywu |

Jedynym zwykłym skryptem jest krótki skrypt motywu wpisany w `<head>` ([head.html.php](../public/views/partials/head.html.php#L23)). Musi ustawić motyw przed pierwszym wyświetleniem strony, a moduły uruchamiają się dopiero po wczytaniu dokumentu (szczegóły w sekcji [Motyw jasny i ciemny](wyglad.md#motyw-jasny-i-ciemny)). Leaflet ładuje się z `defer`, więc nie blokuje wyświetlania strony. Mimo to wykonuje się przed modułami, które korzystają z obiektu `L`.

```mermaid
flowchart LR
    explore[explore.js] --> exploreMap[explore-map.js]
    explore --> filters[explore-filters.js]
    explore --> pagination[explore-pagination.js]
    pages[add-spot.js / edit-spot.js] --> spotForm[spot-form.js]
    spotForm --> map[map.js]
    details[spot-details.js] --> map
    details --> spotForm
    details --> dialog[dialog.js]
    details --> carousel[carousel.js]
    moderation[admin-moderation.js] --> carousel
    moderation --> spotForm
    exploreMap --> map
    spotForm --> validation[form-validation.js]
    pages --> validation
    details --> validation
    moderation --> validation
    auth[register.js / login.js] --> validation
    profile[profile.js] --> validation
    profile --> dialog
    toggles[upvotes.js / bookmarks.js] --> toggle[toggle-button.js]
    toggle --> feedback[action-feedback.js]
    toggles --> http[http.js]
    header[site-header.js] --> feedback
    header --> http
    feedback --> http
```

### Obsługa zdarzeń

| Zdarzenie | Gdzie | Do czego |
|---|---|---|
| `submit` | [walidacja](../public/js/modules/form-validation.js#L135), [upvote i zakładki](../public/js/modules/toggle-button.js#L36), [oznaczanie powiadomień](../public/js/site-header.js#L176), [potwierdzenia](../public/js/modules/dialog.js#L35) | zatrzymanie formularza z błędami albo wysłanie go przez Fetch API. Upvote i zakładki obsługuje jeden nasłuchiwacz na dokumencie dla wszystkich kart (delegacja zdarzeń) |
| `input`, `change` | [walidacja](../public/js/modules/form-validation.js#L153), [filtry Explore](../public/js/explore-filters.js#L112), licznik znaków | komunikat znika w trakcie poprawiania pola; wyniki filtrują się podczas pisania |
| `click` | mapy Leaflet, galerie, okna `<dialog>`, paginacja | wybór lokalizacji, przewijanie zdjęć, zamknięcie podglądu kliknięciem w tło |
| `toggle` | [powiadomienia](../public/js/site-header.js#L82), panel filtrów | pobranie powiadomień przy otwarciu `<details>`, anulowanie żądania przy zamknięciu |
| `visibilitychange` | [powiadomienia](../public/js/site-header.js#L88) | odświeżenie licznika na dzwonku po powrocie do karty przeglądarki |
| `keydown` | [panel moderacji](../public/js/admin-moderation.js#L80), [mapy](../public/js/modules/map.js#L78), [kadr awatara](../public/js/profile.js#L96), [menu nagłówka](../public/js/site-header.js#L209) | podgląd zdjęcia klawiszem Enter lub spacją, wybór punktu na mapie klawiszem Enter, przesuwanie kadru strzałkami, zamknięcie menu klawiszem Escape |
| `focusin`, `focusout` | [pinezki](../public/js/modules/map.js#L51) | pinezka z fokusem wysuwa się nad sąsiednie |
| `pointerdown`, `pointermove`, `pointerup`, `pointercancel` | [kadrowanie awatara](../public/js/profile.js#L92) | przeciąganie kadru myszą, palcem lub rysikiem |
| `resize`, `scroll` (`passive`) | [panel filtrów](../public/js/explore-filters.js#L99) | pozycja panelu pod przyciskiem |
| `change` na `matchMedia` | [motyw](../public/js/theme.js#L56) | motyw systemowy zmieniony przy otwartej stronie |
| `storage` | [motyw](../public/js/theme.js#L62) | motyw zmieniony w innej karcie tej samej witryny |
| `pageshow` (`persisted`) | [nagłówek](../public/js/site-header.js#L227) | strona zalogowanego użytkownika przywrócona przyciskiem Wstecz z bfcache wczytuje się ponownie (patrz [Wylogowanie](logowanie-i-role.md#wylogowanie)) |
| własne zdarzenie `spot-upvote-updated` | [wysyłane](../public/js/upvotes.js#L37), [odbierane](../public/js/explore-filters.js#L88) | po głosie filtry i sortowanie uwzględniają nową liczbę głosów, bez wiązania modułów ze sobą |
| własne zdarzenie `spot-bookmark-updated` | [wysyłane](../public/js/bookmarks.js#L30), [odbierane](../public/js/profile.js#L250) | licznik w nagłówku „Zapisane spoty” na profilu |

### Manipulacja DOM

- Treść od użytkowników trafia do strony wyłącznie przez `textContent` i `document.createElement()`. W kodzie nie ma `innerHTML`, więc tytuł spotu ani treść powiadomienia nie mogą wstrzyknąć HTML.
- Skrypty budują z elementów DOM:
  - listę powiadomień z ukrytymi polami formularza „oznacz jako przeczytane” ([site-header.js](../public/js/site-header.js#L95));
  - przyciski paginacji z `aria-current` ([explore-pagination.js](../public/js/explore-pagination.js#L67));
  - komunikaty błędów pól;
  - podpis autora zdjęcia z linkiem do profilu;
  - dymki na mapie.
- Sortowanie przestawia istniejące karty przez `appendChild()` ([explore-filters.js](../public/js/explore-filters.js#L246)), bez ponownego tworzenia HTML. Filtry i paginacja ukrywają karty atrybutem `hidden`.
- Stan interfejsu jest widoczny dla czytników ekranu dzięki atrybutom:
  - `aria-invalid` i `aria-describedby` przy błędach;
  - `aria-pressed` na przyciskach upvote i zakładki oraz na przełączniku motywu;
  - `aria-busy` podczas żądania Fetch.
- Fraza i kategorie trafiają do adresu przez `history.replaceState()`, bez przeładowania strony.
- Wysokość nagłówka trafia do zmiennej CSS `--site-header-height` przez `ResizeObserver`.

### Walidacja po stronie klienta

[enableValidation()](../public/js/modules/form-validation.js#L124) przyjmuje formularz i listę reguł. Komunikat błędu jest tym samym elementem, który renderuje serwer ([FormErrors](../src/View/FormErrors.php)):

- `<p class="field-error" id="{pole}-error">` pod polem;
- `aria-invalid="true"` na polu;
- identyfikator komunikatu na początku `aria-describedby`.

Błąd z JavaScriptu i błąd z serwera wyglądają więc tak samo, a czytnik ekranu odczyta każdy z nich przy wejściu w pole.

- **Kiedy pojawia się błąd:**
  - przy wysłaniu formularza sprawdzane są wszystkie pola, a fokus trafia do pierwszego błędnego;
  - po opuszczeniu zmienionego pola sprawdzane jest to pole;
  - podczas pisania błąd znika, gdy wartość stanie się poprawna.

  Komunikat z serwera, którego przeglądarka nie może sprawdzić (np. „Ta nazwa użytkownika jest już zajęta”), znika dopiero po zmianie pola.
- **Te same reguły co na serwerze:**
  - długość liczona w znakach przez [charLength()](../public/js/modules/form-validation.js#L24), czyli `[...value].length` zamiast `length`. Emoji to 1 znak, jak w `mb_strlen()`;
  - tekst przycinany tymi samymi znakami co `trim()` w PHP ([fieldText()](../public/js/modules/form-validation.js#L32));
  - te same komunikaty co w kontrolerach;
  - limity długości reguły czytają z atrybutu `maxlength` ([maxLengthRule()](../public/js/modules/form-validation.js#L53)), który widok ustawia ze stałej kontrolera. Limit jest więc zapisany tylko w PHP.
- **Działanie bez JavaScriptu:** skrypt sam dodaje `novalidate`. Bez JavaScriptu działają więc atrybuty HTML (`required`, `maxlength`, `type="email"`) i walidacja na serwerze. Serwer zawsze sprawdza wszystkie dane, a walidacja w przeglądarce tylko pokazuje błąd przed wysłaniem.

| Formularz | Reguły w przeglądarce | Odpowiednik na serwerze |
|---|---|---|
| Rejestracja | nazwa 1–100 znaków; e-mail ≤ 100 znaków w poprawnym formacie (Constraint Validation API, a wzorzec dodatkowo odrzuca np. `a@localhost`, jak `FILTER_VALIDATE_EMAIL`); hasło od 8 znaków do 72 bajtów (`TextEncoder`); zgodne hasła; akceptacja regulaminu | [SecurityController::register()](../src/Controller/SecurityController.php#L99) |
| Logowanie | login i hasło niepuste; `maxlength` 255 i 4096 | [SecurityController::login()](../src/Controller/SecurityController.php#L60) (dane sprawdza tylko serwer) |
| Dodanie spotu | nazwa 1–150 znaków, opis ≤ 2000, co najmniej jedna kategoria, 1–5 zdjęć JPEG/PNG po ≤ 5 MB, lokalizacja na mapie | [readSpotForm()](../src/Controller/SpotController.php#L564), [LocalImageStorage](../src/Service/LocalImageStorage.php#L50), [ImageFileValidator](../src/Service/ImageFileValidator.php#L32) |
| Edycja spotu | jak wyżej (bez zdjęć) oraz szerokość −90…90 i długość −180…180; powód zmian, gdy edytuje moderacja | [SpotController::edit()](../src/Controller/SpotController.php#L135) |
| Zgłoszenie spotu | typ; pinezka dla typu „Lokalizacja”; co najmniej jedno zdjęcie dla typu „Zdjęcie”; opis 1–2000 znaków | [SpotController::report()](../src/Controller/SpotController.php#L183) |
| Dodawanie zdjęć do spotu | jak przy dodaniu spotu oraz limit 5 własnych zdjęć przy spocie (liczba wolnych miejsc w `data-remaining-slots`) | [contribute()](../src/Controller/SpotController.php#L202) |
| Opis profilu, awatar | opis ≤ 500 znaków; awatar to JPEG/PNG, który przeglądarka potrafi wyświetlić | [ProfileController](../src/Controller/ProfileController.php#L58) |
| Usunięcie spotu lub zdjęcia, moderacja, zgłoszenia | powód lub wiadomość 1–1000 znaków; co najmniej jedna kategoria przy zmianie kategorii | [deletePhoto()](../src/Controller/SpotController.php#L160), [ModerationController](../src/Controller/ModerationController.php#L58) |

Przy błędzie zdjęcia komunikat serwera jest poprzedzony nazwą pliku, np. `duze.png: Zdjęcie musi mieć maksymalnie 5 MB.` Przeglądarka sprawdza rozmiar, rozszerzenie i typ pliku. To, czy plik jest naprawdę obrazem i czy nie ma za dużych wymiarów, sprawdza serwer (patrz [Przesyłanie zdjęć](bezpieczenstwo.md#przesyłanie-zdjęć)). Akceptację regulaminu przy rejestracji sprawdza teraz także serwer, bo atrybut `required` da się obejść.

### Fetch API

Upvote, zakładki i powiadomienia komunikują się z serwerem bez przeładowania strony. Opis endpointów, statusów HTTP i stanów interfejsu jest w sekcji [Fetch API (AJAX)](#fetch-api-ajax).

### Pamięć podręczna przeglądarki

Moduły importują inne pliki bez parametru wersji (`?v=…`). Dlatego nginx wysyła dla plików `.js` i `.css` nagłówek `Cache-Control: no-cache` ([spotscout-app.conf](../docker/nginx/snippets/spotscout-app.conf)). Przeglądarka przy każdym wczytaniu sprawdza, czy plik się zmienił (odpowiedź `304`, gdy nie), więc po zmianie kodu nie zostaje stara wersja modułu. W istniejącym środowisku nową konfigurację włącza `docker compose up -d --build server` (usługa z nginx nazywa się `server`).

### Weryfikacja

Zachowanie sprawdzono w Chrome bez interfejsu (Playwright) na bazie z danymi demonstracyjnymi:

- 21 stron otwartych jako gość, użytkownik, moderator i administrator, bez błędów w konsoli;
- każdy formularz z tabeli wysłany z błędnymi danymi, potem poprawiony i wysłany poprawnie;
- filtry, sortowanie i paginacja Explore;
- upvote i powiadomienia przez Fetch API;
- galerie, okna dialogowe i kadrowanie awatara;
- przełącznik motywu;
- strona z wyłączonym JavaScriptem.

## Fetch API (AJAX)

Cztery częste i drobne akcje wysyłają żądanie przez Fetch API, a interfejs aktualizuje się danymi z odpowiedzi JSON, bez przeładowania strony. Użytkownik zostaje w tym samym miejscu:

- przy przewiniętej liście spotów;
- z otwartym menu powiadomień;
- z ustawionymi filtrami.

Formularze z plikami i dłuższe procesy (dodanie spotu, edycja, moderacja) wysyłają się zwykłym POST-em z przekierowaniem (wzorzec Post/Redirect/Get).

### Endpointy

| Akcja | Żądanie | Dane wysyłane | Odpowiedź 200 (JSON) | Co się zmienia w interfejsie |
|---|---|---|---|---|
| Lista powiadomień | `GET /notifications/unread` | brak | `{"count": 2, "notifications": [{"id": 7, "message": "…", "createdAt": "2026-12-04T10:00:00+00:00", "createdAtLabel": "04.12.2026 10:00"}]}` | lista w menu i licznik na dzwonku ([site-header.js](../public/js/site-header.js#L149)) |
| Oznaczenie jako przeczytane | `POST /notifications/read` | `_csrf_token`, `notification_ids[]` | `{"marked": 2, "count": 0}` | pusta lista i ukryty licznik ([site-header.js](../public/js/site-header.js#L176)). Gdy `count > 0` (w międzyczasie przyszło nowe powiadomienie), menu od razu je pobiera |
| Upvote | `POST /spot/upvote/{id}` | `_csrf_token` | `{"upvoted": true, "count": 4}` | przycisk, licznik głosów, filtr i sortowanie Explore ([upvotes.js](../public/js/upvotes.js#L41)) |
| Zakładka | `POST /spot/bookmark/{id}` | `_csrf_token` | `{"bookmarked": true}` | przycisk i licznik „Zapisane spoty” na profilu ([bookmarks.js](../public/js/bookmarks.js#L17)) |

Serwer odpowiada JSON-em, gdy żądanie ma nagłówek `Accept: application/json` ([AppController::wantsJson()](../src/Controller/AppController.php#L99)). Te same adresy obsługują zwykłe formularze. Bez JavaScriptu akcje działają przez POST z przekierowaniem, a lista powiadomień jest renderowana w nagłówku przez serwer.

### Statusy HTTP i to, co widzi użytkownik

| Status | Kiedy | Odpowiedź serwera | Komunikat w interfejsie |
|---|---|---|---|
| 200 | sukces | dane z tabeli powyżej | np. „Dodano upvote.”, „Zapisano spot.”; znika po 4 s |
| 401 | sesja wygasła albo wylogowanie w innej karcie | `{"error": "Ta funkcja jest dostępna po zalogowaniu."}` | „Sesja wygasła. Zaloguj się ponownie.” z linkiem do logowania |
| 403 | zły albo wygasły token CSRF | `{"error": "Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. …"}` | komunikat z serwera |
| 404 | spot nie istnieje albo użytkownik nie może go zobaczyć | `{"error": "Spot o tym identyfikatorze nie istnieje."}` | komunikat z serwera |
| 405 | zła metoda HTTP | `{"error": "…"}` i nagłówek `Allow` | interfejs zawsze używa właściwej metody |
| 409 | głos na spot oczekujący na weryfikację | `{"error": "Spot oczekuje na weryfikację i nie można go jeszcze oceniać."}` | komunikat z serwera |
| 500 | błąd serwera, np. brak połączenia z bazą | `{"error": "Wystąpił nieoczekiwany błąd serwera. …"}` ([index.php](../public/index.php#L60)) | „Błąd serwera (HTTP 500). Spróbuj ponownie za chwilę.” |
| brak odpowiedzi | brak sieci albo wyłączony serwer | brak | „Brak połączenia z serwerem. Sprawdź internet i spróbuj ponownie.” |
| brak odpowiedzi | serwer nie odpowiada przez 10 s | brak | „Serwer nie odpowiada. Spróbuj ponownie za chwilę.” |
| 200 bez poprawnego JSON | np. strona błędu serwera pośredniczącego | brak | „Serwer zwrócił nieprawidłową odpowiedź.” |

### Jak działa żądanie

- **Wspólna funkcja:** wszystkie żądania przechodzą przez [requestJson()](../public/js/modules/http.js#L40), która:
  - ustawia `Accept: application/json`, `credentials: 'same-origin'` i `cache: 'no-store'`;
  - odczytuje JSON i przy statusie spoza 2xx rzuca `HttpError` ze statusem i komunikatem z powyższej tabeli ([errorMessage()](../public/js/modules/http.js#L95)).

  Każdy plik sprawdza jeszcze strukturę danych przed użyciem, np. czy `upvoted` to wartość logiczna, a `count` liczba całkowita.
- **Stan ładowania:**
  - przycisk zablokowany (bez podwójnego wysłania), z atrybutem `aria-busy` i animowaną ikoną;
  - komunikat „Zapisywanie głosu…” albo „Zapisywanie…”;
  - w menu napis „Ładowanie powiadomień…”;
  - przycisk „Oznacz jako przeczytane” zablokowany do czasu odpowiedzi.
- **Sukces i błąd:**
  - komunikat sukcesu ma `role="status"` i znika po 4 s ([action-feedback.js](../public/js/modules/action-feedback.js));
  - błąd ma `role="alert"` i zostaje do następnej próby;
  - błąd w menu powiadomień ma przycisk „Spróbuj ponownie”, a przy wygasłej sesji link do logowania;
  - stan przycisku i liczniki zmieniają się dopiero po udanej odpowiedzi, więc błąd nie zostawia fałszywego stanu.
- **Limit czasu i anulowanie:**
  - żądanie przerywa się po 10 s (`AbortController`);
  - ponowne otwarcie menu anuluje poprzednie pobieranie, więc starsza odpowiedź nie nadpisze nowszej;
  - zamknięcie menu i oznaczanie jako przeczytane też anulują trwające pobieranie listy.
- **Odświeżenie w tle:** po powrocie do karty przeglądarki (`visibilitychange`, najwyżej raz na 30 s) licznik na dzwonku pobiera się ponownie, bez komunikatu ładowania.
- **Bezpieczeństwo:**
  - żądania POST wysyłają token CSRF z formularza (`FormData`);
  - dane z odpowiedzi trafiają do strony przez `textContent`;
  - zakładki sprawdzają teraz, czy użytkownik może zobaczyć spot. Wcześniej dało się zapisać cudzy spot oczekujący na weryfikację, podając jego identyfikator. Teraz serwer zwraca 404, tak jak przy upvote.

Przykłady do sprawdzenia (ciasteczko sesji z przeglądarki, token CSRF z formularza na stronie):

```bash
curl -ik -H "Accept: application/json" https://localhost:8443/notifications/unread           # 401 jako JSON bez sesji
curl -ik -H "Accept: application/json" -b "__Host-spotscout_session=…" -d "_csrf_token=…" https://localhost:8443/spot/bookmark/4
curl -ik -H "Accept: application/json" -b "__Host-spotscout_session=…" -d "_csrf_token=zly" https://localhost:8443/spot/upvote/4  # 403 jako JSON
```

### Weryfikacja Fetch API

- **W przeglądarce** (Chrome, Playwright). Odpowiedzi serwera podmieniano, żeby wywołać każdy wiersz tabeli statusów:
  - widoczny stan ładowania przy wstrzymanej odpowiedzi;
  - błąd 500 jako strona HTML i błąd 502;
  - brak sieci i przekroczenie limitu 10 s;
  - niepoprawny JSON;
  - prawdziwe 401, 403, 404 i 409 z serwera;
  - wyścig dwóch żądań listy;
  - ponowienie po błędzie;
  - oznaczenie powiadomień, gdy w trakcie przychodzi nowe;
  - odświeżenie licznika po powrocie do karty.
- **`curl`:** każdy endpoint z każdym statusem, odpowiedź JSON przy wyłączonej bazie (500) oraz przekierowanie dla formularza bez JavaScriptu.
