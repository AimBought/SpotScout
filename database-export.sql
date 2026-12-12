-- SpotScout: eksport bazy danych (schemat i bezpieczne dane demonstracyjne).
--
-- Import do pustej bazy PostgreSQL 16, np.:
--   psql -v ON_ERROR_STOP=1 -U <użytkownik> -d <pusta_baza> -f database-export.sql
-- Cały import działa w jednej transakcji: przy błędzie baza zostaje pusta.
--
-- Schemat jest identyczny z wynikiem migracji database/01–27, a sekcja danych to dokładna
-- kopia database/demo-data.sql. Zgodność obu części sprawdza bin/check-database-export.sh.
-- Plik nie zawiera danych osobowych ani sekretów (szczegóły w sekcji danych).

BEGIN;

-- ===== SCHEMAT =====

CREATE TABLE users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    avatar_path VARCHAR(255) NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    bio TEXT NULL,
    CONSTRAINT users_role_allowed_values CHECK (role IN ('user', 'moderator', 'admin')),
    CONSTRAINT users_name_not_blank CHECK (btrim(name) <> ''),
    CONSTRAINT users_bio_length CHECK (char_length(bio) <= 500)
);

-- E-mail i nazwa użytkownika (oba służą jako login) są unikalne bez względu na wielkość liter.
CREATE UNIQUE INDEX users_email_lower_unique_idx ON users (LOWER(email));
CREATE UNIQUE INDEX users_name_lower_unique_idx ON users (LOWER(name));

CREATE TABLE spots (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    image_path VARCHAR(255) NULL,
    user_id BIGINT NULL REFERENCES users(id) ON DELETE CASCADE,
    rejection_reason TEXT NULL,
    CONSTRAINT spots_title_not_blank CHECK (btrim(title) <> ''),
    CONSTRAINT spots_description_length CHECK (char_length(description) <= 2000),
    CONSTRAINT spots_rejection_reason_length CHECK (char_length(rejection_reason) <= 1000),
    CONSTRAINT spots_location_pair_check CHECK (
        (latitude IS NULL AND longitude IS NULL)
        OR (latitude IS NOT NULL AND longitude IS NOT NULL
            AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
    )
);

CREATE INDEX spots_status_idx ON spots (status);
CREATE INDEX spots_created_at_idx ON spots (created_at);
CREATE INDEX spots_user_id_idx ON spots (user_id);

CREATE TABLE categories (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    CONSTRAINT categories_name_not_blank CHECK (btrim(name) <> '')
);

CREATE TABLE spot_categories (
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    category_id BIGINT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    PRIMARY KEY (spot_id, category_id)
);

CREATE INDEX spot_categories_category_id_idx ON spot_categories (category_id);

CREATE TABLE spot_images (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    contributor_user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected'))
);

CREATE INDEX spot_images_pending_idx ON spot_images (created_at ASC) WHERE status = 'pending';
CREATE INDEX spot_images_spot_approved_idx ON spot_images (spot_id, created_at ASC) WHERE status = 'approved';
CREATE INDEX spot_images_contributor_user_id_idx ON spot_images (contributor_user_id);

CREATE TABLE spot_bookmarks (
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, spot_id)
);

CREATE INDEX idx_spot_bookmarks_user_created ON spot_bookmarks (user_id, created_at DESC);
CREATE INDEX spot_bookmarks_spot_id_idx ON spot_bookmarks (spot_id);

-- Powiadomienie zapisuje klucz tekstu z katalogu tłumaczeń i parametry (migracja 26), a zdanie
-- powstaje przy wyświetleniu, w języku osoby, która je czyta. Kolejność kolumn jest taka jak po
-- migracjach (migracja 26 dodała kolumny na końcu), więc zrzuty obu baz są identyczne.
CREATE TABLE notifications (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    message_key TEXT NOT NULL,
    message_params JSONB NOT NULL DEFAULT '{}'::jsonb,
    CONSTRAINT notifications_message_key_format CHECK (message_key ~ '^notification\.[a-z_]+$'),
    CONSTRAINT notifications_message_params_object CHECK (jsonb_typeof(message_params) = 'object')
);

COMMENT ON COLUMN notifications.message_key IS
    'Klucz tekstu powiadomienia z katalogu tłumaczeń (translations/*.php), np. notification.spot_approved.';
