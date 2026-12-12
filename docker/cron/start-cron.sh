#!/bin/sh
# Punkt startowy usługi scheduler: crond z BusyBox uruchamia bin/cleanup.php według CLEANUP_SCHEDULE.
# Opis zadania, harmonogramu i testowania: README, sekcja "Zadanie cykliczne (CRON)".
set -eu

# Harmonogram w składni crona: minuta, godzina, dzień miesiąca, miesiąc, dzień tygodnia (czas UTC).
schedule="${CLEANUP_SCHEDULE:-30 3 * * *}"
set -f
# shellcheck disable=SC2086 # celowy podział na pola; set -f wyłącza rozwijanie gwiazdek
set -- $schedule
set +f
if [ "$#" -ne 5 ]; then
    echo "[scheduler] CLEANUP_SCHEDULE musi mieć 5 pól crona, np. \"30 3 * * *\" (jest: \"$schedule\")" >&2
    exit 1
fi
schedule="$1 $2 $3 $4 $5"

# crond uruchamia zadania bez zmiennych środowiskowych kontenera. Zapisujemy je (dane połączenia z bazą)
# do pliku czytelnego tylko dla roota, a zadanie wczytuje go przed startem.
umask 077
export -p > /run/spotscout-cron.env

# Zadanie działa jako www-data, z tymi samymi uprawnieniami co aplikacja. crond nie przekazuje wyjścia
# zadań do logu kontenera, dlatego jest ono przekierowane do procesu 1 (docker compose logs scheduler).
command="/usr/local/bin/php /app/bin/cleanup.php"
printf '%s . /run/spotscout-cron.env && su -s /bin/sh www-data -c "%s" > /proc/1/fd/1 2> /proc/1/fd/2\n' \
    "$schedule" "$command" > /etc/crontabs/root

echo "[scheduler] cleanup: harmonogram \"$schedule\" (UTC), polecenie: php bin/cleanup.php"
# -f: crond działa na pierwszym planie jako proces 1; -d 8: tylko błędy crond na standardowe wyjście błędów.
exec crond -f -d 8
