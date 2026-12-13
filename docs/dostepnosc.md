# Dostępność (WCAG 2.2 AA)

[← README](../README.md) · Raport Lighthouse i listę naprawionych problemów zawiera sekcja [Raport WCAG](../README.md#raport-wcag) w README.

- [Jak spełnione są wymagania](#jak-spełnione-są-wymagania)
- [Znane ograniczenia](#znane-ograniczenia)
- [Weryfikacja dostępności](#weryfikacja-dostępności)

## Jak spełnione są wymagania

- **Obsługa klawiaturą:**
  - każdy element da się osiągnąć klawiszem Tab i nigdzie fokus nie utyka (wyjątek to pinezki w Explore, które dublują karty spotów, patrz tabela [Naprawione problemy](../README.md#naprawione-problemy));
  - okna `<dialog>` przenoszą fokus do środka, zamykają się klawiszem Escape i oddają fokus przyciskowi, który je otworzył;
  - mapy przesuwa się strzałkami i przybliża klawiszami + i −, a na mapach wyboru lokalizacji Enter ustawia punkt na środku widoku;
  - miniatury w panelu moderacji otwierają podgląd klawiszem Enter i spacją.
- **Widoczny fokus:** `:focus-visible` rysuje obrys 3 px w kolorze marki, z kontrastem co najmniej 3:1 w obu motywach. `scroll-padding` nie pozwala, żeby element z fokusem schował się pod przypiętym nagłówkiem lub dolną nawigacją.
- **Alternatywy obrazów:**
  - każdy `<img>` ma `alt`;
  - zdjęcia spotu opisuje tytuł i numer zdjęcia;
  - awatar stojący obok nazwy użytkownika ma pusty `alt`, a ikony SVG mają `aria-hidden`;
  - zdjęcia na kafelkach są tłem CSS obok tytułu;
  - mapy są regionami z nazwą, a pokazana na nich lokalizacja jest też tekstem (współrzędne).
- **Etykiety formularzy:** każde pole ma `<label>`, grupy pól `fieldset` z `legend`. Błędy mają `aria-invalid` i `aria-describedby` (patrz [Walidacja po stronie klienta](frontend.md#walidacja-po-stronie-klienta)). Logowanie i rejestracja mają `autocomplete`.
- **Kontrast:** tekst ma co najmniej 4,5:1 (duży 3:1) w obu motywach (patrz [Kontrast w obu motywach](wyglad.md#kontrast-w-obu-motywach)). Obrys fokusu i elementy interfejsu mają co najmniej 3:1.
- **Pozostałe:**
  - atrybut `lang` i opisowe tytuły stron;
  - jeden `<main>` i nagłówki bez przeskoków poziomów;
  - komunikaty o stanie w `role="status"` i `role="alert"`;
  - strona działa przy szerokości 320 px (patrz [Responsywność](wyglad.md#responsywność)).

## Znane ograniczenia

- Kafelki mapy to obraz bez opisu tekstowego. Mapa uzupełnia listę spotów, która podaje te same informacje (tytuł, współrzędne).
- W oknie `<dialog>` po ostatnim elemencie klawisz Tab przechodzi do paska przeglądarki. To standardowe zachowanie przeglądarki; strona pod oknem pozostaje wtedy nieaktywna.

## Weryfikacja dostępności

- **Lighthouse:** 52 pomiary, wszystkie po 100 punktów, bez niezaliczonych audytów. Przed zmianami: Explore 96, szczegóły spotu 97.
- **Test klawiatury i struktury** (własny skrypt w Chrome), 17 stron na telefonie i komputerze:
  - każdy element jest osiągalny klawiszem Tab, ma widoczny wskaźnik fokusu i nie jest zasłonięty: 0 problemów (przed zmianami 54 zasłonięte elementy);
  - link „Przejdź do treści” jest na każdej stronie z nagłówkiem (przed zmianami nie było go nigdzie);
  - wszystkie obrazy mają `alt`, pola mają etykiety, identyfikatory są unikalne, a odwołania `aria-*` wskazują istniejące elementy;
  - celami mniejszymi niż 24 px zostały tylko linki stojące osobno (np. „Back to SpotScout”, atrybucja Leaflet), objęte wyjątkiem odstępu z WCAG 2.5.8.
- **Test zachowań:** 37 sprawdzeń, wszystkie spełnione. Obejmuje:
  - dodanie spotu w całości bez myszy;
  - zgłoszenie lokalizacji i filtr promienia z klawiatury;
  - podgląd zdjęcia oraz kadr awatara strzałkami i kliknięciem;
  - Escape w menu, kolor fokusu, nazwy pinezek, cele 24 px i ograniczenie ruchu.
- **Test okien dialogowych:** fokus przechodzi do okna, Escape je zamyka, fokus wraca na przycisk.
- **Audyt kontrastu** (opis w sekcji [Motyw jasny i ciemny](wyglad.md#weryfikacja-motywu)): 4508 tekstów oraz 352 przyciski i linki po najechaniu kursorem, w obu motywach, na komputerze i telefonie: 0 problemów.
- **Walidator W3C** (CSS i 15 stron HTML) i **kontrola designu** (25 reguł): bez błędów.
- **Regresja wizualna:** zrzuty 19 stron w 4 wariantach i 7 stanów interfejsu. Zmieniły się tylko opisane miejsca: pola współrzędnych, wyższe etykiety kategorii, zdjęcie galerii w przycisku i kolor obrysu fokusu.
- **Testy regresyjne:** 12 zestawów (architektura, routing, obiektowość, PostgreSQL, schemat bazy, opisy spotów, formularze, obsługa błędów PHP, dane demonstracyjne, JavaScript, Fetch API w przeglądarce i na serwerze), 685 sprawdzeń, 0 błędów.
