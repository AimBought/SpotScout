-- Akcje na referencjach w zgłoszeniach. Migrację można uruchomić ponownie.

-- 1. Zgłoszenie zostaje po usunięciu konta zgłaszającego: ON DELETE SET NULL zamiast CASCADE.
--    Zgłoszenie dotyczy spotu i obsługuje je moderacja, a zgłaszający jest tylko podpisany.
--    Przy CASCADE usunięcie konta kasowało jego otwarte zgłoszenia, także wnioski moderatora
--    o usunięcie spotu czekające u administratora, choć zgłoszony problem w spocie zostawał.
ALTER TABLE reports ALTER COLUMN reporter_id DROP NOT NULL;
ALTER TABLE reports DROP CONSTRAINT IF EXISTS reports_reporter_id_fkey;
ALTER TABLE reports ADD CONSTRAINT reports_reporter_id_fkey
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL;

COMMENT ON COLUMN reports.reporter_id IS
    'Autor zgłoszenia; NULL po usunięciu jego konta (zgłoszenie zostaje dla moderacji).';

-- 2. Zdjęcie główne nie jest wierszem spot_images, więc w report_photos wskazuje je
--    spot_image_id = NULL i żaden klucz obcy nie usunie tego wskazania. Wyzwalacz robi dla
--    zdjęcia głównego to, co ON DELETE CASCADE robi dla zdjęć z galerii: gdy zdjęcie główne
--    spotu zostaje usunięte albo zmienione, usuwa jego wskazania w zgłoszeniach tego spotu.
--    Bez tego rozwiązanie zgłoszenia, które wskazywało usunięte już zdjęcie główne, kończyło się
--    błędem 409.
CREATE OR REPLACE FUNCTION delete_cover_report_photos() RETURNS trigger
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

CREATE OR REPLACE TRIGGER spots_delete_cover_report_photos
    AFTER UPDATE OF image_path ON spots
    FOR EACH ROW
    WHEN (OLD.image_path IS DISTINCT FROM NEW.image_path)
    EXECUTE FUNCTION delete_cover_report_photos();