COMMENT ON COLUMN notifications.message_params IS
    'Parametry tekstu jako obiekt JSON, np. {"title": "...", "reason": "..."}; tekst powstaje w języku czytającego.';

CREATE INDEX notifications_user_unread_created_idx
    ON notifications (user_id, created_at DESC) WHERE is_read = FALSE;

CREATE TABLE reports (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    reporter_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    report_type VARCHAR(50) NOT NULL CHECK (report_type IN ('category', 'location', 'photo', 'delete')),
    description TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'escalated', 'resolved', 'rejected')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    proposed_latitude DECIMAL(10, 8) NULL,
    proposed_longitude DECIMAL(11, 8) NULL,
    CONSTRAINT reports_proposed_location_pair_check CHECK (
        (proposed_latitude IS NULL AND proposed_longitude IS NULL)
        OR (proposed_latitude IS NOT NULL AND proposed_longitude IS NOT NULL
            AND proposed_latitude BETWEEN -90 AND 90 AND proposed_longitude BETWEEN -180 AND 180)
    ),
    CONSTRAINT reports_description_not_blank CHECK (btrim(description) <> ''),
    CONSTRAINT reports_description_length CHECK (char_length(description) <= 2000),
    CONSTRAINT reports_proposed_location_matches_type CHECK ((report_type = 'location') = (proposed_latitude IS NOT NULL))
);

CREATE INDEX reports_status_created_at_idx ON reports (status, created_at);
CREATE INDEX reports_spot_id_idx ON reports (spot_id);
CREATE INDEX reports_reporter_id_idx ON reports (reporter_id);

-- Zgłoszenie dotyczy spotu i obsługuje je moderacja, więc zostaje po usunięciu konta zgłaszającego.
COMMENT ON COLUMN reports.reporter_id IS
    'Autor zgłoszenia; NULL po usunięciu jego konta (zgłoszenie zostaje dla moderacji).';

-- Zdjęcia wskazane w zgłoszeniu typu „photo”: jeden wiersz na zdjęcie.
CREATE TABLE report_photos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    report_id BIGINT NOT NULL REFERENCES reports(id) ON DELETE CASCADE,
    spot_image_id BIGINT NULL REFERENCES spot_images(id) ON DELETE CASCADE,
    CONSTRAINT report_photos_unique_photo UNIQUE NULLS NOT DISTINCT (report_id, spot_image_id)
);

COMMENT ON COLUMN report_photos.spot_image_id IS
    'Zdjęcie z galerii spotu; NULL oznacza zdjęcie główne spotu (spots.image_path).';

CREATE INDEX report_photos_spot_image_id_idx ON report_photos (spot_image_id);

CREATE TABLE spot_upvotes (
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT spot_upvotes_pkey PRIMARY KEY (user_id, spot_id)
);

CREATE INDEX spot_upvotes_spot_id_idx ON spot_upvotes (spot_id);

-- Nieudane próby logowania (limit prób, migracja 25). Wiersz zapisuje wpisany identyfikator, a nie konto,
-- więc tabela nie ma klucza obcego do users. Hasło nigdy nie jest zapisywane.
CREATE TABLE login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    identifier VARCHAR(255) NOT NULL,
    ip_address INET NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE login_attempts IS
    'Nieudane próby logowania z ostatniej doby (limit prób); bez haseł i bez klucza obcego do users.';
COMMENT ON COLUMN login_attempts.identifier IS
    'Wpisany e-mail albo nazwa użytkownika, małymi literami; nie musi należeć do istniejącego konta.';

CREATE INDEX login_attempts_identifier_ip_idx ON login_attempts (identifier, ip_address, attempted_at);
CREATE INDEX login_attempts_ip_idx ON login_attempts (ip_address, attempted_at);
CREATE INDEX login_attempts_attempted_at_idx ON login_attempts (attempted_at);

