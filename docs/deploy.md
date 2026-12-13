# Deploy

[← README](../README.md) · Schemat wdrożenia zawiera sekcja [Deploy](../README.md#deploy) w README.

Aplikacja nie jest teraz wdrożona publicznie, a ten plik opisuje, jak to zrobić. Wdrożenie używa tych samych obrazów Dockera co środowisko lokalne i konfiguracji produkcyjnej z [docker-compose.prod.yaml](../docker-compose.prod.yaml). Nie wymaga zmian w kodzie. Polecenia z tej instrukcji wykonałem na czystym, symulowanym serwerze (patrz [Sprawdzenie instrukcji](#sprawdzenie-instrukcji)).

- [Wybór serwera](#wybór-serwera)
- [Pierwsze wdrożenie](#pierwsze-wdrożenie)
- [Lista kontrolna po wdrożeniu](#lista-kontrolna-po-wdrożeniu)
- [Aktualizacja do nowej wersji](#aktualizacja-do-nowej-wersji)
- [Kopia zapasowa i odtworzenie](#kopia-zapasowa-i-odtworzenie)
- [Sprawdzenie instrukcji](#sprawdzenie-instrukcji)
- [Ograniczenia wdrożenia](#ograniczenia-wdrożenia)

## Wybór serwera

Projekt to cztery współpracujące kontenery i dwa wolumeny z trwałymi danymi, dlatego potrzebuje zwykłej maszyny wirtualnej z Dockerem. Hosting współdzielony PHP nie uruchomi plików Compose.

| Opcja | Koszt | Uwagi |
|---|---|---|
| [Azure for Students](https://azure.microsoft.com/en-us/free/students) | 100 USD na 12 miesięcy, bez karty | Dla studentów studiów dziennych z uczelnianym adresem e-mail. Maszyna może mieć darmową nazwę `nazwa.region.cloudapp.azure.com`, więc nie trzeba kupować domeny |
| Dowolny VPS, np. [Hetzner Cloud](https://www.hetzner.com/cloud/) | około 6 € miesięcznie (grudzień 2026) | Potrzebna własna domena |

Wymagania: Linux (np. Ubuntu 24.04 LTS), 1 procesor i co najmniej 1 GB pamięci, 10 GB dysku, publiczny adres IPv4. Potrzebne jest też konto SMTP u dostawcy poczty, bo konfiguracja produkcyjna wymaga prawdziwego serwera pocztowego.

## Pierwsze wdrożenie

Polecenia wykonuj na serwerze jako administrator (`sudo -i`). Zamiast `spotscout.example.com` wpisz swoją domenę.

**1. Serwer i domena**

- Zainstaluj Docker Engine z wtyczką Compose ([instrukcja dla Ubuntu](https://docs.docker.com/engine/install/ubuntu/)) oraz Git.
- W zaporze (na Azure: *Networking* maszyny) otwórz porty 22, 80 i 443. Inne porty nie są potrzebne: baza nie jest dostępna z internetu.
- W ustawieniach domeny dodaj rekord `A` z adresem IPv4 serwera. Nie dodawaj rekordu `AAAA`: połączenia IPv6 Docker może przekazać ze wspólnym adresem, a wtedy [limit prób logowania](bezpieczenstwo.md#limit-prób-logowania-i-dziennik) liczyłby wszystkich razem.

**2. Kod z gałęzi `main`**

```bash
git clone https://github.com/AimBought/SpotScout.git /opt/spotscout
cd /opt/spotscout
```

**3. Konfiguracja**

Utwórz plik `/opt/spotscout/.env` bez haseł. Pozostałe zmienne mają wartości domyślne (patrz [Zmienne środowiskowe](../README.md#zmienne-środowiskowe)):

```dotenv
COMPOSE_FILE=docker-compose.yaml:docker-compose.prod.yaml:/etc/spotscout/compose.server.yaml
APP_PORT=80
APP_HTTPS_PORT=443
APP_URL=https://spotscout.example.com
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_ENCRYPTION=starttls
MAIL_USERNAME=spotscout@example.com
MAIL_FROM_ADDRESS=noreply@example.com
```

Hasła i ustawienia tego jednego serwera zapisz poza katalogiem projektu. Hasło bazy zostanie wylosowane:

```bash
install -d -m 700 /etc/spotscout
echo "POSTGRES_PASSWORD='$(openssl rand -hex 24)'" > /etc/spotscout/secrets.env
chmod 600 /etc/spotscout/secrets.env
```

Hasło SMTP dopisz w edytorze (`nano /etc/spotscout/secrets.env`), żeby nie trafiło do historii terminala. Pojedynczy cudzysłów chroni znaki specjalne, np. `$`:

```dotenv
MAIL_PASSWORD='hasło do serwera SMTP'
```

Ostatni plik sprawia, że kontenery wstają same po restarcie serwera:

```bash
cat > /etc/spotscout/compose.server.yaml <<'EOF'
services:
  server: {restart: unless-stopped}
  php: {restart: unless-stopped}
  scheduler: {restart: unless-stopped}
  db: {restart: unless-stopped}
EOF
```

**4. Certyfikat HTTPS**

[Certbot](https://certbot.eff.org/) pobiera darmowy certyfikat Let's Encrypt. Port 80 musi być wtedy wolny, dlatego ten krok jest przed startem aplikacji:

```bash
docker run --rm -p 80:80 -v /etc/letsencrypt:/etc/letsencrypt certbot/certbot \
  certonly --standalone --non-interactive --agree-tos -m admin@example.com -d spotscout.example.com
```

**5. Start aplikacji**

```bash
set -a; . /etc/spotscout/secrets.env; set +a     # hasła tylko w tej sesji terminala
docker compose up --build -d --wait
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/fullchain.pem server:/etc/nginx/certs/spotscout.crt
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/privkey.pem server:/etc/nginx/certs/spotscout.key
docker compose exec server nginx -s reload
docker compose exec php composer install --no-dev --optimize-autoloader     # usuwa PHPUnit z serwera
```

Pierwszy start tworzy pustą bazę i wykonuje wszystkie migracje. Kont demonstracyjnych nie ma.

**6. Konto administratora**

Zarejestruj konto na stronie i nadaj mu rolę (patrz [Pierwsze konto administratora](logowanie-i-role.md#pierwsze-konto-administratora)):

```bash
docker compose exec php php bin/promote-first-admin.php admin@example.com
```

**7. Odnawianie certyfikatu**

Certyfikat Let's Encrypt jest ważny najwyżej 90 dni. Skrypt uruchamiany co tydzień odnawia go, gdy zbliża się koniec ważności. Strona jest wtedy niedostępna przez kilka sekund, bo certbot potrzebuje portu 80:

```bash
cat > /etc/cron.weekly/spotscout-cert <<'EOF'
#!/bin/sh
cd /opt/spotscout || exit 1
docker compose stop server
docker run --rm -p 80:80 -v /etc/letsencrypt:/etc/letsencrypt certbot/certbot renew --no-random-sleep-on-renew
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/fullchain.pem server:/etc/nginx/certs/spotscout.crt
docker compose cp -L /etc/letsencrypt/live/spotscout.example.com/privkey.pem server:/etc/nginx/certs/spotscout.key
docker compose start server
EOF
chmod +x /etc/cron.weekly/spotscout-cert
```

Opcja `--no-random-sleep-on-renew` jest ważna: bez niej certbot uruchomiony z harmonogramu czeka losowo do 8 minut, a strona przez ten czas nie działa. Nieudane odnowienie nie wyłącza strony, bo nginx wstaje z poprzednim certyfikatem.

## Lista kontrolna po wdrożeniu

| Co | Jak sprawdzić | Oczekiwany wynik |
|---|---|---|
| Publiczny adres i certyfikat | `curl -I https://spotscout.example.com/login` z innego komputera | 200, bez ostrzeżenia o certyfikacie |
| Przekierowanie na HTTPS | `curl -I http://spotscout.example.com/login` | 301 na `https://` |
| Wersja z gałęzi `main` | `git fetch origin && git rev-parse HEAD origin/main` | dwa identyczne identyfikatory |
| Konfiguracja produkcyjna | `docker compose ps` | cztery usługi: `server`, `php`, `scheduler`, `db`. Porty publikuje tylko `server` |
| Baza i e-maile | rejestracja konta i logowanie | konto działa, wiadomość powitalna przychodzi |
| Uploady | dodanie spotu ze zdjęciem | zdjęcie wyświetla się także po restarcie serwera |
| Brak błędów | `docker compose logs php` | brak wpisów o błędach |

## Aktualizacja do nowej wersji

Zrób najpierw [kopię zapasową](#kopia-zapasowa-i-odtworzenie). Potem:

```bash
cd /opt/spotscout
git fetch origin
git diff --name-only HEAD origin/main -- database     # lista nowych migracji
git pull --ff-only
set -a; . /etc/spotscout/secrets.env; set +a
docker compose up --build -d --wait
docker compose exec php composer install --no-dev --optimize-autoloader
docker compose restart server                         # nginx zapamiętuje adres kontenera php
```

Docker wykonuje migracje tylko na pustej bazie. Każdą nową migrację z listy uruchom ręcznie, w kolejności numerów:

```bash
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/28-nazwa.sql'
```

## Kopia zapasowa i odtworzenie

Trwałe dane to baza i zdjęcia. Kopię przenieś poza serwer, np. poleceniem `scp`:

```bash
mkdir -p /var/backups/spotscout && cd /opt/spotscout
docker compose exec -T db pg_dump -U wdpai_user -d wdpai_db -Fc > /var/backups/spotscout/baza.dump
docker compose exec -T php tar -C /app/public -czf - uploads > /var/backups/spotscout/zdjecia.tar.gz
```

Odtworzenie **zastępuje obecną zawartość bazy**. Na nowym serwerze wykonaj najpierw kroki 1–5, a potem:

```bash
cd /opt/spotscout
set -a; . /etc/spotscout/secrets.env; set +a
docker compose stop server scheduler
docker compose exec -T db pg_restore -U wdpai_user -d wdpai_db --clean --if-exists --single-transaction < /var/backups/spotscout/baza.dump
docker compose exec -T php tar -C /app/public -xzf - < /var/backups/spotscout/zdjecia.tar.gz
docker compose start server scheduler
```

Usługa `scheduler` jest zatrzymana, żeby w trakcie odtwarzania nie usunęła zdjęć, do których baza jeszcze nie ma odwołań.

## Sprawdzenie instrukcji

Serwer zastąpił kontener z czystym Linuksem i własnym Dockerem, a stronę otwierał drugi kontener jako osobny komputer. Wykonałem na nim kroki 2–7, aktualizację i odtworzenie:

- **Certyfikat.** Wystawił go testowy serwer Let's Encrypt ([Pebble](https://github.com/letsencrypt/pebble)) po sprawdzeniu domeny przez port 80. Połączenie przechodzi weryfikację, a HTTP przekierowuje na HTTPS. Wymuszone odnowienie podmieniło certyfikat z przerwą 5 s.
- **Aplikacja.** Rejestracja, nadanie roli administratora, logowanie, panel i spot ze zdjęciem działają. W logu jest prawdziwy adres IP użytkownika, więc limit prób logowania działa osobno dla każdego.
- **Restart serwera.** Wszystkie kontenery wstały same, a hasła, baza i zdjęcia zostały.
- **Aktualizacja.** Nowy commit w `main` z dodatkową migracją pojawił się na stronie, a `git rev-parse` pokazał ten sam identyfikator na serwerze i w `main`.
- **Kopia.** Po usunięciu wszystkich wolumenów konto, spot i zdjęcie wróciły z kopii.
- **Mały serwer.** Budowanie wszystkich obrazów przy działającej aplikacji mieści się w limicie 1 GB pamięci.

## Ograniczenia wdrożenia

- **Nie sprawdziłem prawdziwej domeny, maszyny w chmurze ani zewnętrznego serwera SMTP.** Wysyłkę przez serwer z logowaniem i STARTTLS sprawdziłem osobno (patrz [Weryfikacja konfiguracji](konfiguracja.md#weryfikacja-konfiguracji)).
- **Aktualizacja jest ręczna i oznacza krótką przerwę.** Dla jednego serwera to wystarcza, więc nie dodawałem automatycznego wdrażania.
- **Nagłówek HSTS nie jest wysyłany** (powód i sposób włączenia: [HTTPS w środowisku lokalnym](bezpieczenstwo.md#https-w-środowisku-lokalnym)).
