-- Widok spot_overview i automatyczna data ostatniej zmiany spotu.
-- Migrację można uruchomić ponownie: obiekty są tworzone przez CREATE OR REPLACE.

-- Widok: spot z danymi potrzebnymi do wyświetlenia go w aplikacji (autor, kategorie, liczba
-- głosów, zdjęcie kafelka). Repozytorium czyta spoty przez ten widok, zamiast powtarzać to samo
-- zapytanie w każdej metodzie. Widok nie filtruje statusu: o tym, kto widzi który spot,
-- decydują warunki WHERE w repozytorium.
CREATE OR REPLACE VIEW spot_overview AS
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
CREATE OR REPLACE FUNCTION set_updated_at() RETURNS trigger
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
CREATE OR REPLACE TRIGGER spots_set_updated_at
    BEFORE UPDATE ON spots
    FOR EACH ROW
    WHEN (OLD.* IS DISTINCT FROM NEW.*)
    EXECUTE FUNCTION set_updated_at();