-- Historia zadań cyklicznych (migracja 27): status i wynik każdego uruchomienia bin/cleanup.php.
CREATE TABLE maintenance_runs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    task VARCHAR(64) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'running',
    started_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at TIMESTAMPTZ,
    result JSONB NOT NULL DEFAULT '{}'::jsonb,
    CONSTRAINT maintenance_runs_task_format CHECK (task ~ '^[a-z][a-z_]*$'),
    CONSTRAINT maintenance_runs_status_check CHECK (status IN ('running', 'succeeded', 'failed', 'skipped')),
    CONSTRAINT maintenance_runs_finished_check CHECK (
        (status = 'running') = (finished_at IS NULL) AND (finished_at IS NULL OR finished_at >= started_at)
    ),
    CONSTRAINT maintenance_runs_result_object CHECK (jsonb_typeof(result) = 'object')
);

COMMENT ON TABLE maintenance_runs IS
    'Historia zadań cyklicznych: status i wynik każdego uruchomienia; wiersze starsze niż 90 dni są usuwane.';
COMMENT ON COLUMN maintenance_runs.task IS 'Nazwa zadania, np. cleanup (bin/cleanup.php).';
COMMENT ON COLUMN maintenance_runs.status IS
    'running (trwa albo przerwane), succeeded, failed (błąd lub plik, którego nie udało się usunąć), skipped.';
COMMENT ON COLUMN maintenance_runs.result IS
    'Wynik jako obiekt JSON, np. {"login_attempts_deleted": 3, "orphan_files_deleted": 2, "failed_files": []}.';

CREATE INDEX maintenance_runs_task_started_idx ON maintenance_runs (task, started_at DESC);
CREATE INDEX maintenance_runs_started_idx ON maintenance_runs (started_at);

-- ===== WIDOKI, FUNKCJE I WYZWALACZE (migracje 23–24) =====

-- Widok: spot z danymi potrzebnymi do wyświetlenia go w aplikacji (autor, kategorie, liczba
-- głosów, zdjęcie kafelka). Repozytorium czyta spoty przez ten widok, zamiast powtarzać to samo
-- zapytanie w każdej metodzie. Widok nie filtruje statusu: o tym, kto widzi który spot,
-- decydują warunki WHERE w repozytorium.
CREATE VIEW spot_overview AS
SELECT
    s.id,
    s.title,
    s.description,
    s.status,
    s.rejection_reason,
    s.created_at,
    s.updated_at,
    s.latitude,
    s.longitude,
    s.image_path,
    s.user_id,
    u.name AS author_name,
    u.avatar_path AS author_avatar_path,
    (
        SELECT COALESCE(json_agg(c.name ORDER BY c.name), '[]'::json)
        FROM spot_categories sc
        JOIN categories c ON c.id = sc.category_id
        WHERE sc.spot_id = s.id
    ) AS categories,
    (SELECT COUNT(*) FROM spot_upvotes v WHERE v.spot_id = s.id) AS upvote_count,
    COALESCE(s.image_path, (
        SELECT si.image_path
        FROM spot_images si
        WHERE si.spot_id = s.id AND si.status = 'approved'
        ORDER BY si.created_at ASC, si.id ASC
        LIMIT 1
    )) AS preview_image_path
FROM spots s
LEFT JOIN users u ON u.id = s.user_id;

COMMENT ON VIEW spot_overview IS
    'Spot z autorem, kategoriami, liczbą głosów i zdjęciem kafelka. Źródło wszystkich list i stron spotów w aplikacji.';
COMMENT ON COLUMN spot_overview.categories IS
    'Nazwy kategorii spotu jako tablica JSON, posortowane alfabetycznie.';
COMMENT ON COLUMN spot_overview.preview_image_path IS
    'Zdjęcie główne, a gdy go nie ma, najstarsze zatwierdzone zdjęcie z galerii.';

-- Data ostatniej zmiany spotu ustawiana przez bazę danych. Aplikacja nie musi pamiętać
-- o updated_at w każdym UPDATE, a zmiana zrobiona poza aplikacją (np. w pgAdminie) też ją przesuwa.
CREATE FUNCTION set_updated_at() RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

COMMENT ON FUNCTION set_updated_at() IS
    'Funkcja wyzwalacza: ustawia updated_at na czas bieżącej transakcji.';

-- WHEN: UPDATE, który niczego nie zmienia (np. formularz edycji zapisany bez poprawek),
-- nie przesuwa daty.
CREATE TRIGGER spots_set_updated_at
    BEFORE UPDATE ON spots
    FOR EACH ROW
    WHEN (OLD.* IS DISTINCT FROM NEW.*)
    EXECUTE FUNCTION set_updated_at();

