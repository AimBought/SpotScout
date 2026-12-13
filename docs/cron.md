# Zadanie cykliczne (CRON)

[← README](../README.md) · Zakres czyszczenia, harmonogram, polecenie i sposób przetestowania opisuje sekcja [Zadanie cykliczne (CRON)](../README.md#zadanie-cykliczne-cron) w README.

- [Jak działa harmonogram](#jak-działa-harmonogram)
- [Wynik i log](#wynik-i-log)
- [Bezpieczne ponowienie](#bezpieczne-ponowienie)
- [Weryfikacja zadania cyklicznego](#weryfikacja-zadania-cyklicznego)

## Jak działa harmonogram

Usługa `scheduler` w [docker-compose.yaml](../docker-compose.yaml) używa tego samego obrazu, kodu, wolumenu `uploads` i zmiennych bazy co usługa `php`. Procesem głównym kontenera jest `crond` z BusyBox, który jest częścią obrazu Alpine, więc projekt nie ma nowych zależności. PHP-FPM zostaje jedynym procesem kontenera `php`.

Skrypt startowy [docker/cron/start-cron.sh](../docker/cron/start-cron.sh):
1. sprawdza, czy `CLEANUP_SCHEDULE` ma 5 pól;
2. zapisuje zmienne środowiskowe kontenera do pliku dostępnego tylko dla roota (uprawnienia `600`), bo `crond` uruchamia zadania bez tych zmiennych;
3. tworzy crontab z jednym zadaniem i uruchamia `crond` na pierwszym planie.

```text
30 3 * * * . /run/spotscout-cron.env && su -s /bin/sh www-data -c "/usr/local/bin/php /app/bin/cleanup.php" > /proc/1/fd/1 2> /proc/1/fd/2
```

Zadanie działa jako `www-data`, z tymi samymi uprawnieniami co aplikacja. Jego wyjście trafia do logu kontenera (`docker compose logs scheduler`).

Kod zadania:
- [bin/cleanup.php](../bin/cleanup.php) tylko łączy obiekty i wypisuje log;
- logikę ma [CleanupService](../src/Service/CleanupService.php), który korzysta z repozytoriów i magazynu zdjęć przez interfejsy, więc testy jednostkowe podstawiają atrapy.

```text
CleanupService::run()
├─ blokada pg_try_advisory_lock            (zajęta: zapis "skipped" i koniec)
├─ przerwane uruchomienia: running → failed
├─ start: wiersz "running" w maintenance_runs
├─ login_attempts starsze niż doba
├─ pliki bez odwołań, starsze niż doba     (błąd jednego pliku nie przerywa pozostałych)
├─ maintenance_runs starsze niż 90 dni
└─ zapis statusu i wyniku, zwolnienie blokady
```

## Wynik i log

Każde uruchomienie wypisuje wiersze z czasem UTC w formacie `klucz=wartość`, wygodnym do przeszukiwania (`docker compose logs scheduler | grep status=failed`):

```text
scheduler-1  | [2026-12-08T20:01:02+00:00] cleanup deleted /uploads/spots/spot_9a9a9a9a9a9a9a9a9a9a9a9a9a9a9a9a.png
scheduler-1  | [2026-12-08T20:01:02+00:00] cleanup run=16 status=succeeded login_attempts=0 orphan_files=1 failed_files=0 old_runs=0
```

Ten sam wynik zostaje w tabeli `maintenance_runs` ([migracja 27](../database/27-maintenance-runs.sql)):

```bash
docker compose exec db psql -U wdpai_user -d wdpai_db -c "SELECT id, status, started_at, finished_at, result FROM maintenance_runs ORDER BY id DESC LIMIT 5"
```

| Status | Znaczenie |
|---|---|
| `running` | Zadanie trwa. Wiersz, który został po przerwanym procesie, następne uruchomienie zmienia na `failed` z `"error": "interrupted"` |
| `succeeded` | Wszystkie kroki wykonane |
| `failed` | Błąd albo plik, którego nie udało się usunąć. `result` zawiera komunikat błędu (`error`) i listę takich plików (`failed_files`) |
| `skipped` | Pominięte, bo poprzednie uruchomienie jeszcze trwa (`"reason": "already_running"`) |

Przykładowy `result`:

```json
{"login_attempts_deleted": 3, "orphan_files_deleted": 2, "deleted_files": ["/uploads/avatars/avatar_b2b2…png", "/uploads/spots/spot_a1a1…jpg"], "failed_files": [], "old_runs_deleted": 1}
```

Ograniczenia `CHECK` w bazie pilnują poprawności historii: dozwolone statusy, czas zakończenia tylko dla zakończonych uruchomień i nie wcześniejszy niż start, wynik zawsze jako obiekt JSON.

## Bezpieczne ponowienie

- **Idempotentność.** Każdy krok usuwa tylko to, co w chwili uruchomienia spełnia warunki. Ponowne uruchomienie zaraz po poprzednim kończy się wynikiem `login_attempts=0 orphan_files=0`.
- **Jedno uruchomienie naraz.** Zadanie zakłada blokadę doradczą PostgreSQL (`pg_try_advisory_lock`). Drugie uruchomienie w tym samym czasie, np. ręczne w trakcie zadania z crona, zapisuje `skipped` i kończy się kodem 0. Blokada należy do połączenia z bazą, więc baza zwalnia ją sama także wtedy, gdy proces zostanie zabity.
- **Przerwane uruchomienie.** Wiersz `running` po przerwanym procesie następne uruchomienie (już z blokadą) oznacza jako `failed` z `"error": "interrupted"`, więc historia nie pokazuje zadania, które „trwa” w nieskończoność.
- **Błąd jednego pliku.** Plik, którego nie da się usunąć, trafia do logu i do `failed_files`, a zadanie usuwa pozostałe pliki i wykonuje kolejne kroki. Status to `failed` i kod 1, a następne uruchomienie spróbuje ponownie.
- **Błąd bazy.** Uruchomienie kończy się statusem `failed` z komunikatem błędu. Każdy krok to jedno polecenie SQL, więc krok wykonuje się w całości albo wcale.
- **Doba zapasu dla plików.** Plik bez odwołania w bazie może należeć do żądania, które właśnie zapisuje spot. Usuwane są tylko pliki starsze niż doba. Lista plików powstaje przed odczytem odwołań z bazy, więc plik zapisany w międzyczasie jest zawsze młodszy niż doba.
- **Tylko pliki aplikacji.** Zadanie pomija inne nazwy plików (np. dodane ręcznie), podkatalogi i dowiązania symboliczne. Nie rusza też zdjęć demonstracyjnych z `public/images/demo/`, bo są poza katalogiem uploadów. Usuwanie przechodzi przez `LocalImageStorage::delete()`, który odrzuca ścieżki wychodzące poza katalog uploadów.
- **Podgląd bez skutków.** `--dry-run` niczego nie usuwa i nie zapisuje historii, więc można go uruchomić w dowolnym momencie.

## Weryfikacja zadania cyklicznego

- **Testy jednostkowe.** 7 testów `CleanupServiceTest` i 4 nowe testy `LocalImageStorageTest`. Siedem celowych błędów w logice zadania wykrywa po jednym teście (tabela w sekcji [Weryfikacja testów](testy.md#weryfikacja-testów)).
- **Podgląd na bazie z historią.** Na środowisku, na którym aplikacja działała od listopada, `--dry-run` wskazał 38 plików bez odwołań, wszystkie w starszym formacie nazw `uniqid()`. Pominął 6 plików, do których odwołuje się baza. Nie zmienił przy tym plików ani tabel. Pierwsza wersja wzorca znała tylko obecny format nazw i nie znalazła tych plików, dlatego zadanie rozpoznaje oba formaty.
- **Scenariusz na świeżym środowisku demo (57 sprawdzeń, wszystkie przechodzą).**
  - Usługa `scheduler`: proces `crond`, domyślny crontab, plik zmiennych z uprawnieniami `600`, zadanie działa jako `www-data` z danymi połączenia.
  - Migracja 27 uruchomiona drugi raz bez błędu. Baza odrzuca nieznany status, `running` z czasem zakończenia, zakończenie bez czasu, zakończenie przed startem, wynik niebędący obiektem i niepoprawną nazwę zadania.
  - Pliki:
    - usunięte zostały 3 pliki bez odwołań, starsze niż doba: spotu, awatara i plik w starszym formacie nazw;
    - zostały pliki z odwołaniem w `spots`, `spot_images` i `users`, plik sprzed godziny, obce nazwy, plik z innego katalogu i zdjęcia demo.
  - Próby logowania: usunięte 3 starsze niż doba, została próba sprzed 5 minut.
  - Historia: usunięte uruchomienie sprzed 100 dni, zostało sprzed 89 dni, a przerwane `running` zmieniło się na `failed` z `interrupted`.
  - `--dry-run` pokazał dokładnie te same 3 pliki, 3 próby i 1 stare uruchomienie, nie zmieniając plików, tabel ani historii.
  - Drugie uruchomienie: `orphan_files=0`, kod 0.
  - Blokada zajęta w `psql`: `skipped`; po jej zwolnieniu: `succeeded`. Dwa procesy uruchomione jednocześnie: jeden `succeeded`, drugi `skipped`.
  - Brak połączenia z bazą i brak zmiennej środowiskowej: kod 1. Nieznany argument: kod 2. Niepoprawny harmonogram zatrzymuje kontener. Adres `/bin/cleanup.php` w przeglądarce: 404.
  - Harmonogram co minutę: `crond` uruchomił zadanie, które usunęło plik testowy i zapisało `succeeded` w tabeli i w logu kontenera.
- **Błąd pliku na prawdziwym dysku.** Katalog `uploads/spots` ustawiony tylko do odczytu: plik w nim trafił do `failed_files` (status `failed`, kod 1), a plik w `uploads/avatars` został usunięty. Po przywróceniu uprawnień ponowne uruchomienie usunęło pozostały plik i zakończyło się `succeeded`.
- **Eksport bazy.** `bin/check-database-export.sh` potwierdza, że [database-export.sql](../database-export.sql) ma schemat migracji 01–27 (183 elementy) i aktualne dane demo.
