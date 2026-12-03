-- Ograniczenia CHECK powtarzają w bazie reguły, które sprawdza aplikacja. Dzięki temu
-- niepoprawne dane nie trafią do bazy także z pominięciem formularzy (np. przez psql).
-- Wzorzec DROP CONSTRAINT IF EXISTS + ADD CONSTRAINT pozwala uruchomić migrację ponownie.

-- Aplikacja przyjmuje nazwę użytkownika o długości 1–100 znaków.
ALTER TABLE users ALTER COLUMN name TYPE VARCHAR(100);
ALTER TABLE users
    DROP CONSTRAINT IF EXISTS users_name_not_blank,
    ADD CONSTRAINT users_name_not_blank CHECK (btrim(name) <> ''),
    DROP CONSTRAINT IF EXISTS users_bio_length,
    ADD CONSTRAINT users_bio_length CHECK (char_length(bio) <= 500);

-- Współrzędne: obie puste albo obie podane i w zakresie geograficznym. Jawne IS NOT NULL jest
-- konieczne, bo dla jednej pustej współrzędnej BETWEEN daje NULL, a CHECK przepuszcza NULL.
ALTER TABLE spots
    DROP CONSTRAINT IF EXISTS spots_title_not_blank,
    ADD CONSTRAINT spots_title_not_blank CHECK (btrim(title) <> ''),
    DROP CONSTRAINT IF EXISTS spots_description_length,
    ADD CONSTRAINT spots_description_length CHECK (char_length(description) <= 2000),
    DROP CONSTRAINT IF EXISTS spots_rejection_reason_length,
    ADD CONSTRAINT spots_rejection_reason_length CHECK (char_length(rejection_reason) <= 1000),
    DROP CONSTRAINT IF EXISTS spots_location_pair_check,
    ADD CONSTRAINT spots_location_pair_check CHECK (
        (latitude IS NULL AND longitude IS NULL)
        OR (latitude IS NOT NULL AND longitude IS NOT NULL
            AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
    );

ALTER TABLE categories
    DROP CONSTRAINT IF EXISTS categories_name_not_blank,
    ADD CONSTRAINT categories_name_not_blank CHECK (btrim(name) <> '');

ALTER TABLE notifications
    DROP CONSTRAINT IF EXISTS notifications_message_not_blank,
    ADD CONSTRAINT notifications_message_not_blank CHECK (btrim(message) <> '');

-- Proponowane współrzędne mają tylko zgłoszenia typu „location” i każde takie zgłoszenie je ma.
-- Ograniczenie pary z migracji 11 miało ten sam błąd z NULL co wyżej, więc zostaje poprawione.
ALTER TABLE reports
    DROP CONSTRAINT IF EXISTS reports_proposed_location_pair_check,
    ADD CONSTRAINT reports_proposed_location_pair_check CHECK (
        (proposed_latitude IS NULL AND proposed_longitude IS NULL)
        OR (proposed_latitude IS NOT NULL AND proposed_longitude IS NOT NULL
            AND proposed_latitude BETWEEN -90 AND 90 AND proposed_longitude BETWEEN -180 AND 180)
    ),
    DROP CONSTRAINT IF EXISTS reports_description_not_blank,
    ADD CONSTRAINT reports_description_not_blank CHECK (btrim(description) <> ''),
    DROP CONSTRAINT IF EXISTS reports_description_length,
    ADD CONSTRAINT reports_description_length CHECK (char_length(description) <= 2000),
    DROP CONSTRAINT IF EXISTS reports_proposed_location_matches_type,
    ADD CONSTRAINT reports_proposed_location_matches_type CHECK ((report_type = 'location') = (proposed_latitude IS NOT NULL));

-- Zdjęcie dodane bez jawnego statusu czeka na moderację, zamiast od razu trafić do galerii.
ALTER TABLE spot_images ALTER COLUMN status SET DEFAULT 'pending';
