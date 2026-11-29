CREATE TABLE IF NOT EXISTS categories (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS spot_categories (
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    category_id BIGINT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    PRIMARY KEY (spot_id, category_id)
);

CREATE INDEX IF NOT EXISTS spot_categories_category_id_idx ON spot_categories (category_id);

DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = 'spots' AND column_name = 'category'
    ) THEN
        INSERT INTO categories (name)
        SELECT DISTINCT existing_category.name
        FROM spots s
        CROSS JOIN LATERAL jsonb_array_elements_text(
            CASE
                WHEN s.category IS NULL OR btrim(s.category) = '' THEN '[]'::jsonb
                WHEN left(btrim(s.category), 1) = '[' THEN s.category::jsonb
                ELSE jsonb_build_array(s.category)
            END
        ) AS existing_category(name)
        ON CONFLICT (name) DO NOTHING;

        INSERT INTO spot_categories (spot_id, category_id)
        SELECT DISTINCT s.id, c.id
        FROM spots s
        CROSS JOIN LATERAL jsonb_array_elements_text(
            CASE
                WHEN s.category IS NULL OR btrim(s.category) = '' THEN '[]'::jsonb
                WHEN left(btrim(s.category), 1) = '[' THEN s.category::jsonb
                ELSE jsonb_build_array(s.category)
            END
        ) AS existing_category(name)
        JOIN categories c ON c.name = existing_category.name
        ON CONFLICT (spot_id, category_id) DO NOTHING;
    END IF;
END $$;
