# Wysyłka e-maili (SMTP)

[← README](../README.md) · Listę wiadomości i sposób przetestowania opisuje sekcja [Wysyłka e-maili (SMTP)](../README.md#wysyłka-e-maili-smtp) w README.

- [Jak działa wysyłka](#jak-działa-wysyłka)
- [Dane serwera ze środowiska](#dane-serwera-ze-środowiska)
- [Obsługa błędów wysyłki](#obsługa-błędów-wysyłki)
- [Weryfikacja wysyłki e-maili](#weryfikacja-wysyłki-e-maili)

## Jak działa wysyłka

```mermaid
flowchart LR
    controller["SecurityController"] -->|MailerInterface| service["MailService<br/>treść wiadomości"]
    service -->|"MailTransportInterface"| transport["SmtpMailTransport<br/>PHPMailer"]
    transport -->|SMTP| server["Mailpit albo<br/>zewnętrzny serwer"]
```

- [MailService](../src/Service/MailService.php) układa treść: teksty z katalogu, link do aplikacji, HTML z szablonu przez [EmailTemplate](../src/View/EmailTemplate.php). Nie wie, jak wiadomość zostanie dostarczona.
- [SmtpMailTransport](../src/Service/SmtpMailTransport.php) to jedyna klasa, która używa PHPMailera. Ustawia szyfrowanie, logowanie i limity czasu.
- [SmtpSettings](../src/DTO/SmtpSettings.php) przechowuje dane serwera i sprawdza je przy tworzeniu obiektu.

## Dane serwera ze środowiska

Zmienne `MAIL_*` i `APP_URL` opisuje tabela w sekcji [Zmienne środowiskowe](../README.md#zmienne-środowiskowe). Lokalne wartości domyślne wskazują Mailpit, więc demo działa bez konfiguracji. Zewnętrzny serwer ustawisz w `.env`, np.:

```dotenv
APP_URL=https://spotscout.example.com
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_ENCRYPTION=starttls
MAIL_USERNAME=spotscout@example.com
MAIL_PASSWORD='hasło do serwera'
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME=SpotScout
```

Po zmianie uruchom `docker compose up -d php`. Hasło ze znakami specjalnymi (np. `$`, `#` albo spacja) zapisz w pojedynczym cudzysłowie, inaczej Docker Compose może je zmienić przy odczycie.

- **Hasło nie trafia do repozytorium ani do logu.** Lokalnie jest w pliku `.env`, którego Git nie śledzi, a na produkcji w [sekrecie](konfiguracja.md). Komunikaty błędów go nie zawierają, co sprawdzają testy.
- **Hasło nie idzie otwartym tekstem.** Logowanie wymaga `starttls` albo `tls`, a certyfikat serwera musi być zaufany. Bez tego wiadomość nie zostanie wysłana.
- **Link nie zależy od żądania.** Adres w wiadomości pochodzi z `APP_URL`, a nie z nagłówka `Host`, który może podać każdy. Inaczej ktoś mógłby wysłać cudzemu adresowi wiadomość z linkiem do własnej strony.

## Obsługa błędów wysyłki

| Sytuacja | Co widzi użytkownik | Co jest w logu (`docker compose logs php`) |
|---|---|---|
| Serwer niedostępny | Konto powstaje. Strona logowania pokazuje „Rejestracja zakończona, ale nie udało się wysłać e-maila.” | `Could not connect to SMTP host` i przyczyna |
| Serwer nie odpowiada | To samo, najpóźniej po 10 s czekania na jedną odpowiedź (domyślny limit PHPMailera to 300 s) | `Could not connect to SMTP host` |
| Złe dane logowania, niezaufany certyfikat, odrzucony odbiorca | To samo | Powód podany przez serwer, bez hasła |
| Błędna zmienna, np. `MAIL_ENCRYPTION=ssl`, `MAIL_PORT=abc`, login bez hasła | Strona 500 bez szczegółów | Nazwa zmiennej i dozwolone wartości |

`SmtpMailTransport` zamienia każdy błąd na `RuntimeException`. [SecurityController::sendRegistrationMail()](../src/Controller/SecurityController.php#L269) zapisuje go w logu i przekierowuje z parametrem `mail=failed`. Błędna konfiguracja zatrzymuje aplikację od razu, żeby literówka w `.env` wyszła przy starcie, a nie przy pierwszej rejestracji.

## Weryfikacja wysyłki e-maili

- **Testy jednostkowe.** 33 testy w trzech klasach (tabela w sekcji [Co jest testowane](testy.md#co-jest-testowane)). Dwanaście celowych błędów w kodzie poczty zostało wykrytych, najważniejsze są w sekcji [Weryfikacja testów](testy.md#weryfikacja-testów).
- **Scenariusz na świeżym środowisku demo (38 sprawdzeń, wszystkie przechodzą).** Prawdziwa rejestracja przez HTTP i prawdziwe serwery SMTP:
  - Mailpit z ustawieniami domyślnymi: obie wiadomości, obie wersje językowe, HTML i tekst, nagłówki `Date` i `Message-ID`. Link z wiadomości otwiera stronę logowania.
  - Nazwa użytkownika z kodem HTML jest zabezpieczona, a podrobiony nagłówek `Host` nie zmienia linku.
  - Mailpit zatrzymany: rejestracja kończy się z `mail=failed`, logowanie na nowe konto działa, log podaje przyczynę. Po uruchomieniu Mailpit wysyłka działa bez restartu aplikacji.
  - Drugi serwer z logowaniem i certyfikatem: wysyłka przez STARTTLS i przez TLS od początku połączenia. Hasło zawierało znaki `$` i `#`.
  - Złe hasło, niezaufany certyfikat i odrzucony odbiorca: `mail=failed`, powód w jednej linii logu, bez hasła.
  - Serwer, który przyjmuje połączenie i milczy: użytkownik dostaje odpowiedź po około 11 s.
  - Pięć błędnych konfiguracji: strona 500 bez szczegółów, nazwa zmiennej w logu.
- **Aktualizacja istniejącego środowiska.** Na starym wolumenie `php-vendor`, bez PHPMailera, strony działają, a błąd 500 daje tylko rejestracja. Po `docker compose exec php composer install` wysyłka działa.
- **Wygląd.** Wiadomość sprawdzona w przeglądarce przy szerokości 800 i 360 px: mieści się bez przewijania w poziomie.
- **Bezpieczeństwo pakietów.** `composer audit` nie zgłasza znanych podatności (12 grudnia 2026).
