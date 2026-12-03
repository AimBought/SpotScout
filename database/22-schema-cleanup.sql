-- Porządki w schemacie.

-- Powód odrzucenia zdjęcia nigdy nie był zapisywany ani odczytywany przez aplikację.
ALTER TABLE spot_images DROP COLUMN IF EXISTS rejection_reason;

-- Indeksy na kluczach obcych, które nie miały indeksu. Przyspieszają wyszukiwanie po autorze
-- (profil użytkownika, limit zdjęć) i usuwanie kaskadowe przy usuwaniu konta albo spotu.
CREATE INDEX IF NOT EXISTS spots_user_id_idx ON spots (user_id);
CREATE INDEX IF NOT EXISTS spot_bookmarks_spot_id_idx ON spot_bookmarks (spot_id);
CREATE INDEX IF NOT EXISTS spot_images_contributor_user_id_idx ON spot_images (contributor_user_id);
CREATE INDEX IF NOT EXISTS reports_reporter_id_idx ON reports (reporter_id);

-- Jednolity sposób nadawania identyfikatorów: GENERATED ALWAYS AS IDENTITY, jak w spots,
-- categories i spot_images, zamiast BIGSERIAL. Licznik startuje od kolejnej wolnej wartości.
DO $$
DECLARE
    target_table TEXT;
BEGIN
    FOREACH target_table IN ARRAY ARRAY['users', 'notifications', 'reports'] LOOP
        IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = 'public' AND table_name = target_table
              AND column_name = 'id' AND is_identity = 'YES'
        ) THEN
            EXECUTE format('ALTER TABLE %I ALTER COLUMN id DROP DEFAULT', target_table);
            EXECUTE format('DROP SEQUENCE IF EXISTS %I', target_table || '_id_seq');
            EXECUTE format('ALTER TABLE %I ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY', target_table);
            EXECUTE format(
                'SELECT setval(pg_get_serial_sequence(%L, %L), COALESCE((SELECT MAX(id) FROM %I), 0) + 1, false)',
                target_table, 'id', target_table
            );
        END IF;
    END LOOP;
END $$;
