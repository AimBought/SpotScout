# Jakość kodu

[← README](../README.md) · Polecenia kontroli jakości zawiera sekcja [Kontrola jakości kodu](../README.md#kontrola-jakości-kodu) w README.

- [Brak replikacji kodu](#brak-replikacji-kodu)
- [Czystość i przejrzystość kodu](#czystość-i-przejrzystość-kodu)

## Brak replikacji kodu

Logika, która występuje w kilku miejscach, ma jedną implementację, z której korzystają pozostałe:

- zapytania SQL są w repozytoriach, a każde zapytanie występuje raz;
- walidacja i odczyt danych formularza są w `AppController`, modelach i jednym serwisie;
- powtarzające się fragmenty HTML są w szablonach `partials/` i klasach `App\View`.

Skrypt [bin/check-duplicates.php](../bin/check-duplicates.php) wyszukuje powtórzone bloki kodu w PHP, widokach, JavaScripcie i CSS. Dla obecnego kodu nie zgłasza żadnego.

### Zapytania

| Powtarzająca się logika | Jedna implementacja | Kto korzysta |
|---|---|---|
| Transakcja: `beginTransaction()`, `commit()`, `rollBack()` przy wyjątku | [Repository::transaction()](../src/Repository/Repository.php#L28) w klasie bazowej repozytoriów (razem z konstruktorem z PDO) | 8 operacji w `SpotRepository`, `ReportRepository` i `UserRepository` |
| Lista zapisana w bazie jako JSON (kategorie, klucze zdjęć) | [Repository::decodeStringList()](../src/Repository/Repository.php#L50) | `SpotRepository`, `ReportRepository` |
| Liczba własnych zdjęć użytkownika przy spocie | [SpotRepository::countOwnImages()](../src/Repository/SpotRepository.php#L372) i limit [SpotImage::MAX_OWN_IMAGES_PER_SPOT](../src/Model/SpotImage.php#L19) | strona spotu, sprawdzenie limitu w transakcji dodawania zdjęć, widok i JavaScript (przez atrybut `data-own-image-limit`) |
| Usunięcie zdjęcia głównego | [removeCoverImage()](../src/Repository/SpotRepository.php#L556) | usunięcie przez autora, przez moderację i przy rozpatrzeniu zgłoszenia zdjęć |
| Usunięcie zdjęcia z galerii przez moderację | [deletePublishedPhoto()](../src/Repository/SpotRepository.php#L491) | edycja spotu, galeria na stronie spotu, rozpatrzenie zgłoszenia zdjęć. Wcześniej rozpatrzenie miało osobną kopię tej metody (`deleteReportedPhoto()`). |
| Klucz zdjęcia (`cover` albo numer) | [SpotImage::isValidPhotoKey()](../src/Model/SpotImage.php#L22), [imageIdFromKey()](../src/Model/SpotImage.php#L28) | `SpotController`, `SpotRepository`, `ReportRepository` |
| Blokada zatwierdzonego spotu (`SELECT … FOR UPDATE`) | [lockApprovedSpot()](../src/Repository/SpotRepository.php#L541) | głosowanie, dodawanie zdjęć |
| Zdjęcia oczekujące na moderację | jedno zapytanie [findPendingImageContributionGroups()](../src/Repository/SpotRepository.php#L214); liczba na zakładce liczona z jego wyniku w [ModerationQueue](../src/Service/ModerationQueue.php#L47) | panel administratora i moderatora. Wcześniej te same wiersze pobierało drugie zapytanie, tylko po to, żeby je policzyć. |
| Zdjęcie z galerii z tytułem spotu i autorem | szablon zapytania `IMAGE_CONTRIBUTION_SELECT` w [SpotRepository](../src/Repository/SpotRepository.php#L26) | 3 zapytania, w tym `UPDATE … RETURNING` przy decyzji moderatora |
| Powiadomienie moderacji z pominięciem osoby, której zdarzenie dotyczy | [NotificationRepository::notifyStaffExcept()](../src/Repository/NotificationRepository.php#L98) | nowy spot, nowe zdjęcie, nowe zgłoszenie |
| Powiadomienia użytkownika i mapowanie wiersza | [NotificationRepository::findByUserId()](../src/Repository/NotificationRepository.php#L133) | menu powiadomień (nieprzeczytane), strona powiadomień (wszystkie) |
| Mapowanie wiersza na `User` i na `Spot` | [UserRepository::mapRowToUser()](../src/Repository/UserRepository.php#L169), [SpotRepository::findSpots()](../src/Repository/SpotRepository.php#L530) | `findById()` i `findAll()`; 8 metod zwracających spoty |
| Liczba nieudanych prób logowania | [LoginAttemptRepository::countRecent()](../src/Repository/LoginAttemptRepository.php#L71) | limit dla pary konto i IP oraz dla samego IP |

### Walidacja

| Powtarzająca się logika | Jedna implementacja | Kto korzysta |
|---|---|---|
| Odczyt pól formularza (tekst przycięty, lista, liczba, identyfikator) | [AppController::postString()](../src/Controller/AppController.php#L188), `postStringList()`, `postFloat()`, `positiveInt()`, `requirePostId()` | wszystkie kontrolery z formularzami |
| Powód lub wiadomość od moderacji: od 1 do 1000 znaków | [AppController::REASON_MAX_LENGTH](../src/Controller/AppController.php#L35), [isValidReason()](../src/Controller/AppController.php#L231), [requireReason()](../src/Controller/AppController.php#L240) | 7 akcji w `SpotController` i `ModerationController`; widoki dostają limit jako `$reasonMaxLength`, a JavaScript czyta go z `maxlength` |
| Token CSRF i komunikat o jego błędzie | [requireCsrfToken()](../src/Controller/AppController.php#L156), [hasValidCsrfToken()](../src/Controller/AppController.php#L167), stała `CSRF_ERROR` | wszystkie formularze. Wcześniej komunikat miał 5 brzmień w 7 miejscach. |
| Kategorie: co najmniej jedna i tylko z listy | [SpotCategory::isValidSelection()](../src/Model/SpotCategory.php#L43) i komunikat `SELECTION_ERROR` | formularz spotu, rozpatrzenie zgłoszenia kategorii |
| Zakres współrzędnych | [SpotController::areValidCoordinates()](../src/Controller/SpotController.php#L349) | formularz spotu, zgłoszenie nowej lokalizacji |
| Spot widoczny dla użytkownika albo 404 | [findViewableSpot()](../src/Controller/SpotController.php#L320), [findApprovedSpot()](../src/Controller/SpotController.php#L331) | strona spotu, upvote, zakładka, zgłoszenie, dodawanie zdjęć |
| Typy zgłoszeń i klucze ich etykiet | [Report::TYPES](../src/Model/Report.php#L12), `RESOLVABLE_TYPES` | walidacja zgłoszenia, rozpatrzenie, lista w oknie zgłoszenia, karta zgłoszenia w panelu |
| Bezpieczny adres powrotu (bez otwartego przekierowania) | [LocalPath::isSafe()](../src/Service/LocalPath.php#L18) | powrót po zalogowaniu ([LoginRedirect](../src/Service/LoginRedirect.php#L22)) i po oznaczeniu powiadomień ([NotificationController](../src/Controller/NotificationController.php#L82)). Druga, słabsza kopia nie sprawdzała ukośnika wstecznego. |
| Adresy zakładek paneli moderacji | [ModerationPanel](../src/Service/ModerationPanel.php) | zakładki paneli, przekierowanie po decyzji moderacji, lista dozwolonych adresów powrotu |
| Reguły walidacji w przeglądarce | [maxLengthRule()](../public/js/modules/form-validation.js#L53), [spot-form.js](../public/js/modules/spot-form.js) (`initSpotForm()`, reguły lokalizacji i powodu) | dodawanie i edycja spotu, szczegóły spotu, panel moderacji, profil, rejestracja |

### HTML, JavaScript i CSS

| Powtarzający się fragment | Jedna implementacja | Kto korzysta |
|---|---|---|
| Szkielet dokumentu (`<html>`, `<head>`, nagłówek, dolna nawigacja, stopka, skrypty) | [document-start](../public/views/partials/document-start.html.php), [document-end](../public/views/partials/document-end.html.php), dla logowania i rejestracji [auth-page-start](../public/views/partials/auth-page-start.html.php) i [auth-page-end](../public/views/partials/auth-page-end.html.php) | 12 widoków |
| Pola formularza spotu i wybór lokalizacji | [spot-form-fields](../public/views/partials/spot-form-fields.html.php), [location-picker](../public/views/partials/location-picker.html.php) | dodawanie i edycja spotu, okno zgłoszenia lokalizacji |
| Lista błędów nad formularzem | [form-error-summary](../public/views/partials/form-error-summary.html.php) | logowanie, rejestracja, dodawanie i edycja spotu |
| Przycisk upvote i zakładki | [spot-toggle-form](../public/views/partials/spot-toggle-form.html.php) i [toggle-button.js](../public/js/modules/toggle-button.js) (etykiety z atrybutów `data-*`, więc nie ma ich kopii w JS) | kafelek spotu, strona spotu |
| Zakładki i kolejka paneli moderacji | [panel-tabs](../public/views/partials/panel-tabs.html.php), [moderation-queue](../public/views/partials/moderation-queue.html.php), [spot-mini-map](../public/views/partials/spot-mini-map.html.php), [report-card](../public/views/partials/report-card.html.php); akcje zakładek w [ModerationPanelController](../src/Controller/ModerationPanelController.php) | panel administratora i moderatora |
| Ikony SVG | [Icon::svg()](../src/View/Icon.php#L33) (11 kształtów) | wszystkie widoki. Wcześniej ikony były wklejane w HTML, a kosz i kciuk miały po dwie różne wersje. |
| JSON w HTML i w API | [Json::encode()](../src/View/Json.php#L19) | dane dla skryptów, atrybuty `data-images`, odpowiedzi JSON kontrolerów |
| Współrzędne jako tekst, domyślne obrazki | [Format::coordinates()](../src/View/Format.php#L14), [Spot::getPreviewImageUrl()](../src/Model/Spot.php#L99), [User::getAvatarUrl()](../src/Model/User.php#L66) | kafelek, strona spotu, panele, profil, nagłówek |
| Wspólne style | wspólne selektory w CSS: okrągłe przyciski nagłówka, liczniki na przyciskach, rozwijane panele, pigułki w filtrach i paginacji, wyciszone etykiety, karty wewnątrz sekcji | nagłówek, Explore, strona spotu, panele moderacji, profil |

### Sprawdzenie skryptem

```bash
docker compose exec php php bin/check-duplicates.php
```

```text
Brak powtórzonych bloków (próg: 5 znaczących linii i 50 tokenów, sprawdzone pliki: 130).
```

**Jak działa skrypt.**
- Porównuje znaczące linie po przycięciu i ujednoliceniu odstępów.
- Pomija linie bez treści: puste, same nawiasy, komentarze, importy, parametry w sygnaturach konstruktorów (wstrzykiwanie zależności), domknięcia znaczników oraz pojedyncze atrybuty HTML bez PHP w znacznikach zapisanych w kilku liniach.
- Zgłasza każdy blok co najmniej 5 kolejnych linii, który występuje w więcej niż jednym miejscu.
- Blok musi mieć co najmniej 50 tokenów, więc kilka typowych deklaracji CSS nie liczy się jako kopia. To ten sam próg co domyślnie w narzędziu jscpd.
- Kod wyjścia to 1, gdy znajdzie powtórzenia.

**Wyniki.**

| Kod | Powtórzone bloki |
|---|---|
| Przed zmianami (gałąź `main`) | 18: 7 w szkielecie widoków, 7 w CSS, 4 w PHP (kopia mapowania powiadomień, kopia końcówki transakcji z kategoriami, kopia mapowania użytkownika i kopia szukania spotu w `SpotController`) |
| Po zmianach | 0 |

Ostrzejszy próg (`--min-lines=4 --min-tokens=40`) znajduje tylko 9 zestawów po 4 deklaracje CSS, np. `display: flex; align-items: center; gap: …` w różnych komponentach. W PHP, widokach i JavaScripcie nie znajduje nic. Skrypt wykrywa kopie tekstu. Kopie tej samej reguły zapisanej inaczej (np. współrzędne sprawdzane przez `abs()` w jednym miejscu i przez porównania w drugim) znalazł przegląd kodu i są ujęte w tabelach wyżej.

### Świadomie powtórzone

- **`htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` przy każdej zmiennej w widoku.** Wymaga tego zasada projektu w AGENTS.md: kodowanie wyjścia ma być widoczne w miejscu wyświetlenia, a nie ukryte w funkcji pomocniczej.
- **Ukryte pole tokenu CSRF w każdym formularzu.** To jedna linia; szablon na jedną linię byłby dłuższy niż sama linia.
- **Walidacja w przeglądarce powtarza reguły serwera.** To celowe (formularz działa też bez JavaScriptu, a serwer zawsze sprawdza dane). Limity długości są zapisane tylko w PHP: JavaScript czyta je z atrybutów `maxlength`. Komunikaty mają to samo brzmienie po obu stronach.
- **Migracje SQL.** To historia zmian schematu. `database-export.sql` jest z nich składany, a jego zgodność sprawdza [bin/check-database-export.sh](../bin/check-database-export.sh).
- **Metody zakładek i głosów** (`toggleBookmark()` i `toggleUpvote()`, `findBookmarkedIdsByUserId()` i `findUpvotedIdsByUserId()`). Mają podobny kształt, ale działają na różnych tabelach i różnią się regułami: głos wymaga zatwierdzonego spotu i transakcji.

### Zmiany widoczne w aplikacji

- Strona edycji spotu ma te same pola co dodawanie spotu: wygląd pól, podpowiedzi, mapę tej samej wysokości i opis obsługi mapy z klawiatury.
- Wszystkie formularze pokazują ten sam komunikat o nieprawidłowym tokenie bezpieczeństwa.
- Kosz i kciuk mają po jednej wersji ikony. Podpowiedź przycisku głosu to „Upvote spot”, tak jak po kliknięciu (wcześniej przed kliknięciem było „Upvote”).

### Weryfikacja braku replikacji

- **Skrypt [bin/check-duplicates.php](../bin/check-duplicates.php):** 18 powtórzonych bloków przed zmianami, 0 po zmianach.
- **Porównanie HTML.** Zapisałem 117 odpowiedzi aplikacji przed zmianami i po nich, na świeżych danych demo: gość, użytkownik, drugi użytkownik, moderator i administrator, strony, błędy 400–409, formularze z błędami i odpowiedzi JSON. Kody odpowiedzi się nie zmieniły. Wszystkie różnice są zamierzone: formularz edycji spotu, komunikat CSRF, atrybuty ikon, etykiety przycisków w `data-*` i kolejność bloków z danymi dla skryptów.
- **Test repozytoriów.** 66 sprawdzeń przerobionych metod na danych demo daje ten sam wynik na kodzie z gałęzi `main` i po zmianach: odczyty, limit zdjęć, usuwanie zdjęć, powiadomienia, role, zgłoszenia i limit prób logowania.
- **Porównanie stylów.** Każdą stronę wyrenderowałem dwa razy, z arkuszami z gałęzi `main` i z nowymi, i porównałem style obliczone przez przeglądarkę dla każdego elementu. Objęło to 20 stron w 44 wariantach: szerokość 1280 i 390 px, część stron także w ciemnym motywie. Style są identyczne poza jedną zamierzoną różnicą: grubością linii ikony w pływającym przycisku „Dodaj spot”. Nowa reguła CSS ustawia tam 2,2 px, tak jak wcześniej atrybut SVG.
- **Każdy commit osobno.** Każdy z 4 commitów z kodem nałożyłem po kolei na kod z gałęzi `main`. Po każdym aplikacja zwracała te same 117 odpowiedzi z tymi samymi kodami i bez błędów PHP, więc stan pośredni też działa.
- **Walidator W3C** (Nu HTML Checker 24.10.17): 31 stron, w tym wszystkie widoki z nowymi szablonami, z perspektywy każdej roli i z formularzami z błędami. Wynik: 0 błędów, 0 ostrzeżeń.
- **Lighthouse (dostępność):** 13 stron, w tym edycja spotu w nowym układzie, w jasnym i ciemnym motywie, na telefonie i komputerze. Wszystkie 52 pomiary mają wynik 100.
- **Regresja.** Na świeżych środowiskach przechodzą wszystkie 22 zestawy testów projektu: 1266 sprawdzeń routingu, uprawnień, ról, sesji, formularzy, JavaScriptu, Fetch API, bazy danych, akcji na referencjach i Security Bingo.

## Czystość i przejrzystość kodu

Kod spełnia zasady, które sprawdzają dwa narzędzia uruchamiane jednym poleceniem:

| Zasada | Jak jest spełniona | Sprawdza |
|---|---|---|
| Formatowanie PHP | standard PSR-12, uporządkowane importy bez nieużywanych, pojedyncze cudzysłowy, przecinek po ostatnim elemencie listy wielolinijkowej ([.php-cs-fixer.dist.php](../.php-cs-fixer.dist.php)) | PHP-CS-Fixer |
| Długość linii | PHP, JavaScript i CSS do 120 znaków, szablony widoków do 200 | [bin/check-code-style.php](../bin/check-code-style.php) |
| Krótkie metody | ciało metody PHP do 30 linii, funkcji JavaScript do 40 | [bin/check-code-style.php](../bin/check-code-style.php) |
| Białe znaki | spacje zamiast tabulatorów, bez spacji na końcu linii, końce linii LF ([.gitattributes](../.gitattributes), [.editorconfig](../.editorconfig)) | [bin/check-code-style.php](../bin/check-code-style.php) |

```bash
docker run --rm -v "${PWD}:/code" -w /code ghcr.io/php-cs-fixer/php-cs-fixer:3.95-php8.3 check
docker compose exec php php bin/check-code-style.php
```

PHP-CS-Fixer działa z oficjalnego obrazu Dockera, więc projekt nie ma nowych zależności. Szablony widoków mają wyższy limit linii, bo znacznik z kilkoma atrybutami i wstawką PHP czyta się lepiej w jednej linii niż rozbity w połowie. Dłuższy znacznik ma każdy atrybut w osobnej linii. JavaScript ma wyższy limit funkcji, bo funkcja inicjująca stronę zawiera krótkie procedury obsługi zdarzeń, które liczą się razem z nią.

### Przewidywalna struktura katalogów

Katalogi w `src/` odpowiadają przestrzeniom nazw (PSR-4): `src/Controller/` to `App\Controller`, `src/Service/` to `App\Service`, `src/Repository/` to `App\Repository`, `src/Model/` to `App\Model`. Plik klasy nazywa się tak jak klasa. Wcześniej część katalogów miała nazwy z małej litery w liczbie mnogiej (`src/controllers/`, `src/services/`, `src/repositories/`, `src/models/`), a [composer.json](../composer.json) mapował każdy osobno. Teraz jedno mapowanie `App\ → src/` obejmuje cały kod. Strukturę opisuje sekcja [Struktura katalogów](architektura.md#struktura-katalogów).

### Nazwy opisują odpowiedzialność

| Było | Jest | Dlaczego |
|---|---|---|
| `DefaultController` (strona główna i strony błędów) | [HomeController](../src/Controller/HomeController.php) i [ErrorController](../src/Controller/ErrorController.php) z metodą `show()` | jedna klasa robiła dwie niezwiązane rzeczy, a „Default” nie mówi, co |
| `AdminController`, `ModeratorController` | [AdminPanelController](../src/Controller/AdminPanelController.php), [ModeratorPanelController](../src/Controller/ModeratorPanelController.php) i wspólna klasa bazowa [ModerationPanelController](../src/Controller/ModerationPanelController.php) | klasy obsługują panele, a akcje zakładek `spotsTab()`, `photosTab()`, `reportsTab()` nazywają się tak jak zakładki |
| `ImageUploadService` | [LocalImageStorage](../src/Service/LocalImageStorage.php) | klasa implementuje `ImageStorageInterface` i przechowuje zdjęcia na lokalnym dysku |
| `updateCategory()` | `updateCategories()` | metoda zapisuje listę kategorii |
| `deletePhotoForModeration()` | `deletePublishedPhoto()` | nazwa mówi, co metoda usuwa, a nie kto ją wywołuje (używa jej też edycja spotu) |
| `.spot-report-dialog`, `.spot-report-form`, `.spot-report-close` | `.spot-dialog`, `.spot-dialog-form`, `.spot-dialog-close` | z klas korzysta też okno usuwania spotu |
| `.admin-tabs`, `.admin-tab` | `.panel-tabs`, `.panel-tab` | zakładki ma też panel moderatora |
| `.report-submitted` | `.form-success` | ten sam komunikat sukcesu co w innych formularzach (miał identyczne style) |
| `initSpotFilters()`, `initAvatarEditor()`, `initNotificationMenu()` (funkcje po 150–265 linii z zagnieżdżonymi funkcjami) | klasy [SpotFilters](../public/js/explore-filters.js#L42), [AvatarEditor](../public/js/profile.js#L52), [NotificationMenu](../public/js/site-header.js#L57) | stan (np. wybrany punkt na mapie) jest w prywatnych polach, a każda czynność to osobna metoda |

### Krótkie metody

Długie metody zostały podzielone na metody, które robią jedną rzecz, a nazwa mówi jaką:

- **Logowanie i rejestracja.** `login()` i `register()` w `SecurityController` miały 61 i 76 linii. Teraz sprawdzenie formularza robią [attemptLogin()](../src/Controller/SecurityController.php#L139) z [loginBlocked()](../src/Controller/SecurityController.php#L175) oraz [attemptRegistration()](../src/Controller/SecurityController.php#L189), [registrationErrors()](../src/Controller/SecurityController.php#L214) i [createAccount()](../src/Controller/SecurityController.php#L247).
- **Dodawanie i edycja spotu.** [readSubmittedSpotForm()](../src/Controller/SpotController.php#L371), [createSpot()](../src/Controller/SpotController.php#L400), [editPageData()](../src/Controller/SpotController.php#L435) i [saveSpotEdit()](../src/Controller/SpotController.php#L469).
- **Pozostałe.**
  - [Routing::methodNotAllowed()](../src/Routing.php#L93);
  - [LocalImageStorage::validatedImageExtension()](../src/Service/LocalImageStorage.php#L181) i [moveUploadedFile()](../src/Service/LocalImageStorage.php#L194);
  - [SpotRepository::groupContributionsBySpot()](../src/Repository/SpotRepository.php#L603);
  - [UserSession::expirationMessage()](../src/Service/UserSession.php#L202);
  - [AdminPanelController::requireRoleChange()](../src/Controller/AdminPanelController.php#L67);
  - rozpatrzenie zgłoszenia w [ModerationController::resolveReport()](../src/Controller/ModerationController.php#L85) wybiera zmianę przez `match`.
- **JavaScript.** Oprócz trzech klas: paginacja, walidacja formularzy i strona spotu mają małe funkcje modułu zamiast funkcji zagnieżdżonych w jednej dużej.
- **Widoki.** Karta zgłoszenia w panelu moderacji jest szablonem [report-card](../public/views/partials/report-card.html.php), a nie domknięciem PHP w środku widoku. Suma upvote'ów na profilu jest liczona w [ProfileController](../src/Controller/ProfileController.php#L120), a nie w szablonie.

| Miara | Przed (gałąź `main`) | Po zmianach |
|---|---|---|
| Najdłuższa metoda PHP (linie ciała) | 76 | 30 |
| Metody PHP dłuższe niż 30 linii | 9 | 0 |
| Najdłuższa funkcja JavaScript (linie ciała) | 265 | 40 |
| Funkcje JavaScript dłuższe niż 40 linii | 7 | 0 |
| Linie PHP dłuższe niż 120 znaków | 141 | 0 |
| Linie widoków dłuższe niż 200 znaków | 82 | 0 |
| Linie JavaScript i CSS dłuższe niż 120 znaków | 43 i 9 | 0 |
| Pliki PHP niezgodne z PSR-12 (PHP-CS-Fixer) | 12 z 61 | 0 z 66 |

Wartości „przed” policzył ten sam skrypt `bin/check-code-style.php` uruchomiony na kodzie z gałęzi `main`.

### Martwy kod i debugowanie

Usunięty kod, którego nic nie wywoływało:

- `ReportRepository::countOpen()` (i deklaracja w interfejsie);
- pola `ownerName` i `imagePath` w modelu `Report` razem z kolumnami zapytania, które je wypełniały;
- `updatedAt` w modelu `Spot`;
- `Spot::getAuthorAvatarPath()` i `User::getAvatarPath()` (widoki używają `getAuthorAvatarUrl()` i `getAvatarUrl()`);
- jawne przekazywanie `csrfToken` do widoków, które `render()` dodaje samo.

Osiem stałych i funkcji JavaScript było eksportowanych, choć używa ich tylko własny moduł (np. `NETWORK_ERROR` w `http.js`, `spotTitleRule()` w `spot-form.js`). Nie są już eksportowane, więc publiczne API modułów to tylko to, czego używają inne pliki.

W kodzie nie ma `var_dump`, `print_r`, `console.log`, `debugger`, zakomentowanego kodu ani komentarzy TODO.

### Komentarze wyjaśniają decyzje

Komentarz stoi tam, gdzie z kodu nie wynika, dlaczego jest napisany tak, a nie inaczej. Przykłady:

- dlaczego głos jest zapisywany w transakcji z blokadą wiersza ([SpotRepository](../src/Repository/SpotRepository.php#L129));
- dlaczego akcje zmieniające dane mają tylko trasy POST ([Routing](../src/Routing.php#L45));
- dlaczego kształt pól formularza spotu jest opisany raz jako typ `SpotForm` ([SpotController](../src/Controller/SpotController.php#L27)).

Poprawione komentarze:

- dwa docblocki po angielsku przetłumaczone i przepisane tak, żeby mówiły o decyzji;
- komentarze powtarzające kod usunięte (np. „Zalogowany użytkownik albo null dla gościa.” nad `currentUser(): ?User`) albo zastąpione uzasadnieniem;
- wszystkie wpisy w logu mają prefiks `[SpotScout]`, także [błąd wysyłki e-maila po rejestracji](../src/Controller/SecurityController.php#L276).

### Weryfikacja czystości kodu

- **PHP-CS-Fixer 3.95:** 0 z 66 plików do poprawy.
- **[bin/check-code-style.php](../bin/check-code-style.php):** 0 naruszeń w 131 plikach (przed zmianami 291).
- **[bin/check-duplicates.php](../bin/check-duplicates.php):** 0 powtórzonych bloków. Wydzielenie wspólnej klasy paneli usunęło powtórzenie, które pojawiło się po ujednoliceniu nazw akcji.
- **`php -l`:** wszystkie pliki PHP, także szablony, bez błędów składni.
- **Porównanie HTML.** Zapisałem 117 odpowiedzi aplikacji z gałęzi `main` i po zmianach, na świeżych danych demo, w tych samych scenariuszach co w [Weryfikacji braku replikacji](#weryfikacja-braku-replikacji). Kody odpowiedzi się nie zmieniły. Po pominięciu podziału tagów na linie 96 odpowiedzi jest identycznych. W pozostałych 21 jedyną różnicą są nowe nazwy klas: `panel-tabs`, `spot-dialog` i `form-success`.
- **Zrzuty ekranu.** 90 zrzutów stron i stanów interfejsu (filtr, galeria, zgłoszenie, formularze z błędami, powiadomienia) w szerokości 1280 i 390 px, w jasnym i ciemnym motywie, przed zmianami w widokach i po nich. Układ się nie zmienił. Trzy zrzuty kolejki zgłoszeń różnią się tylko tym, czy leniwie ładowane zdjęcie zdążyło się wczytać.
- **Każdy commit osobno.** Każdy z 4 commitów z kodem nałożyłem po kolei na kod z gałęzi `main`, łącznie z przeniesieniem klas do katalogów PSR-4 i nową mapą klas Composera. Po każdym aplikacja zwracała te same 117 odpowiedzi z tymi samymi kodami i bez błędów PHP.
- **Test repozytoriów.** 66 sprawdzeń metod repozytoriów na danych demo daje ten sam wynik na kodzie z gałęzi `main` i po zmianach, także dla metod o nowych nazwach.
- **Walidator W3C** (Nu HTML Checker 24.10.17): 104 strony HTML z porównania odpowiedzi, przed zmianami i po nich. Wynik: 0 błędów, 0 ostrzeżeń.
- **Lighthouse (dostępność):** 13 stron w jasnym i ciemnym motywie, na telefonie i komputerze. Wszystkie 52 pomiary mają wynik 100.
- **Regresja.** Na świeżych środowiskach przechodzą wszystkie 22 zestawy testów projektu: 1266 sprawdzeń routingu, uprawnień, ról, sesji, formularzy, JavaScriptu, Fetch API, bazy danych, akcji na referencjach i Security Bingo.