-- Zdjęcie główne nie jest wierszem spot_images, więc w report_photos wskazuje je
-- spot_image_id = NULL i żaden klucz obcy nie usunie tego wskazania. Wyzwalacz robi dla
-- zdjęcia głównego to, co ON DELETE CASCADE robi dla zdjęć z galerii: gdy zdjęcie główne
-- spotu zostaje usunięte albo zmienione, usuwa jego wskazania w zgłoszeniach tego spotu.
CREATE FUNCTION delete_cover_report_photos() RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM report_photos rp
    USING reports r
    WHERE rp.report_id = r.id
      AND r.spot_id = NEW.id
      AND rp.spot_image_id IS NULL;
    RETURN NULL;
END;
$$;

COMMENT ON FUNCTION delete_cover_report_photos() IS
    'Funkcja wyzwalacza: usuwa wskazania zdjęcia głównego spotu w zgłoszeniach (odpowiednik ON DELETE CASCADE).';

CREATE TRIGGER spots_delete_cover_report_photos
    AFTER UPDATE OF image_path ON spots
    FOR EACH ROW
    WHEN (OLD.image_path IS DISTINCT FROM NEW.image_path)
    EXECUTE FUNCTION delete_cover_report_photos();

-- ===== DANE DEMONSTRACYJNE: początek kopii database/demo-data.sql =====
-- Bezpieczne dane demonstracyjne SpotScout.
--
-- Wszystkie dane są fikcyjne: konta mają adresy w zarezerwowanej domenie .example (RFC 2606),
-- a hasła są hashami jawnego hasła demo. Plik nie zawiera danych osobowych ani sekretów.
-- Ilustracje leżą w public/images/demo/ (grafiki wektorowe przygotowane dla projektu).
--
-- Konta demo (hasło dla wszystkich: Demo1234!):
--   admin@spotscout.example      administrator
--   moderator@spotscout.example  moderator
--   ola@spotscout.example        użytkownik
--   marek@spotscout.example      użytkownik
--
-- Docker ładuje ten plik przy pierwszym starcie, po migracjach. Ten sam plik jest częścią
-- database-export.sql (zgodność sprawdza bin/check-database-export.sh). Daty są stałe,
-- więc każdy import daje identyczne dane.

INSERT INTO categories (name)
VALUES
    ('Architecture'), ('Industrial'), ('Urban'), ('Nature'), ('Drone'), ('Night'),
    ('Abandoned'), ('Ruins'), ('Underground'), ('Water'), ('Forest'), ('Mountains'),
    ('Interior'), ('Street'), ('Rural')
ON CONFLICT (name) DO NOTHING;

INSERT INTO users (name, email, password_hash, role, bio, created_at)
VALUES
    ('admin', 'admin@spotscout.example', '$2y$10$fM17zFo/OM4b.cCHiBq56.q9Q4lDw34Pp4OkhXYFv16Nmcs0LLU.6', 'admin',
        'Konto administratora w danych demonstracyjnych.', '2026-10-01 09:00:00+02'),
    ('moderator', 'moderator@spotscout.example', '$2y$10$DhyMD5ZyeWtGKHo4zGa07.Uyz5d0W8xqtWKjOSsQp0GSvEYXQYBVS', 'moderator',
        'Konto moderatora w danych demonstracyjnych.', '2026-10-01 09:05:00+02'),
    ('ola', 'ola@spotscout.example', '$2y$10$DEAbJLgj9CL5XBJNsLUhP.IpBpU.hIq2qBA39Rim7GokFZDI62QEq', 'user',
        'Fotografuję krajobrazy, najczęściej w Tatrach i na Jurze. Szukam miejsc na zdjęcia o świcie.', '2026-10-02 18:30:00+02'),
    ('marek', 'marek@spotscout.example', '$2y$10$YNSNHPg2Zgeykd1a/AhbTO1mVavYUAkxNK8RclLPaJYe2NuLxNjJS', 'user',
        'Nagrywam teledyski i reklamy. Interesują mnie industrialne wnętrza i miasto nocą.', '2026-10-03 21:10:00+02');

