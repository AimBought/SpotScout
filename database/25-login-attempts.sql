-- Nieudane próby logowania: podstawa limitu prób (blokady czasowej). Migrację można uruchomić ponownie.
--
-- Wiersz zapisuje wpisany identyfikator (e-mail albo nazwę), a nie konto: limit działa tak samo dla
-- istniejących i nieistniejących kont, więc nie zdradza, czy konto istnieje. Dlatego tabela nie ma
-- klucza obcego do users. Hasło nigdy nie jest zapisywane. Wiersze starsze niż doba aplikacja usuwa.
CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    identifier VARCHAR(255) NOT NULL,
    ip_address INET NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE login_attempts IS
    'Nieudane próby logowania z ostatniej doby (limit prób); bez haseł i bez klucza obcego do users.';
COMMENT ON COLUMN login_attempts.identifier IS
    'Wpisany e-mail albo nazwa użytkownika, małymi literami; nie musi należeć do istniejącego konta.';

-- Liczenie prób dla pary identyfikator i IP, dla samego IP oraz usuwanie starych wierszy.
CREATE INDEX IF NOT EXISTS login_attempts_identifier_ip_idx ON login_attempts (identifier, ip_address, attempted_at);
CREATE INDEX IF NOT EXISTS login_attempts_ip_idx ON login_attempts (ip_address, attempted_at);
CREATE INDEX IF NOT EXISTS login_attempts_attempted_at_idx ON login_attempts (attempted_at);
