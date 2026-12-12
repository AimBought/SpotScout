#!/usr/bin/env bash
# Sprawdza, czy database-export.sql jest aktualny i bezpieczny. W tymczasowym kontenerze
# PostgreSQL (ten sam obraz co usługa db) buduje dwie bazy:
#   from_migrations: migracje database/01–27 i database/demo-data.sql (tak jak Docker),
#   from_export:     pusta baza z zaimportowanym database-export.sql,
# a potem porównuje ich schemat i dane. Nie dotyka bazy z docker compose.
#
# Użycie (z katalogu projektu, w Git Bash, WSL, Linuksie lub macOS):
#   bash bin/check-database-export.sh
# Wymaga tylko Dockera. Kod wyjścia 0 oznacza, że wszystkie sprawdzenia przeszły.
set -euo pipefail

cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1

IMAGE=$(sed -n 's/^FROM[[:space:]]\{1,\}//p' docker/db/Dockerfile | head -1)
CONTAINER="spotscout-export-check-$$"
EXPORT=database-export.sql
DEMO=database/demo-data.sql
FAILED=0

ok() { echo "OK    $1"; }
fail() { echo "BŁĄD  $1"; FAILED=1; }
host_path() { if command -v cygpath >/dev/null 2>&1; then cygpath -m "$1"; else printf '%s' "$1"; fi; }
cleanup() { docker rm -f "$CONTAINER" >/dev/null 2>&1 || true; }
trap cleanup EXIT
query() { docker exec -i "$CONTAINER" psql -X -q -t -A -v ON_ERROR_STOP=1 -U check -d "$1"; }

echo "Obraz bazy: $IMAGE"
# Kontener nie publikuje portów i znika po teście, więc baza działa bez hasła (trust).
docker run -d --name "$CONTAINER" -e POSTGRES_USER=check -e POSTGRES_HOST_AUTH_METHOD=trust -e POSTGRES_DB=from_migrations \
    -v "$(host_path "$PWD/database"):/docker-entrypoint-initdb.d:ro" \
    -v "$(host_path "$PWD/$EXPORT"):/export/database-export.sql:ro" \
    "$IMAGE" >/dev/null

# 1. Baza z migracji i danych demo (ten sam proces co pierwszy start Dockera).
ready=0
for _ in $(seq 1 90); do
    if docker logs "$CONTAINER" 2>&1 | grep -q 'PostgreSQL init process complete'; then
        if docker exec "$CONTAINER" pg_isready -q -U check -d from_migrations; then ready=1; break; fi
    elif [ "$(docker inspect -f '{{.State.Running}}' "$CONTAINER")" != "true" ]; then
        break
    fi
    sleep 2
done
if [ "$ready" -ne 1 ]; then
    docker logs "$CONTAINER" 2>&1 | grep -E 'ERROR|FATAL' | head -5
    fail "baza z migracji i demo-data.sql nie wystartowała"
    exit 1
fi
ok "migracje i demo-data.sql wykonane na pustej bazie"

# 2. Import eksportu do nowej, pustej bazy.
docker exec "$CONTAINER" createdb -U check from_export
if output=$(docker exec "$CONTAINER" psql -X -q -v ON_ERROR_STOP=1 -U check -d from_export -f /export/database-export.sql 2>&1 >/dev/null); then
    ok "import $EXPORT do pustej bazy (bez błędów)"
else
    fail "import $EXPORT: $output"
    exit 1
fi

# 3. Sekcja danych eksportu to dokładna kopia demo-data.sql. --strip-trailing-cr: na Windowsie
#    (core.autocrlf) pliki mają końce linii CRLF, a sed w Git Bash usuwa znak CR.
if sed -n '/^-- ===== DANE DEMONSTRACYJNE: początek/,/^-- ===== DANE DEMONSTRACYJNE: koniec/p' "$EXPORT" | sed '1d;$d' | diff -q --strip-trailing-cr - "$DEMO" >/dev/null; then
    ok "sekcja danych eksportu jest identyczna z $DEMO"
else
    fail "sekcja danych eksportu różni się od $DEMO (skopiuj plik między znaczniki DANE DEMONSTRACYJNE)"
fi