-- 15 spotów: 12 zatwierdzonych (Explore pokazuje paginację od 11 spotów), 2 oczekujące na
-- moderację i 1 odrzucony z powodem. Kolejność wstawiania wyznacza identyfikatory 1–15.
INSERT INTO spots (title, description, status, rejection_reason, latitude, longitude, image_path, user_id, created_at, updated_at)
SELECT s.title, s.description, s.status, s.rejection_reason, s.latitude, s.longitude, s.image_path, u.id, s.created_at, s.created_at
FROM (VALUES
    ('Zalany kamieniołom Zakrzówek',
        'Turkusowa woda otoczona wapiennymi ścianami. Najlepsze światło jest rano, gdy słońce oświetla zachodnie klify. Przy wodzie obowiązują wyznaczone ścieżki.',
        'approved', NULL, 50.03890, 19.91360, '/images/demo/quarry-lake.svg', 'ola@spotscout.example', TIMESTAMPTZ '2026-10-04 08:15:00+02'),
    ('Przędzalnia przy Księżym Młynie',
        'Ceglana fasada XIX-wiecznej przędzalni ciągnie się przez kilkaset metrów. Rytm łukowych okien dobrze wygląda w ujęciach z gimbala wzdłuż ulicy.',
        'approved', NULL, 51.75350, 19.48100, '/images/demo/old-factory.svg', 'marek@spotscout.example', '2026-10-06 17:40:00+02'),
    ('Wiadukt kolejowy nad Bobrem',
        'Kamienny wiadukt z kilkudziesięcioma łukami. Pociągi przejeżdżają kilka razy na godzinę, więc warto sprawdzić rozkład i ustawić się na łące po drugiej stronie rzeki.',
        'approved', NULL, 51.27060, 15.57070, '/images/demo/railway-viaduct.svg', 'marek@spotscout.example', '2026-10-09 12:00:00+02'),
    ('Morskie Oko o świcie',
        'Szczyty odbijają się w tafli jeziora tylko przy bezwietrznej pogodzie, najczęściej tuż po wschodzie słońca. Z parkingu to około dwóch godzin marszu.',
        'approved', NULL, 49.20100, 20.07120, '/images/demo/mountain-lake.svg', 'ola@spotscout.example', '2026-10-11 06:20:00+02'),
    ('Ruiny zamku Ogrodzieniec',
        'Ruiny zamku na wapiennych skałach Jury Krakowsko-Częstochowskiej. Teren zamku jest biletowany, ale skały wokół murów są dostępne bez ograniczeń.',
        'approved', NULL, 50.45320, 19.55260, '/images/demo/castle-ruins.svg', 'ola@spotscout.example', '2026-10-14 15:30:00+02'),
    ('Bulwary Wiślane nocą',
        'Oświetlone bulwary i panorama drugiego brzegu. Dobre miejsce na długie naświetlanie ze statywu; w weekendowe wieczory jest tu tłoczno.',
        'approved', NULL, 52.23970, 21.03060, '/images/demo/river-night.svg', 'marek@spotscout.example', '2026-10-16 22:05:00+02'),
    ('Aleja grabowa w Lesie Kabackim',
        'Prosta aleja przez stary las, która jesienią robi się złota. Mgła pojawia się tu najczęściej o świcie w październiku.',
        'approved', NULL, 52.11800, 21.05900, '/images/demo/forest-path.svg', 'ola@spotscout.example', '2026-10-19 07:45:00+02'),
    ('Sztolnia dawnej kopalni Guido',
        'Chodniki dawnej kopalni węgla udostępnione do zwiedzania. Fotografowanie i nagrywanie wymaga zgody muzeum, a statyw trzeba zgłosić przy kasie.',
        'approved', NULL, 50.29850, 18.77900, '/images/demo/mine-tunnel.svg', 'marek@spotscout.example', '2026-10-22 11:10:00+02'),
    ('Opuszczony dworzec na Dolnym Śląsku',
        'Dawny budynek dworca przy nieczynnej linii kolejowej. Budynek jest zamknięty, więc zdjęcia robimy tylko z peronu i z zewnątrz.',
        'approved', NULL, 50.43000, 16.65000, '/images/demo/abandoned-station.svg', 'marek@spotscout.example', '2026-10-25 14:25:00+01'),
    ('Drewniany kościół w Dębnie',
        'Gotycki kościół z modrzewiowego drewna. Najładniej wygląda z łąki po południowej stronie, przy dobrej przejrzystości z górami w tle.',
        'approved', NULL, 49.46450, 20.21350, '/images/demo/wooden-church.svg', 'ola@spotscout.example', '2026-10-28 16:50:00+01'),
    ('Ruchome wydmy w Łebie',
        'Wysokie wydmy między morzem a jeziorem. Rano piasek ma najładniejszy rysunek, zanim zadepczą go turyści.',
        'approved', NULL, 54.75900, 17.43800, '/images/demo/dunes.svg', 'ola@spotscout.example', '2026-10-31 09:35:00+01'),
    ('Neony na warszawskiej Pradze',
        'Kolekcja odnowionych neonów w dawnej hali fabrycznej. Najlepiej fotografować bez lampy, przy dłuższym czasie naświetlania.',
        'approved', NULL, 52.24700, 21.07000, '/images/demo/neon-signs.svg', 'marek@spotscout.example', '2026-11-03 19:15:00+01'),
    ('Połonina Wetlińska jesienią',
        'Rozległa połonina w Bieszczadach, w październiku pokryta rudymi trawami. Najlepsze widoki są z grzbietu w okolicy schroniska.',
        'pending', NULL, 49.15500, 22.54700, '/images/demo/mountain-meadow.svg', 'ola@spotscout.example', '2026-11-06 10:00:00+01'),
    ('Elektrownia Szombierki',
        'Ceglana elektrownia z wieżą zegarową. Teren jest prywatny, na zdjęcia trzeba umówić się z zarządcą.',
        'pending', NULL, 50.35700, 18.88000, '/images/demo/power-plant.svg', 'marek@spotscout.example', '2026-11-07 13:20:00+01'),
    ('Podwórko kamienicy przy Ząbkowskiej',
        'Klimatyczne podwórko starej kamienicy z drewnianymi galeriami.',
        'rejected', 'Podwórko jest zamknięte i dostępne tylko dla mieszkańców. Dodaj spot w miejscu publicznym.',
        52.25100, 21.04700, '/images/demo/tenement-yard.svg', 'ola@spotscout.example', '2026-11-02 12:40:00+01')
) AS s(title, description, status, rejection_reason, latitude, longitude, image_path, author_email, created_at)
JOIN users u ON u.email = s.author_email
ORDER BY s.created_at;

