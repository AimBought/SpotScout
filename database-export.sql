-- SpotScout schema and safe demonstration data.
-- Import this file into an empty PostgreSQL database, for example with psql -f database-export.sql.

BEGIN;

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

CREATE TABLE notifications (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT notifications_message_not_blank CHECK (btrim(message) <> '')
);

CREATE INDEX notifications_user_unread_created_idx
    ON notifications (user_id, created_at DESC) WHERE is_read = FALSE;

CREATE TABLE reports (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    spot_id BIGINT NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
    reporter_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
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

INSERT INTO categories (name)
VALUES
    ('Architecture'), ('Industrial'), ('Urban'), ('Nature'), ('Drone'), ('Night'),
    ('Abandoned'), ('Ruins'), ('Underground'), ('Water'), ('Forest'), ('Mountains'),
    ('Interior'), ('Street'), ('Rural');

WITH sample_data AS (
    SELECT
        number,
        format('DEMO SPOT #%s - %s', lpad(number::TEXT, 3, '0'), titles[1 + ((number - 1) % cardinality(titles))]) AS title,
        categories[1 + ((number - 1) % cardinality(categories))] AS category,
        49.0 + ((number * 37) % 500) / 100.0 AS latitude,
        14.1 + ((number * 53) % 990) / 100.0 AS longitude
    FROM generate_series(1, 50) AS series(number)
    CROSS JOIN (SELECT ARRAY[
        'Abandoned', 'Ruins', 'Underground', 'Water', 'Forest', 'Mountains',
        'Interior', 'Street', 'Rural', 'Architecture', 'Industrial', 'Urban',
        'Nature', 'Drone', 'Night'
    ]::TEXT[] AS categories) category_values
    CROSS JOIN (SELECT ARRAY[
        'Old Factory', 'Railway Bridge', 'Hidden Courtyard', 'Stone Quarry',
        'Forest Clearing', 'Mountain Viewpoint', 'Empty Warehouse', 'Old Chapel',
        'Riverside Path', 'Forgotten Station'
    ]::TEXT[] AS titles) title_values
), inserted_spots AS (
    INSERT INTO spots (title, description, status, latitude, longitude)
    SELECT title, 'Bezpieczny spot demonstracyjny SpotScout.', 'approved', latitude, longitude
    FROM sample_data
    RETURNING id, title
)
INSERT INTO spot_categories (spot_id, category_id)
SELECT inserted_spots.id, categories.id
FROM inserted_spots
JOIN sample_data ON sample_data.title = inserted_spots.title
JOIN categories ON categories.name = sample_data.category;

COMMIT;
