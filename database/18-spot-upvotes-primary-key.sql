-- Głos jest jednoznacznie identyfikowany parą (user_id, spot_id), tak jak zakładka w spot_bookmarks.
-- Zamiana ograniczenia UNIQUE na klucz główny daje tabeli spot_upvotes brakujący PK.
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conrelid = 'spot_upvotes'::regclass AND contype = 'p'
    ) THEN
        ALTER TABLE spot_upvotes DROP CONSTRAINT IF EXISTS spot_upvotes_user_spot_unique;
        ALTER TABLE spot_upvotes ADD CONSTRAINT spot_upvotes_pkey PRIMARY KEY (user_id, spot_id);
    END IF;
END $$;