INSERT INTO spot_categories (spot_id, category_id)
SELECT s.id, c.id
FROM (VALUES
    ('Zalany kamieniołom Zakrzówek', 'Water'), ('Zalany kamieniołom Zakrzówek', 'Nature'),
    ('Przędzalnia przy Księżym Młynie', 'Industrial'), ('Przędzalnia przy Księżym Młynie', 'Architecture'),
    ('Wiadukt kolejowy nad Bobrem', 'Architecture'), ('Wiadukt kolejowy nad Bobrem', 'Industrial'),
    ('Morskie Oko o świcie', 'Mountains'), ('Morskie Oko o świcie', 'Water'), ('Morskie Oko o świcie', 'Nature'),
    ('Ruiny zamku Ogrodzieniec', 'Ruins'), ('Ruiny zamku Ogrodzieniec', 'Architecture'),
    ('Bulwary Wiślane nocą', 'Urban'), ('Bulwary Wiślane nocą', 'Night'),
    ('Aleja grabowa w Lesie Kabackim', 'Forest'), ('Aleja grabowa w Lesie Kabackim', 'Nature'),
    ('Sztolnia dawnej kopalni Guido', 'Underground'), ('Sztolnia dawnej kopalni Guido', 'Industrial'),
    ('Opuszczony dworzec na Dolnym Śląsku', 'Abandoned'), ('Opuszczony dworzec na Dolnym Śląsku', 'Rural'),
    ('Drewniany kościół w Dębnie', 'Architecture'), ('Drewniany kościół w Dębnie', 'Rural'),
    ('Ruchome wydmy w Łebie', 'Nature'), ('Ruchome wydmy w Łebie', 'Drone'),
    ('Neony na warszawskiej Pradze', 'Night'), ('Neony na warszawskiej Pradze', 'Interior'), ('Neony na warszawskiej Pradze', 'Street'),
    ('Połonina Wetlińska jesienią', 'Mountains'), ('Połonina Wetlińska jesienią', 'Nature'),
    ('Elektrownia Szombierki', 'Industrial'), ('Elektrownia Szombierki', 'Abandoned'),
    ('Podwórko kamienicy przy Ząbkowskiej', 'Street'), ('Podwórko kamienicy przy Ząbkowskiej', 'Urban')
) AS sc(title, category)
JOIN spots s ON s.title = sc.title
JOIN categories c ON c.name = sc.category;

