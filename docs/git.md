# Praca z Gitem

[← README](../README.md)

Repozytorium: https://github.com/AimBought/SpotScout. Gałąź `main` zawiera zawsze aktualną, działającą wersję aplikacji.

- [Przebieg zmiany](#przebieg-zmiany)
- [Nazwy gałęzi](#nazwy-gałęzi)
- [Komunikaty commitów](#komunikaty-commitów)
- [Zasady](#zasady)

## Przebieg zmiany

1. Z aktualnego `main` tworzona jest osobna gałąź dla jednej funkcji lub poprawki.
2. Zmiana trafia do kilku małych commitów, z których każdy opisuje jedną logiczną rzecz.
3. Gałąź jest wypychana na GitHuba i łączona z `main` przez Pull Request (merge commit zachowuje gałąź w historii).
4. Nic nie jest commitowane bezpośrednio na `main`.

Wszystkie zamknięte Pull Requesty: https://github.com/AimBought/SpotScout/pulls?q=is%3Apr+is%3Aclosed

## Nazwy gałęzi

| Prefiks | Przeznaczenie | Przykład z historii |
|---|---|---|
| `feat/` (wcześniej `feature/`) | Nowa funkcja | `feature/spot-bookmarks`, `feat/cli-admin-promotion` |
| `fix/` | Poprawka błędu | `fix/router-id-validation` |
| `refactor/` | Zmiana struktury kodu bez zmiany działania | `refactor/controller-dependencies` |
| `docs/` | Dokumentacja | `docs/erd-diagram` |
| `style/` | Wygląd interfejsu | `style/views-improvements` |
| `chore/` | Konfiguracja, narzędzia, dane | `chore/consolidated-sql-export` |

## Komunikaty commitów

Komunikaty stosują konwencję [Conventional Commits](https://www.conventionalcommits.org/): `typ(zakres): opis` w trybie rozkazującym, np.:

```text
feat(bookmarks): implement spot bookmarking with async toggle and profile integration
fix(routing): validate path parameter ID range before casting to int
refactor(architecture): move upload, session and category logic out of controllers and views
docs(readme): add Mermaid ERD with cardinalities and ON DELETE rules
chore(db): add consolidated SQL export with current schema and safe demo data
```

## Zasady

- Jedna gałąź i jeden Pull Request na jedną funkcję lub poprawkę.
- Małe, logiczne commity zamiast jednego zbiorczego.
- Hasła i klucze tylko w pliku `.env` albo w menedżerze sekretów, nigdy w repozytorium (patrz [Konfiguracja i sekrety](konfiguracja.md)).

Historię zmian scalonych do `main` (jeden wpis na Pull Request) pokazuje polecenie:

```bash
git log --oneline --first-parent main
```