# 4. Schemat: kolumny, typy, wartości domyślne, IDENTITY, ograniczenia, indeksy, komentarze,
#    definicje widoków i funkcji oraz wyzwalacze (białe znaki w definicjach są ujednolicane).
describe() {
    query "$1" <<'SQL'
SELECT 'COL ' || table_name || '.' || column_name || ' ' || data_type
       || coalesce('(' || character_maximum_length || ')', '')
       || coalesce('(' || numeric_precision || ',' || numeric_scale || ')', '')
       || CASE WHEN is_nullable = 'NO' THEN ' NOT NULL' ELSE '' END
       || ' ' || CASE WHEN is_identity = 'YES' THEN 'IDENTITY ' || identity_generation ELSE coalesce(column_default, '-') END
FROM information_schema.columns WHERE table_schema = 'public'
UNION ALL
SELECT 'CON ' || conrelid::regclass || ' ' || conname || ' ' || pg_get_constraintdef(oid)
FROM pg_constraint WHERE connamespace = 'public'::regnamespace
UNION ALL
SELECT 'IDX ' || tablename || ' ' || indexdef FROM pg_indexes WHERE schemaname = 'public'
UNION ALL
SELECT 'CMT ' || c.relname || '.' || a.attname || ' ' || d.description
FROM pg_description d
JOIN pg_class c ON c.oid = d.objoid
JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = d.objsubid
WHERE c.relnamespace = 'public'::regnamespace
UNION ALL
SELECT 'CMT ' || c.relname || ' ' || d.description
FROM pg_description d
JOIN pg_class c ON c.oid = d.objoid AND d.classoid = 'pg_class'::regclass AND d.objsubid = 0
WHERE c.relnamespace = 'public'::regnamespace
UNION ALL
SELECT 'VIEW ' || c.relname || ' ' || regexp_replace(pg_get_viewdef(c.oid), '\s+', ' ', 'g')
FROM pg_class c WHERE c.relnamespace = 'public'::regnamespace AND c.relkind IN ('v', 'm')
UNION ALL
SELECT 'FUN ' || p.oid::regprocedure || ' ' || regexp_replace(pg_get_functiondef(p.oid), '\s+', ' ', 'g')
       || coalesce(' COMMENT ' || obj_description(p.oid, 'pg_proc'), '')
FROM pg_proc p WHERE p.pronamespace = 'public'::regnamespace
UNION ALL
SELECT 'TRG ' || t.tgrelid::regclass || ' ' || pg_get_triggerdef(t.oid) || ' enabled=' || t.tgenabled::text
FROM pg_trigger t JOIN pg_class c ON c.oid = t.tgrelid
WHERE NOT t.tgisinternal AND c.relnamespace = 'public'::regnamespace
ORDER BY 1;
SQL
}
if ! schema_from_export=$(describe from_export) || [ -z "$schema_from_export" ]; then
    # Błąd zapytania w obu bazach dałby dwa puste wyniki, które diff uznałby za zgodne.
    fail "nie udało się odczytać schematu z bazy from_export"
elif schema_diff=$(diff <(describe from_migrations) <(printf '%s\n' "$schema_from_export")); then
    ok "schemat eksportu jest identyczny ze schematem z migracji ($(printf '%s\n' "$schema_from_export" | wc -l | tr -d ' ') elementów)"
else
    fail "schemat eksportu różni się od schematu z migracji:"
    echo "$schema_diff" | head -20
fi

# 5. Dane: pełny zrzut danych obu baz musi być identyczny.
data_dump() {
    docker exec "$CONTAINER" pg_dump -U check -d "$1" --data-only --column-inserts --no-owner --no-privileges \
        | grep -v -e '^--' -e '^$' -e '^\\restrict' -e '^\\unrestrict'
}
if data_diff=$(diff <(data_dump from_migrations) <(data_dump from_export)); then
    counts=$(query from_export <<'SQL'
SELECT string_agg(table_name || ' ' || (xpath('/row/c/text()', query_to_xml(format('SELECT count(*) AS c FROM public.%I', table_name), false, true, '')))[1]::text, ', ' ORDER BY table_name)
FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE';
SQL
)
    ok "dane eksportu są identyczne z danymi z migracji ($counts)"
else
    fail "dane eksportu różnią się od danych z migracji:"
    echo "$data_diff" | head -20
fi

# 6. Brak danych osobowych: każdy adres e-mail musi należeć do domeny zarezerwowanej na przykłady.
emails=$(grep -oE '[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}' "$EXPORT" | sort -u || true)
bad_emails=$(printf '%s\n' "$emails" | grep -vE '@([A-Za-z0-9-]+\.)*(example|test|invalid|localhost)$|@example\.(com|org|net)$' | grep -v '^$' || true)
if [ -z "$bad_emails" ]; then
    ok "adresy e-mail tylko w domenach przykładowych ($(printf '%s\n' "$emails" | grep -c @) adresy)"
else
    fail "adresy spoza domen przykładowych: $bad_emails"
fi

# 7. Brak sekretów: kluczy prywatnych, tokenów ani haseł zapisanych jawnie.
if grep -nEi 'BEGIN [A-Z ]*PRIVATE KEY|api[_-]?key|secret|token|password[[:space:]]*[:=]' "$EXPORT" | grep -vi 'password_hash' >/dev/null; then
    fail "eksport zawiera wzorzec podobny do sekretu:"
    grep -nEi 'BEGIN [A-Z ]*PRIVATE KEY|api[_-]?key|secret|token|password[[:space:]]*[:=]' "$EXPORT" | grep -vi 'password_hash' | head -5
else
    ok "brak kluczy, tokenów i jawnych haseł (w tabeli users są tylko hashe hasła demo)"
fi

if [ "$FAILED" -eq 0 ]; then
    echo "WYNIK: eksport jest aktualny i bezpieczny"
else
    echo "WYNIK: wykryto problemy"
fi
exit "$FAILED"