-- Galeria: dwa zatwierdzone zdjęcia społeczności i jedno czekające na moderację.
INSERT INTO spot_images (spot_id, image_path, contributor_user_id, status, created_at)
SELECT s.id, i.image_path, u.id, i.status, i.created_at
FROM (VALUES
    ('Zalany kamieniołom Zakrzówek', '/images/demo/quarry-lake-sunset.svg', 'marek@spotscout.example', 'approved', TIMESTAMPTZ '2026-10-08 19:30:00+02'),
    ('Morskie Oko o świcie', '/images/demo/mountain-lake-evening.svg', 'marek@spotscout.example', 'approved', '2026-10-20 20:10:00+02'),
    ('Ruiny zamku Ogrodzieniec', '/images/demo/castle-ruins-gate.svg', 'marek@spotscout.example', 'pending', '2026-11-05 15:00:00+01')
) AS i(title, image_path, contributor_email, status, created_at)
JOIN spots s ON s.title = i.title
JOIN users u ON u.email = i.contributor_email
ORDER BY i.created_at;

-- Głosy: najwięcej ma Morskie Oko, więc to ono pojawia się w panelu wyróżnionego spotu.
INSERT INTO spot_upvotes (user_id, spot_id, created_at)
SELECT u.id, s.id, v.created_at
FROM (VALUES
    ('admin@spotscout.example', 'Morskie Oko o świcie', TIMESTAMPTZ '2026-10-12 08:00:00+02'),
    ('moderator@spotscout.example', 'Morskie Oko o świcie', '2026-10-12 09:00:00+02'),
    ('marek@spotscout.example', 'Morskie Oko o świcie', '2026-10-13 21:00:00+02'),
    ('moderator@spotscout.example', 'Zalany kamieniołom Zakrzówek', '2026-10-05 10:00:00+02'),
    ('marek@spotscout.example', 'Zalany kamieniołom Zakrzówek', '2026-10-08 19:35:00+02'),
    ('ola@spotscout.example', 'Przędzalnia przy Księżym Młynie', '2026-10-07 07:30:00+02'),
    ('admin@spotscout.example', 'Przędzalnia przy Księżym Młynie', '2026-10-07 12:00:00+02'),
    ('ola@spotscout.example', 'Wiadukt kolejowy nad Bobrem', '2026-10-10 18:00:00+02'),
    ('ola@spotscout.example', 'Bulwary Wiślane nocą', '2026-10-17 08:45:00+02')
) AS v(email, title, created_at)
JOIN users u ON u.email = v.email
JOIN spots s ON s.title = v.title;

INSERT INTO spot_bookmarks (user_id, spot_id, created_at)
SELECT u.id, s.id, b.created_at
FROM (VALUES
    ('ola@spotscout.example', 'Przędzalnia przy Księżym Młynie', TIMESTAMPTZ '2026-10-07 07:31:00+02'),
    ('ola@spotscout.example', 'Sztolnia dawnej kopalni Guido', '2026-10-23 20:00:00+02'),
    ('marek@spotscout.example', 'Morskie Oko o świcie', '2026-10-13 21:01:00+02')
) AS b(email, title, created_at)
JOIN users u ON u.email = b.email
JOIN spots s ON s.title = b.title;

