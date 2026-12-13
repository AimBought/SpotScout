# Design, responsywność i motyw

[← README](../README.md) · Zrzuty ekranu widoków zawiera sekcja [Zrzuty ekranu](../README.md#zrzuty-ekranu) w README.

- [Design](#design)
- [Responsywność](#responsywność)
- [Motyw jasny i ciemny](#motyw-jasny-i-ciemny)

## Design

Interfejs ma jeden spójny język wizualny, dopasowany do tematyki. Lokacje pokazują zdjęcia na kafelkach i w nagłówku spotu, mapa jest w centrum Explore, a akcje są w okrągłych przyciskach na zdjęciu. Całość opiera się na:

- niebieskim kolorze marki;
- pigułkowych przyciskach i etykietach;
- białych kartach z zaokrągleniem 1 rem na jasnoszarym tle (w ciemnym motywie granatowe karty na prawie czarnym tle).

Wszystkie wartości wyglądu są tokenami (zmiennymi CSS) w jednym pliku. Pozostałe arkusze używają wyłącznie tokenów.

### Arkusze CSS

| Plik | Zawartość |
|---|---|
| [tokens.css](../public/css/tokens.css) | tokeny: kolory (jasny i ciemny motyw), czcionka i skala rozmiarów, odstępy, rozmiary elementów, promienie, cienie, czas animacji, warstwy (`z-index`) |
| [base.css](../public/css/base.css) | czcionka Inter (`@font-face`), elementy HTML, nagłówki, linki, fokus, klasy pomocnicze |
| [layout.css](../public/css/layout.css) | kontener strony, nagłówek z wyszukiwarką, panelem filtrów i powiadomieniami, dolna nawigacja, stopka, strony powitania i logowania |
| [components.css](../public/css/components.css) | komponenty wielokrotnego użytku (tabela niżej) |
| [pages.css](../public/css/pages.css) | style poszczególnych widoków: Explore, szczegóły spotu, formularze spotu, profil, powiadomienia, panele moderacji, strona błędu |

[head.html.php](../public/views/partials/head.html.php) ładuje je w tej kolejności, więc każdy kolejny arkusz korzysta z poprzednich. Każdy selektor jest zdefiniowany w jednym pliku, a ta sama właściwość tego samego selektora nie powtarza się. W CSS nie ma `!important`.

### Paleta

| Token | Jasny motyw | Ciemny motyw | Zastosowanie |
|---|---|---|---|
| `--color-brand` | `#2563eb` | `#60a5fa` | linki, ikony, obramowania i tekst aktywnych elementów, fokus |
| `--color-brand-fill` | `#2563eb` | `#2563eb` | tło pod białym tekstem: przyciski główne, zaznaczone pigułki, aktywna strona paginacji, przycisk „Dodaj” |
| `--color-text` | `#182230` | `#f7f9fc` | tekst |
| `--color-muted` | `#667085` | `#94a3b8` | tekst pomocniczy, metadane |
| `--color-surface` | `#ffffff` | `#1e293b` | karty, nagłówek, okna |
| `--color-background` | `#f4f7fb` | `#0f172a` | tło strony i pól formularzy |
| `--color-border` | `#e2e8f0` | `#334155` | obramowania |
| `--color-danger` | `#b42318` | `#fda29b` | błędy, usuwanie |
| `--color-success` | `#067647` | `#75e0a7` | potwierdzenia, status „Zatwierdzony” |
| `--color-warning` | `#805b00` | `#fedf89` | status „Oczekuje na weryfikację” |
| `--color-on-image`, `--color-chip` | biały, jasny chip | bez zmian | tekst i etykiety na zdjęciach |

Każdy kolor statusu ma też tło (`-surface`) i obramowanie (`-border`). W ciemnym motywie są wyliczane przez `color-mix()`, więc pozostają czytelne na ciemnym tle. Kolor marki ma dwa tokeny, bo w ciemnym motywie jeden odcień nie wystarcza do tekstu i do tła przycisków (patrz [Kontrast w obu motywach](#kontrast-w-obu-motywach)).

### Typografia

- **Czcionka:** Inter, zmienna (grubości 400–800), dostarczana z aplikacją ([public/fonts/inter/](../public/fonts/inter), licencja SIL OFL):
  - dwa pliki `woff2`: znaki łacińskie i łacińskie rozszerzone z polskimi literami, łącznie 133 KB;
  - `font-display: swap` i wstępne wczytanie (`preload`), więc tekst jest widoczny od razu;
  - tekst wygląda tak samo na każdym systemie, a nie raz jak Segoe UI, a raz jak San Francisco.
- **Skala rozmiarów:**

| Token | Rozmiar | Zastosowanie |
|---|---|---|
| `--font-size-2xs` | 11 px | liczniki na ikonach, podpisy dolnej nawigacji |
| `--font-size-xs` | 12 px | etykiety nad tytułami, nagłówki tabel, statusy |
| `--font-size-sm` | 14 px | przyciski, metadane, podpowiedzi, komunikaty |
| `--font-size-base` | 16 px | tekst i pola formularzy (na iPhonie pole poniżej 16 px powiększa stronę) |
| `--font-size-lg` | 18 px | nagłówki sekcji i tytuły kafelków |
| `--font-size-xl` | 20 px | tytuły okien, logo |
| `--font-size-2xl` | 24 px | tytuł wyróżnionego spotu |
| `--font-size-3xl` | 24–36 px (płynnie) | tytuł strony (`h1`) |
| `--font-size-4xl` | 32–48 px | logowanie i rejestracja |
| `--font-size-display` | 30–56 px | strona powitalna |

Grubości (`--font-weight-*`: 400, 500, 600, 700, 800), interlinie (1,2 / 1,4 / 1,6) i odstępy między literami też są tokenami.

### Odstępy, rozmiary i kształty

- **Odstępy:** skala co 4 px, `--space-1` (4 px), `--space-2` (8 px), `--space-3` (12 px), `--space-4` (16 px), `--space-5` (20 px), `--space-6` (24 px), `--space-8` (32 px), `--space-12` (48 px), `--space-16` (64 px), `--space-20` (80 px). `padding`, `margin` i `gap` używają tylko tej skali.
- **Margines i rytm strony:**
  - treść ma 16 px marginesu od krawędzi ekranu, tak samo jak nagłówek;
  - zawartość ma najwyżej 76 rem szerokości;
  - pierwszy element każdej strony jest 24 px pod nagłówkiem.
- **Wysokość elementów sterujących:** przyciski, pola i okrągłe ikony mają 44 px (`--size-control`), czyli minimalny rozmiar celu dotykowego. Zwarte pola w panelu filtrów i paginacji mają 40 px.
- **Promienie:**
  - `--radius-sm` (8 px): pola, miniatury;
  - `--radius-md` (16 px): karty i okna;
  - `--radius-lg` (20 px): wyróżniony spot, dolna nawigacja;
  - `--radius-pill`: przyciski i etykiety;
  - `--radius-round`: awatary i okrągłe przyciski.
- **Cienie i warstwy:** cienie mają role (karta, przycisk na zdjęciu, okno, pływający przycisk). Warstwy `z-index` mają nazwy (`--z-header`, `--z-filter-panel`…), więc kolejność nakładania jest opisana w jednym miejscu.

### Punkty łamania

| Szerokość | Co się zmienia |
|---|---|
| poniżej 30rem (480 px) | wąskie telefony: 2 kolumny kategorii w filtrach, węższe marginesy kafelków, nagłówek publicznego profilu w jednej kolumnie |
| poniżej 48rem (768 px) | telefony: dolna nawigacja zamiast menu w nagłówku (dzwonek powiadomień zostaje w nagłówku), tabela użytkowników jako karty, zakładki paneli w dwóch kolumnach, wyszukiwarka w drugim wierszu, zdjęcie wyróżnionego spotu nad formularzem logowania, jednokolumnowe akcje moderacji |
| 48–70rem | węższy komputer: nawigacja w drugim wierszu nagłówka |
| od 70rem (1120 px) | cały nagłówek w jednym wierszu |
| wysokość poniżej 30rem (np. telefon w poziomie) | nagłówek przewija się ze stroną, a dolna nawigacja pokazuje same ikony (patrz [Responsywność](#responsywność)) |

### Komponenty

| Komponent | Klasy | Gdzie |
|---|---|---|
| Przycisk | `.btn` z wariantami `.btn-primary`, `.btn-outline`, `.btn-danger`, `.btn-block` | wszystkie widoki |
| Okrągły przycisk akcji | `.spot-upvote-button`, `.spot-bookmark-button`, `.spot-delete-icon`, `.spot-gallery-delete` (wspólny kształt, kolory marki albo „danger”) | kafelki, nagłówek spotu, galeria, profil |
| Kafelek spotu | [partials/spot-card.html.php](../public/views/partials/spot-card.html.php): zdjęcie z kategoriami, tytuł, współrzędne, stopka z liczbą głosów (ikona SVG) i „Zobacz spot”, warianty dla Explore, moich spotów (status i powód odrzucenia), zapisanych i publicznego profilu | Explore, profil, publiczny profil |
| Karta | `.content-card`, karty profilu, zgłoszeń i moderacji | wszystkie widoki |
| Etykiety | `.badge` (kategoria na zdjęciu), `.spot-status-badge` z `.status-pending/-rejected/-approved`, `.role-badge`, `.radar-status` (napis nad tytułem), `.eyebrow-label` | kafelki, szczegóły, profil, panele |
| Statystyka w pigułce | `.profile-stat`, `.public-profile-stat`, `.spot-hero-upvote-stat` | profil, publiczny profil, nagłówek spotu |
| Komunikat | `.form-success`, `.form-warning`, `.form-error`/`.form-errors`, `.profile-alert` (kolory statusów) | logowanie, rejestracja, formularze spotu, profil, szczegóły |
| Pole formularza | jedna reguła dla pól tekstowych, list i obszarów tekstu, `.field-error`, `.char-counter`, `.upload-dropzone`, pigułki kategorii | wszystkie formularze |
| Okno dialogowe | `.spot-dialog`, `.gallery-delete-dialog`, `.avatar-dialog` (wspólne tło, cień, zaokrąglenie, tytuł) | szczegóły spotu, profil |
| Podgląd zdjęcia | `.spot-lightbox`, `.pending-image-lightbox`, `.pending-contribution-lightbox` | galeria, panele moderacji |
| Zakładki, tabela, paginacja | `.panel-tabs`, `.admin-table`, `.explore-pagination` | panele, Explore |

### Style inline

Widoki nie mają bloków `<style>` ani atrybutów `style` z wyglądem. Jedyny wyjątek to adres zdjęcia z bazy, przekazywany jako zmienna CSS, np. `style="--spot-card-image: url('…')"`. Wygląd (rozmiar, kadrowanie, tło zastępcze) i tak definiuje arkusz.

JavaScript zmienia styl tylko w dwóch miejscach:

- pozycja panelu filtrów pod przyciskiem, liczona w chwili otwarcia;
- zmienna `--site-header-height` z wysokością nagłówka.

Pozostałe zmiany wyglądu z JavaScriptu to klasy, np. `.is-picking-location` dla kursora wyboru punktu na mapie.

### Weryfikacja designu

- **Skrypt kontrolny** sprawdza 25 reguł. Wynik: wszystkie spełnione.
  - Kolory występują tylko w `tokens.css`.
  - Nie ma `!important`.
  - Rozmiary i grubości czcionki, odstępy, promienie, cienie i warstwy pochodzą z tokenów.
  - Są tylko trzy punkty łamania.
  - Nie ma zdublowanych reguł.
  - Każda klasa z CSS jest używana w widokach albo w JS.
  - Atrybuty `style` są użyte tylko w opisanym wyjątku.
  - Nie ma emoji zamiast ikon.
- **Regresja wizualna.** Porównano zrzuty przed zmianą i po niej:
  - 19 stron w 4 wariantach (komputer i telefon, jasny i ciemny motyw);
  - 7 stanów interfejsu: panel filtrów, menu powiadomień, okno zgłoszenia, edycja opisu, podgląd zdjęcia, formularze z błędami.

  Każdą różnicę obejrzano: zostały tylko zamierzone zmiany z listy niżej.
- **Walidator W3C** (CSS i HTML) nie zgłasza błędów.

Zmiany widoczne po ujednoliceniu:

- czcionka Inter na każdym systemie;
- przyciski i pola o jednej wysokości 44 px;
- margines 16 px na telefonie zamiast 6 px;
- jeden wygląd kafelka na wszystkich listach;
- status spotu wewnątrz kafelka i pełny powód odrzucenia (wcześniej był ucięty);
- ikona SVG zamiast emoji 👍;
- jednakowy odstęp tytułu strony od nagłówka;
- komunikaty w kolorach statusów;
- ciemniejsze tła przycisków usuwania w ciemnym motywie;
- strona powitalna mieści się na ekranie bez przewijania.

## Responsywność

Style są pisane od telefonu w górę (mobile first). Bazowe reguły opisują wąski ekran, a media queries dokładają zmiany dla szerszych ekranów. Układy rozciągają się płynnie między punktami łamania, więc nie są dopasowane do kilku konkretnych urządzeń.

### Widoki na telefonie, tablecie i komputerze

| Widok | Telefon (poniżej 768 px) | Tablet (768–1119 px) | Komputer (od 1120 px) |
|---|---|---|---|
| Explore | wyszukiwarka w drugim wierszu nagłówka, mapa na całą szerokość, kafelki w jednej kolumnie, dolna nawigacja z przyciskiem „Dodaj” | 2–3 kolumny kafelków (zależnie od szerokości), menu konta w drugim wierszu nagłówka, pływający przycisk „Dodaj spot” | 3 kolumny kafelków, cały nagłówek w jednym wierszu, wyższa mapa |
| Szczegóły spotu | przyciski akcji nad tytułem, galeria z wąskimi strzałkami, kafelki informacji jeden pod drugim, formularz zdjęć na całą szerokość | kafelki informacji w 3 kolumnach, przyciski akcji w rogu zdjęcia | jak na tablecie, większa galeria |
| Dodawanie i edycja spotu | pola i mapa na całą szerokość, pigułki kategorii zawijają się | formularz o stałej szerokości na środku | jak na tablecie |
| Profil | awatar nad danymi, przycisk wylogowania w karcie profilu, kafelki w jednej kolumnie | 2–3 kolumny kafelków | 3 kolumny kafelków |
| Panel administratora i moderatora | zakładki w dwóch kolumnach, użytkownicy jako karty z podpisanymi polami, akcje moderacji jedna pod drugą | tabela użytkowników, mapa obok zdjęć oczekującego spotu | jak na tablecie |
| Logowanie, rejestracja, strona główna | zdjęcie wyróżnionego spotu jako pasek nad formularzem | dwie kolumny: formularz i zdjęcie | jak na tablecie |

Na każdej szerokości dostępne są wszystkie funkcje. Na telefonie dzwonek powiadomień jest w nagłówku obok przełącznika motywu, a lista powiadomień otwiera się na całą szerokość pod nagłówkiem. Wylogowanie i przejście do panelu są w karcie profilu.

### Elastyczne układy

- **Siatki dopasowujące liczbę kolumn do szerokości** (`grid-template-columns: repeat(auto-fill, minmax(min(100%, 18rem), 1fr))`). Liczba kolumn wynika z miejsca, bez media query:
  - kafelki spotów ([components.css](../public/css/components.css#L381));
  - kafelki informacji o spocie ([pages.css](../public/css/pages.css#L323));
  - zdjęcia do moderacji ([pages.css](../public/css/pages.css#L996)).

  `min(100%, …)` sprawia, że na wąskim ekranie kolumna nigdy nie jest szersza od kontenera.
- **Flexbox z zawijaniem** (`flex-wrap`): nagłówek ([layout.css](../public/css/layout.css#L71)), akcje, pigułki kategorii, paginacja, statystyki profilu.
- **Kontener strony:** `width: calc(100% - 2rem)` i `max-width: 76rem` ([layout.css](../public/css/layout.css#L8)), czyli 16 px marginesu na telefonie i ograniczona szerokość tekstu na dużym ekranie.
- **Płynne rozmiary `clamp()`:**
  - tytuły ([tokens.css](../public/css/tokens.css#L78));
  - wewnętrzne marginesy kart i okien;
  - wysokość mapy (`min(52vh, 520px)`) i galerii (`min(62vh, 40rem)`).
- **Proporcje i kadrowanie:**
  - `aspect-ratio: 1` dla kadrowania awatara ([pages.css](../public/css/pages.css#L731));
  - `object-fit: cover`/`contain` dla zdjęć;
  - `minmax(0, 1fr)` w siatkach, żeby długi tekst (np. adres e-mail) nie rozpychał kolumny.
- **Mapy w osobnym kontekście nakładania** (`isolation: isolate`, [components.css](../public/css/components.css#L1068)): pinezki nie przykrywają pływającego przycisku ani nagłówka.

### Media queries i ich uzasadnienie

| Zapytanie | Gdzie | Co zmienia i dlaczego |
|---|---|---|
| `width < 48rem` | [layout.css](../public/css/layout.css#L829), [components.css](../public/css/components.css#L1121), [pages.css](../public/css/pages.css#L1171) | Telefon. Menu w nagłówku nie zmieściłoby się obok wyszukiwarki, więc zastępuje je dolna nawigacja w zasięgu kciuka. Tabela i zakładki paneli zamieniają się w karty i dwie kolumny, bo w bok nic się nie przewija. Akcje w kolumnie |
| `width >= 48rem` | [layout.css](../public/css/layout.css#L772), [pages.css](../public/css/pages.css#L1158) | Tablet i komputer: menu konta w nagłówku, wyższa mapa, dwie kolumny w karcie oczekującego spotu |
| `48rem <= width < 70rem` | [layout.css](../public/css/layout.css#L802) | Węższy komputer i tablet poziomo: logo, wyszukiwarka, dzwonek i menu konta nie mieszczą się w jednym wierszu, więc menu przechodzi do drugiego |
| `width < 30rem` | [layout.css](../public/css/layout.css#L1070), [components.css](../public/css/components.css#L1220), [pages.css](../public/css/pages.css#L1315) | Wąskie telefony (np. 320–360 px): mniejsze marginesy kafelków, 2 kolumny kategorii w filtrach, nagłówek publicznego profilu w jednej kolumnie |
| `height < 30rem` | [layout.css](../public/css/layout.css#L1121) | Niski ekran (telefon w poziomie, 375–390 px wysokości): przypięty nagłówek i dolna nawigacja zajmowałyby ponad 40% ekranu. Nagłówek przewija się więc ze stroną, a nawigacja pokazuje same ikony (podpisy zostają dla czytników ekranu) |

### Weryfikacja responsywności

Automatyczny audyt w Chrome przechodzi:

- 18 stron jako gość, użytkownik, moderator i administrator;
- 13 szerokości (320, 360, 390, 414, 480, 600, 768, 820, 1024, 1180, 1280, 1440 i 1920 px);
- 2 telefony w poziomie (667×375 i 844×390).

Na każdej stronie sprawdza:

- czy strona przewija się w bok;
- czy któryś element wystaje poza ekran;
- czy teksty, przyciski i pola na siebie nachodzą (z wyjątkiem licznika na ikonie dzwonka);
- czy tekst jest ucięty;
- czy wewnątrz strony są paski przewijane w bok;
- czy dolna nawigacja zasłania stopkę;
- czy lista powiadomień mieści się na ekranie;
- czy pływający przycisk „Dodaj spot” jest zawsze na wierzchu;
- czy na niskim ekranie nagłówek nie jest przypięty.

Wynik: 270 kombinacji, 0 problemów. Przed poprawkami było ich 5:

1. `/admin` przewijał się w bok przy 320–480 px, bo ukryte etykiety list ról w tabeli wychodziły poza jej przewijany kontener.
2. Zakładki paneli i tabela użytkowników przewijały się w bok.
3. Przy 320 px długa etykieta kategorii nachodziła na przycisk upvote.
4. Na telefonie nie było dostępu do powiadomień.
5. Na tablecie pinezki mapy przykrywały przycisk „Dodaj spot”.

## Motyw jasny i ciemny

Motyw to atrybut `data-theme="light"` albo `data-theme="dark"` na elemencie `<html>`. Wybór użytkownika zapisuje się w `localStorage` pod kluczem `theme`. Bez zapisanego wyboru obowiązuje motyw systemu (`prefers-color-scheme`).

### Jak to działa

1. **Skrypt w `<head>`** ([head.html.php](../public/views/partials/head.html.php#L23)) stoi przed arkuszami stylów. Czyta zapisany wybór, a gdy go nie ma, pyta system przez `matchMedia('(prefers-color-scheme: dark)')`. Potem ustawia `data-theme`.
2. **Tokeny CSS.** Blok `[data-theme="dark"]` w [tokens.css](../public/css/tokens.css#L150) nadpisuje kolory, cienie i filtr mapy. Arkusze komponentów używają tylko tokenów, więc nie mają osobnych reguł dla motywów. Wyjątek to przełącznik, który w ciemnym motywie przesuwa kółko ([layout.css](../public/css/layout.css#L586)). `color-scheme: dark` sprawia, że ciemne są także elementy rysowane przez przeglądarkę: paski przewijania, rozwijane listy i pola wyboru.
3. **[theme.js](../public/js/theme.js)** (moduł, po wczytaniu strony) obsługuje:
   - przełącznik: zmienia motyw, zapisuje wybór, ustawia `aria-pressed` i opis „Włącz jasny motyw” / „Włącz ciemny motyw”;
   - zmianę motywu systemu przy otwartej stronie, jeśli użytkownik niczego nie wybrał;
   - zdarzenie `storage`: zmiana motywu w jednej karcie od razu obowiązuje w pozostałych kartach tej samej witryny.

### Który motyw zostanie wybrany

| Zapisany wybór (`localStorage.theme`) | Motyw systemu | Wynik |
|---|---|---|
| `dark` | dowolny | ciemny |
| `light` | dowolny | jasny |
| brak albo inna wartość (np. `blue`) | ciemny | ciemny |
| brak albo inna wartość | jasny | jasny |
| `localStorage` niedostępny (zablokowane dane witryny) | dowolny | jak system. Przełącznik działa na bieżącej stronie, ale po przejściu na inną wybór się nie zachowuje |
| wyłączony JavaScript | dowolny | jasny: bez `data-theme` obowiązują tokeny z `:root`, strona działa w pełni |

Bez JavaScriptu motyw jest zawsze jasny i to świadoma decyzja. Ciemny motyw bez skryptu wymagałby powtórzenia wszystkich ciemnych tokenów w bloku `@media (prefers-color-scheme: dark)`, czyli dwóch kopii palety do utrzymania. Po wybraniu motywu przełącznikiem strona przestaje śledzić system. Powrót do motywu systemu wymaga wyczyszczenia danych witryny.

### Dlaczego nie ma mignięcia jasnego tła (FOUC)

- **Skrypt jest synchroniczny i stoi przed `<link rel="stylesheet">`.** Parser wykonuje go, zanim dotrze do arkuszy i do `<body>`. Pierwsza klatka strony ma więc już właściwe kolory.
- **Skrypt jest wpisany w HTML, a nie ładowany z pliku.** Wcześniej był to osobny plik `theme-init.js`, czyli dodatkowe żądanie, na które przeglądarka czekała przed wyświetleniem strony. Skrypt ma 12 linii, więc w HTML nie przeszkadza.
- **Moduł by nie wystarczył.** `theme.js` jest modułem ES, a moduły wykonują się po wczytaniu całego dokumentu. Przeglądarka mogłaby wtedy pokazać już jasną stronę i dopiero potem ją przemalować.
- **Próba kontrolna:** test usuwa skrypt z `<head>` i zostawia samo `theme.js`. Ten sam test łapie wtedy jasne klatki (opis w [Weryfikacji motywu](#weryfikacja-motywu)).

### Kontrast w obu motywach

W ciemnym motywie jeden odcień niebieskiego nie wystarcza na tekst i na tło przycisków. Jasny niebieski jest czytelny na granatowej karcie, ale biały napis na nim już nie. Ciemny niebieski jest odwrotnie. Dlatego kolor marki ma dwa tokeny:

- `--color-brand`: tekst, ikony, obramowania;
- `--color-brand-fill`: tło pod białym tekstem.

W jasnym motywie oba mają tę samą wartość.

| Para kolorów | Jasny motyw | Ciemny motyw |
|---|---|---|
| tekst na karcie | 16,03:1 | 13,87:1 |
| tekst pomocniczy na karcie / na tle strony | 4,97:1 / 4,63:1 | 5,71:1 / 6,96:1 |
| link (kolor marki) na karcie / na tle strony | 5,17:1 / 4,81:1 | 5,75:1 / 7,02:1 |
| link po najechaniu na przycisku obrysowym | 5,96:1 | 5,74:1 |
| biały tekst na przycisku głównym / po najechaniu | 5,17:1 / 6,70:1 | 5,17:1 / 6,70:1 |
| komunikat błędu / sukcesu / ostrzeżenia na swoim tle | 5,98 / 5,11 / 5,58:1 | 5,70 / 6,49 / 7,81:1 |

Wymagane minimum to 4,5:1 dla zwykłego tekstu (WCAG 2.1 AA). Przed zmianą w ciemnym motywie nie spełniały go:

- biały napis na przycisku głównym `#3b82f6`: 3,68:1;
- linki `#3b82f6` na karcie: 3,98:1;
- tekst po najechaniu na przyciskach obrysowych: 2,82:1;
- biały napis na czerwonym przycisku „Usuń” po najechaniu: 1,94:1. Teraz w ciemnym motywie ten napis jest granatowy (token `--color-on-danger`), 9,2:1.

Audyt (opis niżej) znalazł też problemy w obu motywach:

- **Karta wyróżnionego spotu na telefonie** leży bezpośrednio na zdjęciu.
  - Napis „SPOT OF THE DAY” w kolorze marki na różowym niebie miał 1,3:1. Teraz ma jasną etykietę, jak kategorie na zdjęciach kafelków.
  - W jasnym motywie dolny wiersz tekstu leżał na przejściu zdjęcia w białe tło strony: 2,6:1. Przejście zajmuje teraz tylko dolny margines, więc pod tekstem jest ciemny gradient: 6,6:1.
- **Aktywny link nawigacji** na jasnoniebieskim tle (`--color-brand-soft`) miał 4,49:1. Teraz używa ciemniejszego `--color-brand-hover`: 5,82:1.

### Mapa w ciemnym motywie

- Kafelki OpenStreetMap są jasne. W ciemnym motywie warstwa kafelków (`.leaflet-tile-pane`) dostaje filtr z tokenu `--map-tile-filter` (`brightness(0.8) contrast(1.1) saturate(0.85)`). Pinezki i dymki nie są filtrowane.
- Dymki pinezek mają kolory motywu. Poprawiony został też selektor linku w dymku. Wcześniej `leaflet.css`, wczytywany po naszych arkuszach, nadpisywał go swoim kolorem `#0078a8`. Na ciemnym dymku dawałoby to 2,96:1.

### Content Security Policy

Aplikacja wysyła nagłówek `Content-Security-Policy` (pełna lista dyrektyw w sekcji [Nagłówki bezpieczeństwa i Content-Security-Policy](bezpieczenstwo.md#nagłówki-bezpieczeństwa-i-content-security-policy)). Skrypt motywu z `<head>` jest dopuszczony atrybutem `nonce`, a nie przez `'unsafe-inline'`:

```html
<script nonce="QLu1hZ7demR/RYrGQtX5jw==">
```

Nonce to losowa wartość, nowa przy każdym żądaniu, ta sama w nagłówku i w atrybucie skryptu ([ContentSecurityPolicy](../src/ContentSecurityPolicy.php)). W przeciwieństwie do skrótu SHA-256 nie zależy od treści skryptu, więc działa tak samo przy końcach linii LF (Linux) i CRLF (Windows z `core.autocrlf=true`) i nie trzeba go przeliczać po zmianie skryptu.

### Weryfikacja motywu

- **Test motywu w Chrome:** 65 sprawdzeń, wszystkie spełnione.
  - HTML sześciu stron: jeden skrypt w `<head>` przed pierwszym arkuszem, ten sam skrót SHA-256 na każdej stronie, `theme-init.js` zwraca 404.
  - 8 scenariuszy z tabeli wyżej, także zła wartość i zablokowany `localStorage`. W każdym właściwy motyw i stan przełącznika. `data-theme` jest ustawiany przed pierwszym malowaniem strony, zanim parser doda pierwszy arkusz i `<body>`.
  - Nagranie ekranu przez Chrome DevTools Protocol przy spowolnionej sieci: 150 KB/s, 200 ms opóźnienia, bez pamięci podręcznej. 6 przejść między stronami w obu motywach, każda klatka w kolorach właściwego motywu. W próbie kontrolnej bez skryptu w `<head>` ten sam test znajduje jasne klatki (4 z 9).
  - Przełącznik zapisuje wybór oraz ustawia `aria-pressed` i opis. Motyw zostaje po odświeżeniu, na innej stronie i w nowej karcie.
  - Synchronizacja kart działa w obie strony i po wyczyszczeniu danych witryny.
  - Zmiana motywu systemu przy otwartej stronie: strona ją śledzi, gdy nie ma zapisanego wyboru, i ignoruje po wyborze przełącznikiem.
  - Bez JavaScriptu wyświetla się jasna strona z pełnymi stylami.
  - Sprawdzone są też kolory marki, filtr kafelków mapy (pinezki bez filtra) i dymki pinezek w obu motywach.
- **Audyt kontrastu w Chrome:**
  - 19 adresów jako gość, użytkownik, moderator i administrator;
  - oba motywy, na komputerze (1280 px) i na telefonie (390 px);
  - 4416 tekstów oraz 352 przyciski i linki po najechaniu kursorem (na komputerze);
  - tło liczone z nałożonych na siebie teł elementów, z uwzględnieniem przezroczystości;
  - dla tekstu na zdjęciach pomiar pikseli pod tekstem, liczy się najgorsze 5%.

  Wynik: 0 problemów. Z arkuszami sprzed zmiany audyt znajduje 402 problemy (132 różne): 396 w ciemnym motywie i 6 w jasnym, wszystkie w karcie wyróżnionego spotu na telefonie.
- **Kontrola designu** (25 reguł) i **walidator W3C** dla CSS i 15 stron HTML: bez błędów.
- **Regresja wizualna:** zrzuty 19 stron w 4 wariantach i 7 stanów interfejsu, przed zmianą i po niej.
  - W jasnym motywie zmieniły się tylko etykieta roli w nagłówku (białe tło), kolor aktywnego linku nawigacji i karta wyróżnionego spotu na telefonie.
  - W ciemnym motywie zmieniły się kolory marki zgodnie z tabelą kontrastu.
- **Testy regresyjne** z poprzednich kryteriów na świeżych środowiskach: 12 zestawów (architektura, routing, obiektowość, PostgreSQL, schemat bazy, opisy spotów, formularze, obsługa błędów PHP, dane demonstracyjne, JavaScript, Fetch API w przeglądarce i na serwerze), 684 sprawdzenia, 0 błędów.
