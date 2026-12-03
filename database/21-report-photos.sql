-- Zdjęcia wskazane w zgłoszeniu typu „photo”. Wcześniej były zapisane jako tablica JSON
-- w kolumnie reports.proposed_photo_keys, czyli kilka wartości w jednej kolumnie (naruszenie
-- pierwszej postaci normalnej) bez klucza obcego do zdjęć. Po usunięciu zdjęcia w zgłoszeniu
-- zostawał nieaktualny identyfikator. Teraz każde wskazane zdjęcie to osobny wiersz, a usunięcie
-- zdjęcia z galerii usuwa też jego wskazanie (ON DELETE CASCADE).
CREATE TABLE IF NOT EXISTS report_photos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    report_id BIGINT NOT NULL REFERENCES reports(id) ON DELETE CASCADE,
    spot_image_id BIGINT NULL REFERENCES spot_images(id) ON DELETE CASCADE,
    -- NULLS NOT DISTINCT: zdjęcie główne (NULL) można wskazać w zgłoszeniu tylko raz.
    CONSTRAINT report_photos_unique_photo UNIQUE NULLS NOT DISTINCT (report_id, spot_image_id)
);

COMMENT ON COLUMN report_photos.spot_image_id IS
    'Zdjęcie z galerii spotu; NULL oznacza zdjęcie główne spotu (spots.image_path).';

CREATE INDEX IF NOT EXISTS report_photos_spot_image_id_idx ON report_photos (spot_image_id);

-- Przeniesienie danych z kolumny JSON. Klucz 'cover' to zdjęcie główne, liczba to identyfikator
-- zdjęcia z galerii tego samego spotu. Identyfikatory zdjęć, które już nie istnieją, są pomijane.
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'reports' AND column_name = 'proposed_photo_keys'
    ) THEN
        INSERT INTO report_photos (report_id, spot_image_id)
        SELECT DISTINCT r.id, si.id
        FROM reports r
        CROSS JOIN LATERAL jsonb_array_elements_text(r.proposed_photo_keys) AS photo(photo_key)
        LEFT JOIN spot_images si
            ON si.spot_id = r.spot_id
            AND si.id = CASE WHEN photo.photo_key ~ '^[1-9][0-9]*$' THEN photo.photo_key::BIGINT END
        WHERE photo.photo_key = 'cover' OR si.id IS NOT NULL
        ON CONFLICT DO NOTHING;

        ALTER TABLE reports DROP COLUMN proposed_photo_keys;
    END IF;
END $$;