-- Trzy otwarte zgłoszenia: zmiana kategorii, poprawka lokalizacji (z proponowaną pinezką)
-- i zdjęcie do usunięcia (wskazane w report_photos).
INSERT INTO reports (spot_id, reporter_id, report_type, description, proposed_latitude, proposed_longitude, created_at)
SELECT s.id, u.id, r.report_type, r.description, r.proposed_latitude, r.proposed_longitude, r.created_at
FROM (VALUES
    ('Ruiny zamku Ogrodzieniec', 'marek@spotscout.example', 'category',
        'Wokół ruin są skałki i łąki, przydałaby się też kategoria Nature.', NULL::NUMERIC, NULL::NUMERIC, TIMESTAMPTZ '2026-11-04 18:00:00+01'),
    ('Bulwary Wiślane nocą', 'ola@spotscout.example', 'location',
        'Pinezka stoi na jezdni, a punkt widokowy jest kilkaset metrów dalej, przy schodach nad rzeką.', 52.24120, 21.03500, '2026-11-05 09:30:00+01'),
    ('Drewniany kościół w Dębnie', 'marek@spotscout.example', 'photo',
        'Na zdjęciu głównym widać tablicę rejestracyjną zaparkowanego samochodu. Warto je wymienić.', NULL, NULL, '2026-11-06 17:45:00+01')
) AS r(title, reporter_email, report_type, description, proposed_latitude, proposed_longitude, created_at)
JOIN spots s ON s.title = r.title
JOIN users u ON u.email = r.reporter_email
ORDER BY r.created_at;

-- Zgłoszenie zdjęcia wskazuje zdjęcie główne spotu (spot_image_id = NULL).
INSERT INTO report_photos (report_id, spot_image_id)
SELECT r.id, NULL
FROM reports r
JOIN spots s ON s.id = r.spot_id
WHERE r.report_type = 'photo' AND s.title = 'Drewniany kościół w Dębnie';

-- Powiadomienia w tych samych formatach, które tworzy aplikacja: klucz tekstu z katalogu tłumaczeń
-- i parametry (migracja 26), więc każdy widzi je w języku swojego interfejsu.
INSERT INTO notifications (user_id, message_key, message_params, is_read, created_at)
SELECT u.id, n.message_key, n.message_params, n.is_read, n.created_at
FROM (VALUES
    ('ola@spotscout.example', 'notification.spot_approved', jsonb_build_object('title', 'Morskie Oko o świcie'), TRUE, TIMESTAMPTZ '2026-10-11 10:00:00+02'),
    ('marek@spotscout.example', 'notification.photo_approved', jsonb_build_object('title', 'Zalany kamieniołom Zakrzówek'), TRUE, '2026-10-09 08:00:00+02'),
    ('marek@spotscout.example', 'notification.photo_approved', jsonb_build_object('title', 'Morskie Oko o świcie'), FALSE, '2026-10-21 08:00:00+02'),
    ('ola@spotscout.example', 'notification.spot_rejected', jsonb_build_object('title', 'Podwórko kamienicy przy Ząbkowskiej', 'reason', 'Podwórko jest zamknięte i dostępne tylko dla mieszkańców. Dodaj spot w miejscu publicznym.'), FALSE, '2026-11-03 09:00:00+01')
) AS n(email, message_key, message_params, is_read, created_at)
JOIN users u ON u.email = n.email
ORDER BY n.created_at;

-- Powiadomienia moderacji o oczekujących spotach, zdjęciu i zgłoszeniach (jak w NotificationRepository).
INSERT INTO notifications (user_id, message_key, message_params, created_at)
SELECT u.id, 'notification.pending_spot', jsonb_build_object('title', s.title, 'id', s.id), s.created_at
FROM spots s
JOIN users u ON u.role IN ('moderator', 'admin') AND u.id <> s.user_id
WHERE s.status = 'pending'
ORDER BY s.created_at, u.id;

INSERT INTO notifications (user_id, message_key, message_params, created_at)
SELECT u.id, 'notification.pending_photo', jsonb_build_object('title', s.title, 'id', si.id), si.created_at
FROM spot_images si
JOIN spots s ON s.id = si.spot_id
JOIN users u ON u.role IN ('moderator', 'admin') AND u.id <> si.contributor_user_id
WHERE si.status = 'pending'
ORDER BY si.created_at, u.id;

INSERT INTO notifications (user_id, message_key, message_params, created_at)
SELECT u.id, 'notification.pending_report', jsonb_build_object('title', s.title, 'id', r.id), r.created_at
FROM reports r
JOIN spots s ON s.id = r.spot_id
JOIN users u ON u.role IN ('moderator', 'admin') AND u.id <> r.reporter_id
WHERE r.status = 'pending'
ORDER BY r.created_at, u.id;
-- ===== DANE DEMONSTRACYJNE: koniec kopii database/demo-data.sql =====

COMMIT;
