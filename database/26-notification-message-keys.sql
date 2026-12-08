-- Powiadomienia w języku czytającego (tłumaczenia). Migrację można uruchomić ponownie.
--
-- Zamiast gotowego zdania wiersz zapisuje klucz tekstu z katalogu tłumaczeń (translations/*.php)
-- i parametry, np. tytuł spotu i powód decyzji. Aplikacja składa zdanie dopiero przy wyświetleniu,
-- w języku osoby, która je czyta: moderator z interfejsem po angielsku widzi powiadomienie po angielsku,
-- nawet jeśli autor spotu korzysta z polskiego.
ALTER TABLE notifications
    ADD COLUMN IF NOT EXISTS message_key TEXT,
    ADD COLUMN IF NOT EXISTS message_params JSONB NOT NULL DEFAULT '{}'::jsonb;

-- Istniejące wiersze (tylko gdy jest jeszcze stara kolumna message): zdania ze znanych szablonów zamieniają
-- się na klucz i parametry. Pozostałe teksty zostają bez zmian jako parametr klucza notification.legacy.
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = 'notifications' AND column_name = 'message'
    ) THEN
        RETURN;
    END IF;

    WITH templates (priority, pattern, message_key, param_names) AS (VALUES
        (1, '^Twój spot [„"](.*)[”"] został zaakceptowany!$', 'notification.spot_approved', ARRAY['title']),
        (2, '^Twój spot [„"](.*)[”"] został odrzucony\. Powód: (.*)$', 'notification.spot_rejected',
            ARRAY['title', 'reason']),
        (3, '^Twój spot [„"](.*)[”"] został zmodyfikowany przez moderację\. Powód: (.*)$',
            'notification.spot_modified_by_report', ARRAY['title', 'reason']),
        (4, '^Twój spot [„"](.*)[”"] został zaktualizowany przez moderację\. Powód: (.*)$',
            'notification.spot_updated_by_moderation', ARRAY['title', 'reason']),
        (5, '^Twój spot [„"](.*)[”"] został usunięty przez administratora\. Powód: (.*)$',
            'notification.spot_deleted_by_admin', ARRAY['title', 'reason']),
        (6, '^Spot [„"](.*)[”"] został oznaczony do usunięcia\. \(#(\d+)\)$', 'notification.spot_escalated',
            ARRAY['title', 'id']),
        (7, '^Spot [„"](.*)[”"] został oznaczony do usunięcia\. Powód: (.*)$',
            'notification.spot_flagged_for_deletion', ARRAY['title', 'reason']),
        (8, '^Twoje zgłoszenie dotyczące spotu [„"](.*)[”"] zostało odrzucone\. Powód: (.*)$',
            'notification.report_rejected', ARRAY['title', 'reason']),
        (9, '^Your photo contribution to "(.*)" was approved\.$', 'notification.photo_approved', ARRAY['title']),
        (10, '^Your photo contribution to "(.*)" was rejected\.$', 'notification.photo_rejected', ARRAY['title']),
        (11, '^Jedno ze zdjęć w spocie [„"](.*)[”"] zostało usunięte przez moderację\. Powód: (.*)$',
            'notification.photo_deleted_with_reason', ARRAY['title', 'reason']),
        (12, '^Jedno ze zdjęć w spocie [„"](.*)[”"] zostało usunięte przez moderację\.$',
            'notification.photo_deleted_by_moderation', ARRAY['title']),
        (13, '^Jedno ze zdjęć w spocie [„"](.*)[”"] zostało usunięte\.$', 'notification.photo_deleted', ARRAY['title']),
        (14, '^New spot "(.*)" is awaiting moderation\. \(#(\d+)\)$', 'notification.pending_spot', ARRAY['title', 'id']),
        (15, '^New report for spot "(.*)" is awaiting moderation\. \(#(\d+)\)$', 'notification.pending_report',
            ARRAY['title', 'id']),
        (16, '^New photo for "(.*)" is awaiting moderation\. \(#(\d+)\)$', 'notification.pending_photo',
            ARRAY['title', 'id'])
    ),
    matches AS (
        SELECT DISTINCT ON (n.id) n.id, t.message_key, t.param_names, regexp_match(n.message, t.pattern) AS parts
        FROM notifications n
        JOIN templates t ON n.message ~ t.pattern
        WHERE n.message_key IS NULL
        ORDER BY n.id, t.priority
    )
    UPDATE notifications n
    SET message_key = m.message_key,
        message_params = (
            SELECT jsonb_object_agg(p.name, m.parts[p.position])
            FROM unnest(m.param_names) WITH ORDINALITY AS p (name, position)
        )
    FROM matches m
    WHERE n.id = m.id;

    UPDATE notifications
    SET message_key = 'notification.legacy', message_params = jsonb_build_object('text', message)
    WHERE message_key IS NULL;

    ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_message_not_blank;
    ALTER TABLE notifications DROP COLUMN message;
END
$$;

ALTER TABLE notifications ALTER COLUMN message_key SET NOT NULL;

ALTER TABLE notifications
    DROP CONSTRAINT IF EXISTS notifications_message_key_format,
    ADD CONSTRAINT notifications_message_key_format CHECK (message_key ~ '^notification\.[a-z_]+$'),
    DROP CONSTRAINT IF EXISTS notifications_message_params_object,
    ADD CONSTRAINT notifications_message_params_object CHECK (jsonb_typeof(message_params) = 'object');

COMMENT ON COLUMN notifications.message_key IS
    'Klucz tekstu powiadomienia z katalogu tłumaczeń (translations/*.php), np. notification.spot_approved.';
COMMENT ON COLUMN notifications.message_params IS
    'Parametry tekstu jako obiekt JSON, np. {"title": "...", "reason": "..."}; tekst powstaje w języku czytającego.';
